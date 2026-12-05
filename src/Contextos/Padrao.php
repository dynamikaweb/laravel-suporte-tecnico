<?php

namespace DynamikaSolucoesWeb\SuporteTecnico\Contextos;

use DynamikaSolucoesWeb\SuporteTecnico\Contracts\Contexto;
use DynamikaSolucoesWeb\SuporteTecnico\Credenciais;
use Illuminate\Http\Request;

class Padrao implements Contexto
{
    public function credenciais(Request $request): Credenciais
    {
        return app(Credenciais::class);
    }

    public function autor(Request $request): ?array
    {
        $usuario = $request->user();

        return $usuario ? ['nome' => (string) ($usuario->name ?? $usuario->nome ?? 'Usuário'), 'email' => $usuario->email ?? null] : null;
    }
}
