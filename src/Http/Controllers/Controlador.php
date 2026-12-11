<?php

namespace DynamikaSolucoesWeb\SuporteTecnico\Http\Controllers;

use DynamikaSolucoesWeb\SuporteTecnico\Contracts\Contexto;
use DynamikaSolucoesWeb\SuporteTecnico\Html;
use DynamikaSolucoesWeb\SuporteTecnico\Http\DefinirContexto;
use DynamikaSolucoesWeb\SuporteTecnico\SuporteTecnico;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/** O que as rotas JSON e as telas Blade fazem igual: conta do contexto, validação, limpeza do HTML e erros da API. */
abstract class Controlador
{
    protected function contexto(Request $request): Contexto
    {
        return $request->attributes->get(DefinirContexto::ATRIBUTO) ?? app(config('suporte-tecnico.contexto'));
    }

    /** Uma por requisição: o contexto pode ir ao banco buscar as credenciais. */
    protected function suporte(Request $request): SuporteTecnico
    {
        if (! $request->attributes->has('suporte_tecnico.instancia')) {
            $request->attributes->set('suporte_tecnico.instancia', SuporteTecnico::com($this->contexto($request)->credenciais($request)));
        }

        return $request->attributes->get('suporte_tecnico.instancia');
    }

    protected function autor(Request $request): ?array
    {
        return $this->contexto($request)->autor($request);
    }

    protected function validarAbertura(Request $request): array
    {
        $dados = $request->validate([
            'titulo' => ['required', 'string', 'max:255'],
            'email_contato' => ['required', 'email', 'max:255'],
            'id_chamado_categoria' => ['required'],
            'prioridade' => ['required'],
            'descricao' => ['required', 'string', 'max:20000'],
            'formato' => ['nullable', 'in:texto,html'],
            ...$this->regrasDosAnexos(),
        ], [], $this->nomes());

        $dados['descricao'] = $this->descricao($request);
        if ($dados['descricao'] === '') {
            throw ValidationException::withMessages(['descricao' => __('validation.required', ['attribute' => 'descrição'])]);
        }
        unset($dados['arquivos'], $dados['formato']);

        return $dados;
    }

    protected function validarResposta(Request $request): string
    {
        $request->validate([
            'descricao' => ['nullable', 'string', 'max:20000'],
            'formato' => ['nullable', 'in:texto,html'],
            ...$this->regrasDosAnexos(),
        ], [], $this->nomes());

        $descricao = $this->descricao($request);
        if ($descricao === '' && ! $request->hasFile('arquivos')) {
            throw ValidationException::withMessages(['descricao' => __('validation.required', ['attribute' => 'descrição'])]);
        }

        return $descricao;
    }

    protected function prepararChamado(array $chamado): array
    {
        $chamado['encerrado'] = SuporteTecnico::encerrado($chamado);
        $chamado['mensagens'] = array_map(fn (array $m) => ['descricao' => Html::limpar($m['descricao'] ?? '')] + $m, $chamado['mensagens'] ?? []);

        return $chamado;
    }

    protected function limparLista(array $itens): array
    {
        return array_map(fn (array $i) => array_key_exists('descricao', $i) ? ['descricao' => Html::limpar($i['descricao'])] + $i : $i, $itens);
    }

    protected function falhou(array $r): void
    {
        if (! empty($r['success'])) {
            return;
        }

        $erros = collect($r['errors'] ?? [])->map(fn ($m) => (array) $m)->all();

        throw ValidationException::withMessages($erros ?: ['geral' => [$r['message'] ?? 'O Suporte Técnico recusou a solicitação.']]);
    }

    private function descricao(Request $request): string
    {
        $descricao = (string) $request->input('descricao');

        if ($request->input('formato') === 'html') {
            return Html::deEditor($descricao);
        }

        return trim($descricao) === '' ? '' : Html::deTexto($descricao);
    }

    private function regrasDosAnexos(): array
    {
        $c = config('suporte-tecnico.anexos');

        return [
            'arquivos' => ['nullable', 'array', 'max:' . (int) $c['maximo']],
            'arquivos.*' => ['file', 'max:' . (int) $c['tamanho_kb'], 'extensions:' . implode(',', $c['extensoes'])],
        ];
    }

    protected function categoriaPadrao(array $categorias): int|string|null
    {
        $nome = Str::lower(Str::ascii(trim((string) config('suporte-tecnico.categoria_padrao'))));
        if ($nome === '') {
            return null;
        }

        $normalizadas = array_map(fn ($rotulo) => Str::lower(Str::ascii(trim((string) $rotulo))), $categorias);

        $exata = array_search($nome, $normalizadas, true);
        if ($exata !== false) {
            return $exata;
        }

        return array_key_first(array_filter($normalizadas, fn ($rotulo) => str_starts_with($rotulo, $nome)))
            ?? array_key_first(array_filter($normalizadas, fn ($rotulo) => str_contains($rotulo, $nome)));
    }

    private function nomes(): array
    {
        return ['titulo' => 'assunto', 'email_contato' => 'e-mail para contato', 'id_chamado_categoria' => 'categoria', 'prioridade' => 'prioridade', 'descricao' => 'descrição', 'arquivos' => 'anexos', 'arquivos.*' => 'anexo'];
    }
}
