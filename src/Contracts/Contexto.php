<?php

namespace DynamikaSolucoesWeb\SuporteTecnico\Contracts;

use DynamikaSolucoesWeb\SuporteTecnico\Credenciais;
use Illuminate\Http\Request;

/**
 * Diz, a cada requisição das rotas JSON, com qual conta da API falar e quem está usando o suporte.
 *
 * Cada conta da API só enxerga os próprios chamados. Em sistema com vários clientes (instituições, empresas),
 * cada cliente tem a sua conta e o contexto devolve as credenciais dele.
 */
interface Contexto
{
    public function credenciais(Request $request): Credenciais;

    /** @return array{nome: string, email: string|null}|null quem abre ou responde; aparece no início da mensagem. null não identifica. */
    public function autor(Request $request): ?array;
}
