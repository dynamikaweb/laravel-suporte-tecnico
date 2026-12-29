<?php

namespace DynamikaSolucoesWeb\SuporteTecnico\Http\Controllers\Telas;

use DynamikaSolucoesWeb\SuporteTecnico\Http\Controllers\Controlador;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

/**
 * Telas Blade + Bootstrap 5 (Route::suporteTecnicoTelas), para sistemas sem Vue.
 * Mesmo nome curto do controller JSON: sistemas que tiram a permissão do nome do controller veem as duas interfaces como "suporte".
 */
class SuporteController extends Controlador
{
    public const SUCESSO = 'suporte_tecnico.sucesso';

    public function index(Request $request): View
    {
        $r = $this->suporte($request)->inicio();

        return $this->tela($request, 'inicio', 'Suporte Técnico', ['avisos' => $this->limparLista($r['avisos']), 'banners' => $r['banners'], 'chamados' => $r['chamados'], 'produtos' => $r['produtos']]);
    }

    public function chamados(Request $request): View
    {
        $r = $this->suporte($request)->chamados($request->only('q', 'categoria', 'page'));

        return $this->tela($request, 'chamados', 'Chamados', ['chamados' => $this->paginar($request, $r), 'categorias' => $r['categorias']]);
    }

    public function create(Request $request): View
    {
        $abertos = $this->suporte($request)->chamadosEmAberto();

        return $this->tela($request, 'novo-chamado', 'Abrir chamado', [
            'categorias' => $abertos['categorias'],
            'categoriaPadrao' => $this->categoriaPadrao($abertos['categorias']),
            'prioridades' => $abertos['prioridades'],
            'email' => $this->autor($request)['email'] ?? null,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $dados = $this->validarAbertura($request);

        $r = $this->suporte($request)->abrir($dados, $request->file('arquivos', []), $this->autor($request));
        $this->falhou($r);

        $destino = empty($r['id']) ? $this->url($request, 'chamados.index') : $this->url($request, 'chamados.show', $r['id']);

        return redirect($destino)->with(self::SUCESSO, $r['message'] ?? 'Chamado aberto.');
    }

    public function show(Request $request, int $id): View
    {
        $chamado = $this->suporte($request)->chamado($id);
        abort_if($chamado === null, 404, 'Chamado não encontrado.');

        return $this->tela($request, 'chamado', 'Chamado ' . ($chamado['protocolo'] ?? $id), ['chamado' => $this->prepararChamado($chamado)]);
    }

    public function responder(Request $request, int $id): RedirectResponse
    {
        $descricao = $this->validarResposta($request);

        $suporte = $this->suporte($request);
        abort_if($suporte->chamado($id) === null, 404, 'Chamado não encontrado.');

        $r = $suporte->responder($id, $descricao, $request->file('arquivos', []), $this->autor($request));
        $this->falhou($r);

        return redirect($this->url($request, 'chamados.show', $id))->with(self::SUCESSO, $r['message'] ?? 'Mensagem enviada.');
    }

    public function avisos(Request $request): View
    {
        return $this->tela($request, 'avisos', 'Avisos', ['avisos' => $this->limparLista($this->suporte($request)->avisos())]);
    }

    public function manuais(Request $request): View
    {
        $r = $this->suporte($request)->manuais($request->only('q', 'categoria', 'page'));

        return $this->tela($request, 'manuais', 'Manuais', ['itens' => $this->paginar($request, ['data' => $this->limparLista($r['data'])] + $r), 'categorias' => $r['categorias']]);
    }

    public function videoAulas(Request $request): View
    {
        $r = $this->suporte($request)->videoAulas($request->only('q', 'categoria', 'page'));

        return $this->tela($request, 'video-aulas', 'Vídeos Aulas', ['itens' => $this->paginar($request, $r), 'categorias' => $r['categorias']]);
    }

    public static function atende(Request $request): bool
    {
        return $request->route()?->getControllerClass() === self::class;
    }

    public static function indisponivel(string $mensagem, int $status): Response
    {
        return response()->view('suporte-tecnico::indisponivel', ['titulo' => 'Suporte Técnico', 'mensagem' => $mensagem], $status);
    }

    public static function data(mixed $valor, bool $hora = true): string
    {
        if (blank($valor)) {
            return '';
        }

        try {
            return Carbon::parse($valor)->format($hora ? 'd/m/Y H:i' : 'd/m/Y');
        } catch (\Throwable) {
            return (string) $valor;
        }
    }

    /** A cor do status vem da API e vai para um atributo style: só passa cor hexadecimal. */
    public static function cor(mixed $valor): string
    {
        return is_string($valor) && preg_match('/^#[0-9a-f]{3,8}$/i', $valor) ? $valor : '#6c757d';
    }

    private function tela(Request $request, string $view, string $titulo, array $dados): View
    {
        $suporte = $this->suporte($request);

        return view('suporte-tecnico::' . $view, $dados + [
            'titulo' => $titulo,
            'rota' => fn (string $nome, mixed $parametros = []) => $this->url($request, $nome, $parametros),
            'contadores' => ['respostas' => $suporte->contarRespostas(), 'avisos' => $suporte->contarAvisos()],
        ]);
    }

    /** As rotas ficam dentro do grupo do sistema (ex.: admin.suporte.*): o prefixo sai do nome da rota atual. */
    private function url(Request $request, string $nome, mixed $parametros = []): string
    {
        return route(Str::beforeLast((string) $request->route()?->getName(), 'suporte.') . 'suporte.' . $nome, $parametros);
    }

    private function paginar(Request $request, array $r): LengthAwarePaginator
    {
        $itens = $r['data'] ?? [];
        $p = $r['pagination'] ?? [];

        return new LengthAwarePaginator($itens, (int) ($p['totalCount'] ?? count($itens)), max(1, (int) ($p['perPage'] ?? 20)), (int) ($p['currentPage'] ?? 1), [
            'path' => $request->url(),
            'query' => $request->query(),
        ]);
    }
}
