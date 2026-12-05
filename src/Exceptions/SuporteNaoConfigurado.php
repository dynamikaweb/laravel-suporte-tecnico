<?php

namespace DynamikaSolucoesWeb\SuporteTecnico\Exceptions;

use DynamikaSolucoesWeb\SuporteTecnico\Http\DefinirContexto;
use DynamikaSolucoesWeb\SuporteTecnico\Http\Controllers\Telas\SuporteController as Telas;
use Illuminate\Http\Request;
use RuntimeException;

class SuporteNaoConfigurado extends RuntimeException
{
    public function __construct(?string $message = null)
    {
        parent::__construct($message ?? 'O Suporte Técnico ainda não foi configurado: faltam o login e a senha da conta na API da Dynamika. Fale com a Dynamika para liberar o acesso.');
    }

    public function render(Request $request)
    {
        if (Telas::atende($request)) {
            return Telas::indisponivel($this->getMessage(), 503);
        }

        if ($request->expectsJson() || $request->attributes->has(DefinirContexto::ATRIBUTO)) {
            return response()->json(['message' => $this->getMessage()], 503);
        }

        return false;
    }
}
