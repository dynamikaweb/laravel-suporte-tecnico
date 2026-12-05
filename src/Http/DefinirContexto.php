<?php

namespace DynamikaSolucoesWeb\SuporteTecnico\Http;

use Closure;
use DynamikaSolucoesWeb\SuporteTecnico\Contracts\Contexto;
use Illuminate\Http\Request;

/** Guarda na requisição o contexto escolhido em Route::suporteTecnico(). */
class DefinirContexto
{
    public const ATRIBUTO = 'suporte_tecnico.contexto';

    public function handle(Request $request, Closure $next, ?string $classe = null)
    {
        $contexto = app($classe ?: config('suporte-tecnico.contexto'));
        abort_unless($contexto instanceof Contexto, 500, 'O contexto do Suporte Técnico precisa implementar ' . Contexto::class . '.');

        $request->attributes->set(self::ATRIBUTO, $contexto);

        return $next($request);
    }
}
