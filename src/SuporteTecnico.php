<?php

namespace DynamikaSolucoesWeb\SuporteTecnico;

use DynamikaSolucoesWeb\SuporteTecnico\Api\Cliente;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Throwable;

/**
 * Tudo o que o Suporte Técnico faz, para Blade, controllers, jobs e as rotas JSON (Vue).
 *
 * Fala com uma conta da API: a do binding de Credenciais (app(SuporteTecnico::class)) ou outra, com SuporteTecnico::com().
 * Cada conta só enxerga os próprios chamados.
 */
class SuporteTecnico
{
    private const STATUS_ENCERRADOS = ['finalizado', 'concluido', 'concluído', 'cancelado', 'fechado'];

    private const CONTADORES = [180, 3600];

    private const PRODUTOS = [3600, 86400];

    private const ESPERA_APOS_FALHA = 300;

    public function __construct(private Cliente $api) {}

    public static function com(Credenciais $credenciais): static
    {
        return new static(new Cliente($credenciais));
    }

    public function configurado(): bool
    {
        return $this->api->configurado();
    }

    public function testarConexao(string $url, string $login, string $senha): void
    {
        $this->api->testarConexao($url, $login, $senha);
    }

    /**
     *
     * @return array{banners: array, avisos: array, chamados: array, produtos: array}
     */
    public function inicio(): array
    {
        $r = $this->api->get('suporte/inicio');

        if (! array_key_exists('banners', $r)) {
            $r = [
                'banners' => $this->api->get('banner/index')['data'] ?? [],
                'avisos' => $this->api->get('aviso/index')['data'] ?? [],
                'chamados' => $this->api->get('chamado/meus-chamados-abertos-em-andamento')['chamados'] ?? [],
            ];
        }

        return ['banners' => $r['banners'] ?? [], 'avisos' => $r['avisos'] ?? [], 'chamados' => $r['chamados'] ?? [], 'produtos' => $this->comVideo($r['produtos'] ?? [])];
    }

    /** @return array{chamados: array, categorias: array, prioridades: array} */
    public function chamadosEmAberto(): array
    {
        $r = $this->api->get('chamado/meus-chamados-abertos-em-andamento');

        return ['chamados' => $r['chamados'] ?? [], 'categorias' => $r['categorias'] ?? [], 'prioridades' => $r['prioridades'] ?? []];
    }

    /** @return array{data: array, pagination: array, categorias: array, prioridades: array} */
    public function chamados(array $filtros = []): array
    {
        $r = $this->api->get('chamado/index', $this->busca($filtros, 'ChamadoSearch', 'id_chamado_categoria'));

        return ['data' => $r['data'] ?? [], 'pagination' => $r['pagination'] ?? [], 'categorias' => $r['categorias'] ?? [], 'prioridades' => $r['prioridades'] ?? []];
    }

    /** O chamado com as mensagens, ou null se a conta não tem esse chamado. */
    public function chamado(int $id): ?array
    {
        return $this->api->get('chamado/view', ['id' => $id])['chamado'] ?? null;
    }

    /**
     * @param  array{titulo: string, email_contato: string, id_chamado_categoria: int|string, prioridade: int|string, descricao: string}  $dados  descricao em HTML
     * @param  UploadedFile[]  $arquivos
     * @param  array{nome: string, email: ?string}|null  $autor  identifica quem abriu para a Dynamika
     * @return array resposta da API, com "id" do chamado criado quando a API o informa
     */
    public function abrir(array $dados, array $arquivos = [], ?array $autor = null): array
    {
        $dados['descricao'] = $this->identificar($autor) . ($dados['descricao'] ?? '');
        $r = $this->api->post('chamado/create', $dados, $arquivos);

        if (! empty($r['success'])) {
            $id = $r['chamado']['id'] ?? $r['model']['id'] ?? $r['data']['id'] ?? $r['id'] ?? null;
            $r['id'] = $id ? (int) $id : null;
            $this->esquecerContadores();
        }

        return $r;
    }

    /** @param UploadedFile[] $arquivos */
    public function responder(int $id, string $descricao, array $arquivos = [], ?array $autor = null): array
    {
        $r = $this->api->post("chamado/update?id={$id}", ['descricao' => $this->identificar($autor) . $descricao], $arquivos);
        $this->esquecerContadores();

        return $r;
    }

    public function banners(): array
    {
        return $this->api->get('banner/index')['data'] ?? [];
    }

    public function avisos(): array
    {
        return $this->api->get('aviso/index')['data'] ?? [];
    }

    /** Produtos da Dynamika com vídeo de apresentação que a conta ainda não tem. */
    public function produtos(): array
    {
        return $this->comVideo($this->api->get('produto/index')['data'] ?? []);
    }

    /** Os mesmos produtos, em cache e sem exceção, para a tela inicial do sistema: sem conta ou com a API fora, lista vazia. */
    public function produtosDoPainel(): array
    {
        $falha = $this->chaveContador('produtos_falha');

        try {
            if (! $this->configurado() || Cache::has($falha)) {
                return [];
            }

            return Cache::flexible($this->chaveContador('produtos'), self::PRODUTOS, fn () => (new static($this->api->comTimeout(3)))->produtos());
        } catch (Throwable) {
            rescue(fn () => Cache::put($falha, true, self::ESPERA_APOS_FALHA), report: false);

            return [];
        }
    }

    /** @return array{data: array, pagination: array, categorias: array} */
    public function manuais(array $filtros = []): array
    {
        $r = $this->api->get('manual/index', $this->busca($filtros, 'TreinamentoSearch', 'id_treinamento_categoria'));

        return ['data' => $r['data'] ?? [], 'pagination' => $r['pagination'] ?? [], 'categorias' => $r['categorias'] ?? []];
    }

    /** @return array{data: array, pagination: array, categorias: array} */
    public function videoAulas(array $filtros = []): array
    {
        $r = $this->api->get('video-aula/index', $this->busca($filtros, 'VideoAulaSearch', 'id_video_aula_categoria'));

        return ['data' => $r['data'] ?? [], 'pagination' => $r['pagination'] ?? [], 'categorias' => $r['categorias'] ?? []];
    }

    public function contarRespostas(): int
    {
        return $this->contadores()['respostas'];
    }

    public function contarAvisos(): int
    {
        return $this->contadores()['avisos'];
    }

    public function esquecerContadores(): void
    {
        Cache::forget($this->chaveContador('contadores'));
    }

    public static function encerrado(array $chamado): bool
    {
        return in_array(mb_strtolower((string) ($chamado['status'] ?? '')), self::STATUS_ENCERRADOS, true);
    }

    private function comVideo(array $produtos): array
    {
        return array_values(array_filter($produtos, fn (array $produto) => ! empty($produto['video_url'])));
    }

    private function identificar(?array $autor): string
    {
        if ($autor === null) {
            return '';
        }

        $email = ! empty($autor['email']) ? ' (' . e($autor['email']) . ')' : '';

        return '<p><small>Enviado por <strong>' . e($autor['nome']) . '</strong>' . $email . '</small></p>';
    }

    private function busca(array $filtros, string $modelo, string $campoCategoria): array
    {
        return array_filter([
            'page' => $filtros['page'] ?? null,
            $modelo => array_filter(['q' => $filtros['q'] ?? null, $campoCategoria => $filtros['categoria'] ?? null]) ?: null,
        ]);
    }

    private function chaveContador(string $nome): string
    {
        return "suporte_tecnico.{$nome}." . $this->api->conta();
    }

    /** @return array{respostas: int, avisos: int} os dois contadores, numa consulta e num cache só */
    private function contadores(): array
    {
        $zero = ['respostas' => 0, 'avisos' => 0];

        if (! $this->configurado()) {
            return $zero;
        }

        try {
            return Cache::flexible($this->chaveContador('contadores'), self::CONTADORES, function () use ($zero) {
                try {
                    return $this->consultarContadores();
                } catch (Throwable) {
                    return $zero;
                }
            });
        } catch (Throwable) {
            return $zero;
        }
    }

    /** @return array{respostas: int, avisos: int} */
    private function consultarContadores(): array
    {
        $api = $this->api->comTimeout(3);
        $r = $api->get('suporte/contagem');

        if (! array_key_exists('respostas', $r)) {
            // API anterior ao suporte/contagem.
            $r = ['respostas' => $api->get('chamado/com-novas-mensagens')['total'] ?? 0, 'avisos' => $api->get('aviso/contagem')['total'] ?? 0];
        }

        return ['respostas' => (int) ($r['respostas'] ?? 0), 'avisos' => (int) ($r['avisos'] ?? 0)];
    }
}
