<?php

namespace DynamikaSolucoesWeb\SuporteTecnico\Tests;

use DynamikaSolucoesWeb\SuporteTecnico\Credenciais;
use DynamikaSolucoesWeb\SuporteTecnico\Exceptions\SuporteNaoConfigurado;
use DynamikaSolucoesWeb\SuporteTecnico\SuporteTecnico;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Route;

class SuporteTecnicoTest extends TestCase
{
    protected function defineRoutes($router): void
    {
        Route::middleware('api')->group(fn () => Route::suporteTecnico('suporte', ContextoDeTeste::class));
    }

    private function abrir(string $cliente = 'a')
    {
        return $this->withHeader('X-Cliente', $cliente)->postJson('/suporte/chamados', [
            'titulo' => 'Chamado 10', 'email_contato' => 'maria@cliente.test', 'id_chamado_categoria' => 1, 'prioridade' => 1, 'descricao' => "Linha <1>\n\nLinha 2",
        ]);
    }

    public function test_abre_chamado_na_conta_do_contexto_e_identifica_o_autor(): void
    {
        $this->fingirApi();

        $this->abrir()->assertCreated()->assertJsonPath('id', 10);

        Http::assertSent(fn (Request $r) => str_contains($r->url(), 'auth/login') && $r['username'] === 'cliente-a');
        Http::assertSent(fn (Request $r) => str_contains($r->url(), 'chamado/create') && $r->hasHeader('Authorization', 'Bearer tk-cliente-a')
            && str_contains($r['descricao'], 'Enviado por <strong>Maria &lt;Teste&gt;</strong> (maria@cliente.test)')
            && str_contains($r['descricao'], '<p>Linha &lt;1&gt;</p><p>Linha 2</p>'));
    }

    public function test_cada_conta_usa_o_proprio_token_e_ve_os_proprios_chamados(): void
    {
        $this->fingirApi();

        $this->withHeader('X-Cliente', 'a')->getJson('/suporte')->assertJsonCount(1, 'chamados')->assertJsonPath('chamados.0.id', 10);
        $this->withHeader('X-Cliente', 'b')->getJson('/suporte/chamados')->assertJsonCount(1, 'data')->assertJsonPath('data.0.id', 20);
        $this->withHeader('X-Cliente', 'a')->getJson('/suporte/chamados/20')->assertNotFound();
        $this->withHeader('X-Cliente', 'a')->postJson('/suporte/chamados/20/mensagens', ['descricao' => 'Oi'])->assertNotFound();
        $this->withHeader('X-Cliente', 'b')->getJson('/suporte/chamados/20')->assertOk()->assertJsonPath('chamado.mensagens.0.descricao', '<p>Oi</p>');

        Http::assertNotSent(fn (Request $r) => str_contains($r->url(), 'chamado/update'));
        $this->assertSame('tk-cliente-a', Cache::get('suporte_tecnico.token.' . (new Credenciais(self::BASE, 'cliente-a', ''))->conta()));
        $this->assertSame('tk-cliente-b', Cache::get('suporte_tecnico.token.' . (new Credenciais(self::BASE, 'cliente-b', ''))->conta()));
    }

    public function test_contadores_sao_de_cada_conta(): void
    {
        $this->fingirApi();

        $this->withHeader('X-Cliente', 'a')->getJson('/suporte/contadores')->assertJsonPath('respostas', 1);
        $this->withHeader('X-Cliente', 'b')->getJson('/suporte/contadores')->assertJsonPath('respostas', 3);
    }

    public function test_responde_no_chamado_da_conta(): void
    {
        $this->fingirApi();

        $this->withHeader('X-Cliente', 'a')->postJson('/suporte/chamados/10/mensagens', ['descricao' => 'Segue o print.'])
            ->assertOk()->assertJsonPath('message', 'Enviada.')->assertJsonPath('chamado.encerrado', false);
        Http::assertSent(fn (Request $r) => str_contains($r->url(), 'chamado/update?id=10') && str_contains($r['descricao'], '<p>Segue o print.</p>'));
    }

    public function test_token_vencido_faz_novo_login(): void
    {
        $conta = app(Credenciais::class)->conta();
        Cache::forever("suporte_tecnico.token.{$conta}", 'vencido');
        Http::fake([
            self::BASE . '/auth/login' => Http::response(['access_token' => 'novo']),
            self::BASE . '/aviso/index*' => Http::sequence()->push([], 401)->push(['data' => [['nome' => 'Aviso']]]),
        ]);

        $this->assertSame('Aviso', app(SuporteTecnico::class)->avisos()[0]['nome']);
        $this->assertSame('novo', Cache::get("suporte_tecnico.token.{$conta}"));
    }

    public function test_inicio_vem_numa_consulta_e_refaz_o_login_se_o_token_venceu(): void
    {
        $conta = app(Credenciais::class)->conta();
        Cache::forever("suporte_tecnico.token.{$conta}", 'vencido');
        Http::fake(function (Request $r) {
            if (str_contains($r->url(), '/auth/login')) {
                return Http::response(['access_token' => 'novo']);
            }
            if ($r->hasHeader('Authorization', 'Bearer vencido')) {
                return Http::response([], 401);
            }

            return Http::response(['banners' => [['legenda' => 'Banner']], 'avisos' => [['nome' => 'Aviso']], 'chamados' => [['id' => 7]]]);
        });

        $r = app(SuporteTecnico::class)->inicio();

        $this->assertSame(['Banner', 'Aviso', 7], [$r['banners'][0]['legenda'], $r['avisos'][0]['nome'], $r['chamados'][0]['id']]);
        $this->assertSame('novo', Cache::get("suporte_tecnico.token.{$conta}"));
        $this->assertSame(['suporte/inicio', 'auth/login', 'suporte/inicio'], $this->enviados());
    }

    public function test_api_sem_suporte_inicio_faz_uma_consulta_de_cada_vez_e_refaz_a_leitura_que_deu_500(): void
    {
        Http::fake([
            self::BASE . '/auth/login' => Http::response(['access_token' => 'tk']),
            self::BASE . '/suporte/inicio' => Http::response('', 404),
            self::BASE . '/aviso/index' => Http::sequence()->push('erro', 500)->push(['data' => [['nome' => 'Aviso']]]),
            '*' => Http::response(['data' => []]),
        ]);

        $this->getJson('/suporte')->assertOk()->assertJsonPath('avisos.0.nome', 'Aviso')->assertJsonPath('produtos', []);
        $this->assertSame(
            ['auth/login', 'suporte/inicio', 'banner/index', 'aviso/index', 'aviso/index', 'chamado/meus-chamados-abertos-em-andamento'],
            $this->enviados()
        );
    }

    public function test_inicio_e_produtos_trazem_so_os_produtos_com_video(): void
    {
        $produtos = [['id' => 2, 'nome' => 'Sem vídeo', 'video_url' => null], ['id' => 1, 'nome' => 'Ouvidoria', 'resumo' => 'Fale & ouça', 'video_url' => 'https://dynamika.teste/v.mp4', 'imagem_url' => 'https://dynamika.teste/thumb.jpg', 'link' => 'https://dynamika.teste/servico/1']];
        Http::fake([
            self::BASE . '/auth/login' => Http::response(['access_token' => 'tk']),
            self::BASE . '/suporte/inicio' => Http::response(['banners' => [], 'avisos' => [], 'chamados' => [], 'produtos' => $produtos]),
            self::BASE . '/produto/index' => Http::response(['data' => $produtos]),
        ]);

        $this->getJson('/suporte')->assertOk()->assertJsonCount(1, 'produtos')->assertJsonPath('produtos.0.nome', 'Ouvidoria');
        $this->assertSame([1], array_column(app(SuporteTecnico::class)->produtos(), 'id'));
    }

    public function test_produtos_do_painel_ficam_em_cache_e_nao_quebram_a_tela(): void
    {
        Http::fake([
            self::BASE . '/auth/login' => Http::response(['access_token' => 'tk']),
            self::BASE . '/produto/index' => Http::response(['data' => [['id' => 1, 'nome' => 'Ouvidoria', 'video_url' => 'https://dynamika.teste/v.mp4']]]),
        ]);

        $this->getJson('/suporte/produtos')->assertOk()->assertJsonPath('data.0.id', 1);
        $this->getJson('/suporte/produtos')->assertOk()->assertJsonCount(1, 'data');
        $this->assertSame(['auth/login', 'produto/index'], $this->enviados());

        $this->withHeader('X-Cliente', 'sem')->getJson('/suporte/produtos')->assertOk()->assertExactJson(['data' => []]);
    }

    public function test_produtos_do_painel_com_a_api_fora_esperam_antes_de_tentar_de_novo(): void
    {
        Http::fake(['*' => Http::failedConnection()]);
        $suporte = app(SuporteTecnico::class);

        $this->assertSame([], $suporte->produtosDoPainel());
        $consultas = count($this->enviados());
        $this->assertSame([], $suporte->produtosDoPainel());
        $this->assertCount($consultas, $this->enviados());
    }

    public function test_contadores_vem_numa_consulta_e_ficam_em_cache(): void
    {
        Http::fake([
            self::BASE . '/auth/login' => Http::response(['access_token' => 'tk']),
            self::BASE . '/suporte/contagem' => Http::response(['respostas' => 2, 'avisos' => 5]),
        ]);

        $this->getJson('/suporte/contadores')->assertOk()->assertExactJson(['respostas' => 2, 'avisos' => 5]);
        $this->getJson('/suporte/contadores')->assertOk()->assertExactJson(['respostas' => 2, 'avisos' => 5]);
        $this->assertSame(['auth/login', 'suporte/contagem'], $this->enviados());
    }

    /** @return string[] os endpoints chamados, em ordem */
    private function enviados(): array
    {
        return Http::recorded()->map(fn ($par) => str_replace(self::BASE . '/', '', $par[0]->url()))->all();
    }

    public function test_envio_com_500_nao_e_refeito_para_nao_duplicar_o_chamado(): void
    {
        Http::fake([
            self::BASE . '/auth/login' => Http::response(['access_token' => 'tk']),
            '*' => Http::response('erro', 500),
        ]);

        $this->abrir()->assertStatus(502);
        Http::assertSentCount(2); // login e um único chamado/create
    }

    public function test_api_com_erro_tambem_na_segunda_tentativa_responde_502(): void
    {
        Http::fake([
            self::BASE . '/auth/login' => Http::response(['access_token' => 'tk']),
            self::BASE . '/aviso/index' => Http::response('erro', 500),
            '*' => Http::response(['data' => []]),
        ]);

        $this->getJson('/suporte')->assertStatus(502);
    }

    public function test_api_fora_do_ar_no_inicio_responde_502(): void
    {
        Http::fake([
            self::BASE . '/auth/login' => Http::response(['access_token' => 'tk']),
            self::BASE . '/banner/*' => Http::failedConnection(),
            '*' => Http::response(['data' => []]),
        ]);

        $this->getJson('/suporte')->assertStatus(502)->assertJsonPath('message', 'O Suporte Técnico está indisponível no momento. Tente de novo em alguns minutos.');
    }

    public function test_conta_sem_credenciais_responde_503_e_contador_zero(): void
    {
        $this->fingirApi();

        $this->withHeader('X-Cliente', 'sem')->getJson('/suporte/avisos')->assertStatus(503);
        $this->withHeader('X-Cliente', 'sem')->get('/suporte/avisos')->assertStatus(503)->assertJsonStructure(['message']);
        $this->withHeader('X-Cliente', 'sem')->getJson('/suporte/contadores')->assertOk()->assertJsonPath('respostas', 0);

        $this->expectException(SuporteNaoConfigurado::class);
        SuporteTecnico::com(new Credenciais(self::BASE, 'x', ''))->avisos();
    }

    public function test_formulario_traz_a_categoria_padrao_pelo_nome(): void
    {
        $this->fingirApi();
        $this->getJson('/suporte/formulario')->assertOk()->assertJsonPath('categoria_padrao', null);

        config(['suporte-tecnico.categoria_padrao' => 'ouveweb']);
        $this->getJson('/suporte/formulario')->assertOk()->assertJsonPath('categoria_padrao', 8);

        config(['suporte-tecnico.categoria_padrao' => 'OUVEWEB (sistema']);
        $this->getJson('/suporte/formulario')->assertOk()->assertJsonPath('categoria_padrao', 7)->assertJsonPath('categorias.1', ['valor' => 7, 'rotulo' => 'OuveWeb (Sistema Ouvidoria)']);

        config(['suporte-tecnico.categoria_padrao' => '(ouveweb)']);
        $this->getJson('/suporte/formulario')->assertOk()->assertJsonPath('categoria_padrao', 10);

        config(['suporte-tecnico.categoria_padrao' => 'Sistema']);
        $this->getJson('/suporte/formulario')->assertOk()->assertJsonPath('categoria_padrao', 10);

        config(['suporte-tecnico.categoria_padrao' => 'Inexistente']);
        $this->getJson('/suporte/formulario')->assertOk()->assertJsonPath('categoria_padrao', null);
    }

    public function test_validacao_dos_campos(): void
    {
        $this->fingirApi();
        $this->postJson('/suporte/chamados', [])->assertUnprocessable()->assertJsonValidationErrors(['titulo', 'email_contato', 'id_chamado_categoria', 'prioridade', 'descricao']);
    }
}
