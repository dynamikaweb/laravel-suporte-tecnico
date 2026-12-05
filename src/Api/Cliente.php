<?php

namespace DynamikaSolucoesWeb\SuporteTecnico\Api;

use DynamikaSolucoesWeb\SuporteTecnico\Credenciais;
use DynamikaSolucoesWeb\SuporteTecnico\Exceptions\FalhaNaApi;
use DynamikaSolucoesWeb\SuporteTecnico\Exceptions\SuporteNaoConfigurado;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Pool;
use Illuminate\Http\Client\Response;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class Cliente
{
    private int $timeout;

    private int $timeoutEnvio;

    private int $timeoutConexao;

    public function __construct(private Credenciais $credenciais)
    {
        $this->timeout = (int) config('suporte-tecnico.api.timeout', 15);
        $this->timeoutEnvio = max($this->timeout, (int) config('suporte-tecnico.api.timeout_envio', 60));
        $this->timeoutConexao = (int) config('suporte-tecnico.api.timeout_conexao', 5);
    }

    public function comTimeout(int $segundos): static
    {
        $cliente = clone $this;
        $cliente->timeout = $cliente->timeoutEnvio = $segundos;

        return $cliente;
    }

    public function conta(): string
    {
        return $this->credenciais->conta();
    }

    public function configurado(): bool
    {
        return $this->credenciais->configuradas();
    }

    public function get(string $endpoint, array $query = []): array
    {
        return $this->enviar('GET', $endpoint, $query);
    }

    /** @param UploadedFile[] $arquivos */
    public function post(string $endpoint, array $dados = [], array $arquivos = []): array
    {
        return $this->enviar('POST', $endpoint, $dados, $arquivos);
    }

    /**
     * Vários GET ao mesmo tempo: a tela espera a consulta mais lenta, não a soma de todas.
     *
     * @param  array<string, array{0: string, 1?: array}>  $pedidos  chave => [endpoint, query]
     * @return array<string, array> a resposta de cada chave
     */
    public function getVarios(array $pedidos): array
    {
        $respostas = $this->emParalelo($pedidos);

        if (collect($respostas)->contains(fn ($r) => $r instanceof Response && $r->status() === 401)) {
            $this->esquecerToken();
            $respostas = $this->emParalelo($pedidos);
        }

        return collect($respostas)->map(function ($resposta, string $chave) use ($pedidos) {
            if (! $resposta instanceof Response) {
                throw new FalhaNaApi($resposta instanceof \Throwable ? $resposta->getMessage() : 'Sem resposta da API da Dynamika.', previous: $resposta instanceof \Throwable ? $resposta : null);
            }

            return $this->tratar($resposta, $pedidos[$chave][0]);
        })->all();
    }

    public function testarConexao(string $url, string $login, string $senha): void
    {
        $testada = new Credenciais($url, $login, $senha);
        $token = $this->autenticar(rtrim($url, '/'), $login, $senha, 10);
        Cache::forever($this->chaveToken($testada), $token);
    }

    public function esquecerToken(): void
    {
        Cache::forget($this->chaveToken());
    }

    private function enviar(string $metodo, string $endpoint, array $dados = [], array $arquivos = []): array
    {
        $tentar = function () use ($metodo, $endpoint, $dados, $arquivos) {
            $http = $this->http(Http::withToken($this->token()), $arquivos === [] ? $this->timeout : $this->timeoutEnvio);

            if ($arquivos !== []) {
                foreach ($arquivos as $arquivo) {
                    if ($arquivo instanceof UploadedFile) {
                        $http->attach('ChamadoMensagem[files][]', fopen($arquivo->getRealPath(), 'r'), $arquivo->getClientOriginalName());
                    }
                }

                return $http->post($this->url($endpoint), $dados);
            }

            return $metodo === 'GET' ? $http->get($this->url($endpoint), $dados) : $http->post($this->url($endpoint), $dados);
        };

        try {
            $resposta = $tentar();

            if ($resposta->status() === 401) {
                $this->esquecerToken();
                $resposta = $tentar();
            }
        } catch (ConnectionException $e) {
            throw new FalhaNaApi($e->getMessage(), previous: $e);
        }

        return $this->tratar($resposta, $endpoint);
    }

    /** @return array<string, Response|\Throwable> */
    private function emParalelo(array $pedidos): array
    {
        $token = $this->token();

        return Http::pool(fn (Pool $pool) => collect($pedidos)->map(
            fn (array $p, string $chave) => $this->http($pool->as($chave)->withToken($token), $this->timeout)->get($this->url($p[0]), $p[1] ?? [])
        )->values()->all());
    }

    private function http(PendingRequest $http, int $timeout): PendingRequest
    {
        return $http->timeout($timeout)->connectTimeout(min($this->timeoutConexao, $timeout))->acceptJson();
    }

    private function tratar(Response $resposta, string $endpoint): array
    {
        if ($resposta->serverError()) {
            Log::warning('Suporte Técnico: erro na API da Dynamika', ['endpoint' => $endpoint, 'status' => $resposta->status()]);

            throw new FalhaNaApi("A API da Dynamika respondeu {$resposta->status()} em {$endpoint}.");
        }

        return $resposta->json() ?? [];
    }

    private function token(): string
    {
        if (! $this->configurado()) {
            throw new SuporteNaoConfigurado;
        }

        return Cache::rememberForever($this->chaveToken(), fn () => $this->autenticar(
            rtrim($this->credenciais->url, '/'), $this->credenciais->login, $this->credenciais->senha, min($this->timeout, 10)
        ));
    }

    private function autenticar(string $url, string $login, string $senha, int $timeout): string
    {
        try {
            $resposta = Http::timeout($timeout)->connectTimeout(min($this->timeoutConexao, $timeout))->acceptJson()->post("{$url}/auth/login", ['username' => $login, 'password' => $senha]);
        } catch (ConnectionException $e) {
            throw new FalhaNaApi('Não foi possível conectar à API da Dynamika: ' . $e->getMessage(), previous: $e);
        }

        if ($resposta->failed()) {
            throw new FalhaNaApi('Falha na autenticação: ' . $this->mensagemDeErro($resposta));
        }

        $token = $resposta->json('access_token') ?: Str::after((string) $resposta->header('Authorization'), 'Bearer ');

        if ($token === '') {
            throw new FalhaNaApi('A API autenticou, mas não devolveu o token de acesso.');
        }

        return $token;
    }

    private function mensagemDeErro(Response $resposta): string
    {
        $dados = $resposta->json();

        if (is_array($dados) && isset($dados[0]['message'])) {
            return collect($dados)->pluck('message')->implode(' | ');
        }

        return is_array($dados) && isset($dados['message']) ? (string) $dados['message'] : "HTTP {$resposta->status()}";
    }

    private function url(string $endpoint): string
    {
        return rtrim($this->credenciais->url, '/') . '/' . ltrim($endpoint, '/');
    }

    private function chaveToken(?Credenciais $credenciais = null): string
    {
        return config('suporte-tecnico.cache_token', 'suporte_tecnico.token') . '.' . ($credenciais ?? $this->credenciais)->conta();
    }
}
