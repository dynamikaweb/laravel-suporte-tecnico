<?php

namespace DynamikaSolucoesWeb\SuporteTecnico;

/** Dados de acesso a uma conta da API da Dynamika. O padrão vem de config('suporte-tecnico.api'). */
final readonly class Credenciais
{
    public function __construct(
        public string $url,
        public string $login,
        public string $senha,
    ) {}

    public function configuradas(): bool
    {
        return trim($this->url) !== '' && trim($this->login) !== '' && $this->senha !== '';
    }

    public function conta(): string
    {
        return substr(hash('sha256', rtrim($this->url, '/') . '|' . $this->login), 0, 16);
    }
}
