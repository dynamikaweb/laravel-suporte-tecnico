<?php

namespace DynamikaSolucoesWeb\SuporteTecnico\Tests;

use DynamikaSolucoesWeb\SuporteTecnico\SuporteTecnicoServiceProvider;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Orchestra\Testbench\TestCase as Orchestra;

abstract class TestCase extends Orchestra
{
    public const BASE = 'https://api.dynamika.teste/api';

    protected function getPackageProviders($app): array
    {
        return [SuporteTecnicoServiceProvider::class];
    }

    protected function defineEnvironment($app): void
    {
        $app['config']->set('app.key', 'base64:' . base64_encode(str_repeat('a', 32)));
        $app['config']->set('database.default', 'testing');
        $app['config']->set('suporte-tecnico.api', ['url' => self::BASE, 'login' => 'sistema', 'senha' => 'segredo', 'timeout' => 5]);
    }

    protected function fingirApi(): void
    {
        Http::fake(function (Request $r) {
            $url = $r->url();
            $conta = str_replace('Bearer tk-', '', $r->header('Authorization')[0] ?? '');
            $meus = ['cliente-a' => [10], 'cliente-b' => [20]][$conta] ?? [];
            $c = fn (int $id) => ['id' => $id, 'titulo' => "Chamado {$id}", 'status' => 'Aberto', 'tem_nova_mensagem_dynamika' => true, 'atendido_por' => 'Ana Dynamika', 'atendido_por_imagem_url' => "https://dynamika.teste/fotos/{$id}.jpg"];

            return match (true) {
                str_contains($url, '/auth/login') => Http::response(['access_token' => 'tk-' . $r['username']]),
                str_contains($url, '/chamado/create') => Http::response(['success' => true, 'message' => 'Criado.', 'chamado' => ['id' => 10]]),
                str_contains($url, '/chamado/update') => Http::response(['success' => true, 'message' => 'Enviada.']),
                str_contains($url, '/chamado/view') => in_array((int) $r['id'], $meus, true)
                    ? Http::response(['chamado' => $c((int) $r['id']) + ['mensagens' => [['descricao' => '<p>Oi</p><script>x()</script>']]]])
                    : Http::response(['name' => 'Not Found', 'message' => 'Chamado não encontrado.'], 404),
                str_contains($url, '/chamado/meus-chamados-abertos-em-andamento') => Http::response(['chamados' => array_map($c, $meus), 'categorias' => [1 => 'Dúvida', 7 => 'OuveWeb (Sistema Ouvidoria)', 8 => 'Ouveweb', 9 => 'App Ouveweb', 10 => 'Sistema de Ouvidoria (Ouveweb)'], 'prioridades' => [1 => 'Baixa']]),
                str_contains($url, '/chamado/index') => Http::response(['data' => array_map($c, $meus), 'pagination' => ['totalCount' => count($meus)]]),
                str_contains($url, '/chamado/com-novas-mensagens') => Http::response(['total' => count($meus) * ($conta === 'cliente-b' ? 3 : 1)]),
                default => Http::response(['data' => []]),
            };
        });
    }
}
