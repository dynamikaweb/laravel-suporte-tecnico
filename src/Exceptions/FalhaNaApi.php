<?php

namespace DynamikaSolucoesWeb\SuporteTecnico\Exceptions;

use DynamikaSolucoesWeb\SuporteTecnico\Http\DefinirContexto;
use DynamikaSolucoesWeb\SuporteTecnico\Http\Controllers\Telas\SuporteController as Telas;
use Illuminate\Http\Request;
use RuntimeException;

/** A API da Dynamika não respondeu ou recusou o login. */
class FalhaNaApi extends RuntimeException
{
    public function render(Request $request)
    {
        $mensagem = 'O Suporte Técnico está indisponível no momento. Tente de novo em alguns minutos.';

        if (Telas::atende($request)) {
            return Telas::indisponivel($mensagem, 502);
        }

        if ($request->expectsJson() || $request->attributes->has(DefinirContexto::ATRIBUTO)) {
            return response()->json(['message' => $mensagem], 502);
        }

        return false;
    }
}
