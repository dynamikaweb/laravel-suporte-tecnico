<?php

namespace DynamikaSolucoesWeb\SuporteTecnico\Tests;

use Illuminate\Http\Client\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Route;

class TelasTest extends TestCase
{
    protected function defineRoutes($router): void
    {
        Route::middleware('web')->name('painel.')->prefix('painel')->group(fn () => Route::suporteTecnicoTelas('suporte', ContextoDeTeste::class));
    }

    public function test_telas_mostram_os_dados_da_conta_do_contexto(): void
    {
        $this->fingirApi();

        $this->withHeader('X-Cliente', 'a')->get('/painel/suporte')->assertOk()
            ->assertSee('Chamado 10')->assertSee('/painel/suporte/chamados/10', false)->assertDontSee('Chamado 20')
            ->assertSee('src="https://dynamika.teste/fotos/10.jpg"', false)->assertSee('Ana Dynamika');
        $this->withHeader('X-Cliente', 'b')->get('/painel/suporte/chamados')->assertOk()->assertSee('Chamado 20')->assertSee('src="https://dynamika.teste/fotos/20.jpg"', false)
            ->assertSee('class="st-linha-nova"', false)->assertSee('Resposta nova');
        $this->withHeader('X-Cliente', 'a')->get('/painel/suporte/chamados/20')->assertNotFound();

        $this->withHeader('X-Cliente', 'b')->get('/painel/suporte/chamados/20')->assertOk()
            ->assertSee('<p>Oi</p>', false)->assertDontSee('<script>x()</script>', false)->assertSee('Enviar mensagem');

        foreach (['avisos', 'manuais', 'video-aulas', 'chamados/novo'] as $tela) {
            $this->get("/painel/suporte/{$tela}")->assertOk();
        }
    }

    public function test_inicio_mostra_os_produtos_com_video_num_modal(): void
    {
        Http::fake([
            self::BASE . '/auth/login' => Http::response(['access_token' => 'tk']),
            self::BASE . '/suporte/inicio' => Http::response(['banners' => [], 'avisos' => [], 'chamados' => [], 'produtos' => [
                ['id' => 1, 'nome' => 'Ouvidoria', 'resumo' => 'Fale & ouça', 'video_url' => 'https://dynamika.teste/v.mp4', 'imagem_url' => 'https://dynamika.teste/thumb.jpg', 'link' => 'https://dynamika.teste/servico/1'],
                ['id' => 2, 'nome' => 'Sem thumb', 'video_url' => 'https://dynamika.teste/b.mp4', 'imagem_url' => null],
            ]]),
        ]);

        $this->get('/painel/suporte')->assertOk()
            ->assertSee('src="https://dynamika.teste/thumb.jpg"', false)->assertSee('data-st-video="https://dynamika.teste/v.mp4"', false)
            ->assertSee('data-st-resumo="Fale &amp; ouça"', false)->assertSee('src="https://dynamika.teste/b.mp4#t=2"', false)
            ->assertSee('id="st-modal-video"', false);
    }

    public function test_inicio_sem_produtos_nao_mostra_a_secao(): void
    {
        $this->fingirApi();

        $this->get('/painel/suporte')->assertOk()->assertDontSee('Produtos da Dynamika')->assertDontSee('id="st-modal-video"', false);
    }

    public function test_componente_blade_mostra_os_produtos_e_o_popup(): void
    {
        $produtos = [['id' => 1, 'nome' => 'Ouvidoria', 'video_url' => 'https://dynamika.teste/v.mp4', 'imagem_url' => 'https://dynamika.teste/thumb.jpg']];
        $tela = '<x-suporte-tecnico::produtos :produtos="$produtos" :popup="$popup" usuario="7" />';

        $this->blade($tela, ['produtos' => $produtos, 'popup' => true])->assertSee('data-st-chave="st-produtos-7"', false)->assertSee('Não quero mais visualizar');
        $this->blade($tela, ['produtos' => $produtos, 'popup' => false])->assertSee('thumb.jpg')->assertDontSee('st-modal-produtos');
        $this->blade($tela, ['produtos' => [], 'popup' => true])->assertDontSee('st-telas');

        Http::fake(['*' => Http::failedConnection()]);
        $this->blade('<x-suporte-tecnico::produtos popup />')->assertDontSee('st-telas');
    }

    public function test_credenciais_sao_montadas_uma_vez_por_requisicao(): void
    {
        $this->fingirApi();
        ContextoDeTeste::$consultas = 0;

        $this->get('/painel/suporte')->assertOk();

        $this->assertSame(1, ContextoDeTeste::$consultas);
    }

    public function test_abre_chamado_e_volta_para_ele(): void
    {
        $this->fingirApi();

        $this->post('/painel/suporte/chamados', [
            'titulo' => 'Erro', 'email_contato' => 'maria@cliente.test', 'id_chamado_categoria' => 1, 'prioridade' => 1,
            'descricao' => '<p>Com <strong>editor</strong></p><img src="x">', 'formato' => 'html',
            'arquivos' => [UploadedFile::fake()->create('print.pdf', 10, 'application/pdf')],
        ])->assertRedirect('/painel/suporte/chamados/10')->assertSessionHas('suporte_tecnico.sucesso', 'Criado.');

        Http::assertSent(fn (Request $r) => str_contains($r->url(), 'chamado/create')
            && str_contains($r->body(), '<strong>editor</strong>') && ! str_contains($r->body(), '<img') && str_contains($r->body(), 'print.pdf'));
    }

    public function test_responde_e_volta_para_o_chamado(): void
    {
        $this->fingirApi();

        $this->from('/painel/suporte/chamados/10')->post('/painel/suporte/chamados/10/mensagens', ['descricao' => 'Segue.'])
            ->assertRedirect('/painel/suporte/chamados/10')->assertSessionHas('suporte_tecnico.sucesso', 'Enviada.');

        $this->from('/painel/suporte/chamados/10')->post('/painel/suporte/chamados/10/mensagens', ['descricao' => ' '])
            ->assertRedirect('/painel/suporte/chamados/10')->assertSessionHasErrors('descricao');
    }

    public function test_novo_chamado_vem_com_a_categoria_padrao(): void
    {
        $this->fingirApi();
        config(['suporte-tecnico.categoria_padrao' => 'Ouveweb (']);

        $this->get('/painel/suporte/chamados/novo')->assertOk()->assertSee('<option value="7" selected>OuveWeb (Sistema Ouvidoria)</option>', false)->assertDontSee('<option value="1" selected>', false);
    }

    public function test_validacao_volta_para_o_formulario(): void
    {
        $this->fingirApi();

        $this->from('/painel/suporte/chamados/novo')->post('/painel/suporte/chamados', [])
            ->assertRedirect('/painel/suporte/chamados/novo')
            ->assertSessionHasErrors(['titulo', 'email_contato', 'id_chamado_categoria', 'prioridade', 'descricao']);
    }

    public function test_conta_sem_credenciais_mostra_aviso_na_tela(): void
    {
        $this->fingirApi();

        $this->withHeader('X-Cliente', 'sem')->get('/painel/suporte')->assertStatus(503)->assertSee('ainda não foi configurado');
    }

    public function test_usa_o_layout_e_o_editor_do_sistema(): void
    {
        $this->fingirApi();
        $this->app['view']->addNamespace('sistema', __DIR__ . '/views');
        config([
            'suporte-tecnico.telas.layout' => 'sistema::layout',
            'suporte-tecnico.telas.secoes' => ['conteudo' => 'corpo', 'titulo' => 'subtitulo', 'migalhas' => 'migalhas'],
            'suporte-tecnico.telas.editor' => 'sistema::editor',
        ]);

        $this->get('/painel/suporte/chamados/novo')->assertOk()
            ->assertSee('<title>Sistema | Abrir chamado</title>', false)
            ->assertSee('<li class="breadcrumb-item"><a href="http://localhost/painel/suporte">Suporte Técnico</a></li>', false)
            ->assertSee('editor-do-sistema:descricao:st-descricao', false)
            ->assertSee('name="formato" value="html"', false);
    }
}
