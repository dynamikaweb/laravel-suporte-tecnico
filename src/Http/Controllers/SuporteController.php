<?php

namespace DynamikaSolucoesWeb\SuporteTecnico\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Rotas JSON consumidas pelos componentes Vue (resources/js). Contrato descrito no README. */
class SuporteController extends Controlador
{
    public function inicio(Request $request): JsonResponse
    {
        $r = $this->suporte($request)->inicio();

        return response()->json(['banners' => $r['banners'], 'avisos' => $this->limparLista($r['avisos']), 'chamados' => $r['chamados'], 'produtos' => $r['produtos']]);
    }

    public function formulario(Request $request): JsonResponse
    {
        $abertos = $this->suporte($request)->chamadosEmAberto();

        return response()->json([
            'categorias' => $this->opcoes($abertos['categorias']),
            'categoria_padrao' => $this->categoriaPadrao($abertos['categorias']),
            'prioridades' => $this->opcoes($abertos['prioridades']),
            'email' => $this->autor($request)['email'] ?? null,
            'prazo' => config('suporte-tecnico.prazo_resposta'),
            'anexos' => config('suporte-tecnico.anexos'),
        ]);
    }

    public function chamados(Request $request): JsonResponse
    {
        $r = $this->suporte($request)->chamados($request->only('q', 'categoria', 'page'));

        return response()->json(['data' => $r['data'], 'pagination' => $r['pagination'], 'categorias' => $this->opcoes($r['categorias'])]);
    }

    public function abrir(Request $request): JsonResponse
    {
        $dados = $this->validarAbertura($request);

        $r = $this->suporte($request)->abrir($dados, $request->file('arquivos', []), $this->autor($request));
        $this->falhou($r);

        return response()->json(['id' => $r['id'] ?? null, 'message' => $r['message'] ?? 'Chamado aberto.'], 201);
    }

    public function chamado(Request $request, int $id): JsonResponse
    {
        $chamado = $this->suporte($request)->chamado($id);
        abort_if($chamado === null, 404, 'Chamado não encontrado.');

        return response()->json(['chamado' => $this->prepararChamado($chamado)]);
    }

    public function responder(Request $request, int $id): JsonResponse
    {
        $descricao = $this->validarResposta($request);

        $suporte = $this->suporte($request);
        abort_if($suporte->chamado($id) === null, 404, 'Chamado não encontrado.');

        $r = $suporte->responder($id, $descricao, $request->file('arquivos', []), $this->autor($request));
        $this->falhou($r);

        return response()->json(['message' => $r['message'] ?? 'Mensagem enviada.', 'chamado' => $this->prepararChamado($suporte->chamado($id) ?? [])]);
    }

    public function avisos(Request $request): JsonResponse
    {
        return response()->json(['data' => $this->limparLista($this->suporte($request)->avisos())]);
    }

    public function manuais(Request $request): JsonResponse
    {
        $r = $this->suporte($request)->manuais($request->only('q', 'categoria', 'page'));

        return response()->json(['data' => $this->limparLista($r['data']), 'pagination' => $r['pagination'], 'categorias' => $this->opcoes($r['categorias'])]);
    }

    public function videoAulas(Request $request): JsonResponse
    {
        $r = $this->suporte($request)->videoAulas($request->only('q', 'categoria', 'page'));

        return response()->json(['data' => $r['data'], 'pagination' => $r['pagination'], 'categorias' => $this->opcoes($r['categorias'])]);
    }

    public function contadores(Request $request): JsonResponse
    {
        $suporte = $this->suporte($request);

        return response()->json(['respostas' => $suporte->contarRespostas(), 'avisos' => $suporte->contarAvisos()]);
    }

    public function produtos(Request $request): JsonResponse
    {
        return response()->json(['data' => $this->suporte($request)->produtosDoPainel()]);
    }

    private function opcoes(array $mapa): array
    {
        return array_map(fn ($id, $nome) => ['valor' => $id, 'rotulo' => $nome], array_keys($mapa), $mapa);
    }
}
