<?php

namespace DynamikaSolucoesWeb\SuporteTecnico\Tests;

use DynamikaSolucoesWeb\SuporteTecnico\Contracts\Contexto;
use DynamikaSolucoesWeb\SuporteTecnico\Credenciais;
use Illuminate\Http\Request;

/** Escolhe a conta da API pelo cabeçalho X-Cliente, só para os testes. */
class ContextoDeTeste implements Contexto
{
    public static int $consultas = 0;

    public function credenciais(Request $request): Credenciais
    {
        self::$consultas++;
        $cliente = $request->header('X-Cliente', 'a');

        return new Credenciais(TestCase::BASE, "cliente-{$cliente}", $cliente === 'sem' ? '' : 'segredo');
    }

    public function autor(Request $request): ?array
    {
        return ['nome' => 'Maria <Teste>', 'email' => 'maria@cliente.test'];
    }
}
