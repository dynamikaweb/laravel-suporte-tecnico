<?php

namespace DynamikaSolucoesWeb\SuporteTecnico\Facades;

use Illuminate\Support\Facades\Facade;

/** @mixin \DynamikaSolucoesWeb\SuporteTecnico\SuporteTecnico */
class SuporteTecnico extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return \DynamikaSolucoesWeb\SuporteTecnico\SuporteTecnico::class;
    }
}
