<?php

return [
    'api' => [
        'url' => env('SUPORTE_TECNICO_URL', ''),
        'login' => env('SUPORTE_TECNICO_LOGIN', ''),
        'senha' => env('SUPORTE_TECNICO_SENHA', ''),
        // Segundos. Telas esperam no máximo 'timeout'; envio com anexos, 'timeout_envio'; abrir a conexão, 'timeout_conexao'.
        'timeout' => 15,
        'timeout_envio' => 60,
        'timeout_conexao' => 5,
    ],

    'cache_token' => 'suporte_tecnico.token',

    'contexto' => DynamikaSolucoesWeb\SuporteTecnico\Contextos\Padrao::class,

    'anexos' => [
        'maximo' => 5,
        'tamanho_kb' => 10240,
        'extensoes' => ['jpg', 'jpeg', 'png', 'gif', 'webp', 'pdf', 'zip', 'rar', 'doc', 'docx', 'xls', 'xlsx', 'odt', 'ods', 'txt', 'csv'],
    ],

    'categoria_padrao' => env('SUPORTE_TECNICO_CATEGORIA'),

    'prazo_resposta' => '3 (três) dias úteis',

    // Telas Blade + Bootstrap 5 (Route::suporteTecnicoTelas). Sem layout, usam uma página própria com o Bootstrap da CDN.
    'telas' => [
        'layout' => null,
        'secoes' => [
            'conteudo' => 'content',
            'titulo' => 'title',
            'migalhas' => null, // seção de breadcrumb do layout, se houver (recebe itens <li class="breadcrumb-item">)
        ],
        'editor' => null, // view do editor de texto do sistema; recebe $nome, $id e $valor
    ],
];
