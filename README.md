dynamikasolucoesweb/laravel-suporte-tecnico
===========================================
![php version](https://img.shields.io/packagist/php-v/dynamikasolucoesweb/laravel-suporte-tecnico)
![pkg version](https://img.shields.io/packagist/v/dynamikasolucoesweb/laravel-suporte-tecnico)
![license](https://img.shields.io/packagist/l/dynamikasolucoesweb/laravel-suporte-tecnico)
![quality](https://img.shields.io/scrutinizer/quality/g/dynamikaweb/laravel-suporte-tecnico)
![build](https://img.shields.io/scrutinizer/build/g/dynamikaweb/laravel-suporte-tecnico)

Suporte Técnico da Dynamika para qualquer sistema Laravel: abrir e acompanhar chamados (com anexos), avisos, manuais e vídeo-aulas, tudo pela API da Dynamika.

- Cliente da API com login, token em cache (um por conta) e nova tentativa quando o token expira.
- Serviço `SuporteTecnico` para usar no Blade, em controllers ou em jobs.
- **Duas interfaces prontas, escolha uma**:
  - telas Blade + Bootstrap 5 (`Route::suporteTecnicoTelas()`), no layout do sistema, sem JavaScript próprio;
  - componente Vue 3 (`SuporteTecnico.vue`) sobre rotas JSON (`Route::suporteTecnico()`), com núcleo em JS puro (`suporte.js`).
- **Várias contas no mesmo sistema**: em sistemas com vários clientes (instituições, empresas), cada cliente tem a sua conta na API e só enxerga os próprios chamados.
- O HTML que vem da API é limpo antes de chegar ao navegador.

Requer PHP 8.2+ e Laravel 12 ou 13. Não cria tabelas.

## Instalação

```bash
composer require dynamikasolucoesweb/laravel-suporte-tecnico
```

Sistema com uma conta só:

```dotenv
SUPORTE_TECNICO_URL=https://.../api
SUPORTE_TECNICO_LOGIN=
SUPORTE_TECNICO_SENHA=
```

Categoria que já vem marcada ao abrir chamado, pelo nome cadastrado na Dynamika, sem diferenciar maiúsculas e acentos: vale a de nome igual; se não houver, a primeira que começa com o texto; e, por último, a primeira que o contém (`Ouveweb` pega "Ouveweb (Sistema Ouvidoria)" e "Sistema de Ouvidoria (Ouveweb)"). Sem nenhuma, o campo fica sem seleção:

```dotenv
SUPORTE_TECNICO_CATEGORIA=Ouveweb
```

Outras opções (anexos, prazo de resposta exibido, tempos-limite) em `php artisan vendor:publish --tag=suporte-tecnico-config`.

Tempos-limite da API, em segundos (`suporte-tecnico.api`): `timeout` 15 para as telas, `timeout_envio` 60 para envio com anexos e `timeout_conexao` 5 para abrir a conexão. Com a API fora do ar, a tela mostra o aviso de indisponível em vez de prender o PHP.

## Uso no servidor

```php
use DynamikaSolucoesWeb\SuporteTecnico\Credenciais;
use DynamikaSolucoesWeb\SuporteTecnico\SuporteTecnico;

$suporte = app(SuporteTecnico::class);                                  // conta do .env
$suporte = SuporteTecnico::com(new Credenciais($url, $login, $senha));  // outra conta (ex.: a do cliente)

$suporte->chamadosEmAberto();           // ['chamados' => [...], 'categorias' => [...], 'prioridades' => [...]]
$suporte->chamados(['q' => 'erro', 'page' => 2]);
$suporte->chamado(123);                 // com as mensagens; null se a conta não tem esse chamado
$suporte->abrir($dados, $arquivos, ['nome' => 'Maria', 'email' => 'maria@...']);
$suporte->responder(123, '<p>Segue o print.</p>', $arquivos);
$suporte->avisos(); $suporte->banners(); $suporte->manuais(); $suporte->videoAulas(); $suporte->produtos();
$suporte->contarRespostas(); $suporte->contarAvisos();   // em cache, sem travar a página se a API cair
$suporte->testarConexao($url, $login, $senha);           // lança exceção com a mensagem da API se falhar
```

Sem credenciais, os métodos lançam `Exceptions\SuporteNaoConfigurado` (os contadores devolvem 0); com a API fora do ar, `Exceptions\FalhaNaApi`. Nas rotas de `Route::suporteTecnico()` e em qualquer requisição JSON, as duas viram 503/502 com mensagem (mesmo com a rota aberta direto no navegador); nas demais, o sistema decide o que mostrar (ex.: `$exceptions->map(...)` no `bootstrap/app.php`).

## Produtos

O início do suporte, nas duas interfaces, mostra a thumb dos produtos da Dynamika que têm vídeo de apresentação, acima dos chamados: quatro por linha no computador, duas no tablet e uma no celular. Ao clicar, o vídeo abre num modal, com o resumo e o link do produto. Produto sem thumb mostra um quadro do vídeo.

Quais produtos aparecem é definido no cadastro da Dynamika, inclusive as contas que já têm cada um e deixam de vê-lo. Sem produtos, ou com a API anterior a esse recurso, nada é mostrado. Para montar outra tela, `$suporte->produtos()` devolve a lista com `id`, `nome`, `resumo`, `video_url`, `imagem_url` e `link`.

### Na tela inicial do sistema

Nas telas Blade (Bootstrap 5):

```blade
<x-suporte-tecnico::produtos popup />
```

No Vue, com as rotas JSON registradas:

```vue
<script setup>
import ProdutosDoPainel from '@suporte-tecnico/vue/ProdutosDoPainel.vue'
</script>

<template>
    <ProdutosDoPainel url="/painel/suporte/api" :usuario="usuario.id" popup class="meu-tema" />
</template>
```

Com `popup`, os produtos também abrem numa janela, a cada 15 dias para cada usuário (`intervalo`, em dias), até a pessoa marcar "Não quero mais visualizar"; a escolha fica no navegador. Se já houver outra janela aberta na tela, o popup espera a próxima visita. A lista fica 1 hora em cache no servidor. Sem conta configurada ou com a API fora do ar, nada aparece e a tela abre normalmente.

O componente Blade usa a conta do binding de `Credenciais` e o usuário logado; em sistema com várias contas, passe `:produtos="$suporte->produtosDoPainel()"`.

## Contexto: qual conta e em nome de quem

As rotas JSON perguntam ao **contexto** com qual conta da API falar e quem está usando. O padrão (`Contextos\Padrao`) usa a conta do `.env` e o usuário logado. Em sistema com vários clientes, implemente `Contracts\Contexto` e devolva a conta do cliente de quem está logado:

```php
use DynamikaSolucoesWeb\SuporteTecnico\Contracts\Contexto;
use DynamikaSolucoesWeb\SuporteTecnico\Credenciais;
use Illuminate\Http\Request;

class ContextoDoPainel implements Contexto
{
    public function credenciais(Request $request): Credenciais
    {
        $empresa = $request->user()->empresa;

        return new Credenciais(config('suporte-tecnico.api.url'), (string) $empresa->suporte_login, (string) $empresa->suporte_senha);
    }

    public function autor(Request $request): ?array
    {
        return ['nome' => $request->user()->name, 'email' => $request->user()->email];
    }
}
```

O contexto vale para as duas interfaces (`Route::suporteTecnicoTelas('suporte', ContextoDoPainel::class)` também o recebe). Quem abre ou responde por elas é identificado no início da mensagem ("Enviado por Maria (maria@...)"), porque várias pessoas do mesmo cliente usam a mesma conta. `autor()` devolvendo `null` não identifica.

## Telas Blade + Bootstrap 5

Para sistemas sem Vue (ex.: admin em AdminLTE 4). Registre dentro do grupo de rotas do sistema:

```php
Route::middleware('auth')->name('admin.')->prefix('admin')->group(function () {
    Route::suporteTecnicoTelas('suporte');   // admin.suporte.index, admin.suporte.chamados.index...
});
```

| Rota (nome) | Caminho | Tela |
|---|---|---|
| `suporte.index` | `/` | avisos, banners, produtos e chamados em andamento |
| `suporte.chamados.index` | `/chamados?q=&categoria=&page=` | todos os chamados, com filtro |
| `suporte.chamados.create` / `.store` | `/chamados/novo`, `POST /chamados` | abrir chamado (com anexos) |
| `suporte.chamados.show` / `.responder` | `/chamados/{id}`, `POST /chamados/{id}/mensagens` | conversa e resposta |
| `suporte.avisos.index` | `/avisos` | avisos |
| `suporte.manuais.index` | `/manuais` | manuais, com o PDF num modal |
| `suporte.video-aulas.index` | `/video-aulas` | vídeo-aulas, num modal |

Sem configuração, as telas usam uma página própria com o Bootstrap da CDN. Para usar o layout do sistema, publique a configuração (`php artisan vendor:publish --tag=suporte-tecnico-config`) e informe a view e os nomes das seções:

```php
'telas' => [
    'layout' => 'admin.layouts.app',
    'secoes' => ['conteudo' => 'content_body', 'titulo' => 'subtitle', 'migalhas' => 'breadcrumb'],
    'editor' => 'admin.suporte.editor',
],
```

- `migalhas`: seção do breadcrumb, se o layout tiver uma; recebe itens `<li class="breadcrumb-item">`.
- `editor`: view com o editor de texto do sistema, usada na abertura e nas respostas. Recebe `$nome`, `$id` e `$valor`, e mostra o próprio erro de validação. O pacote envia `formato=html` e limpa o HTML como nas rotas JSON. Sem editor, os campos são um `textarea`.

O layout precisa do CSS e do JS do Bootstrap 5.3 (modais dos manuais e vídeos). As telas usam só as variáveis do Bootstrap, então acompanham o tema do sistema, inclusive o escuro. Para mudar o HTML, publique as views com `php artisan vendor:publish --tag=suporte-tecnico-views` (vão para `resources/views/vendor/suporte-tecnico/`).

Os nomes das rotas não colidem com os das rotas JSON. Os controllers das duas interfaces têm o mesmo nome curto (`SuporteController`): sistemas que tiram a permissão do nome do controller veem as duas como o recurso `suporte`. Se a conta não estiver configurada ou a API cair, as telas mostram um aviso no layout do sistema (503/502).

## Rotas JSON

Usadas pelo componente Vue. Registre dentro do grupo de rotas do seu sistema, que define login, middlewares e prefixo de nome:

```php
Route::middleware('auth')->name('painel.')->prefix('painel')->group(function () {
    Route::inertia('suporte', 'Suporte');                        // a página que monta o componente
    Route::suporteTecnico('suporte/api', ContextoDoPainel::class); // as rotas JSON
});
```

| Método | Caminho | Resposta |
|---|---|---|
| GET | `/` | `{ banners, avisos, chamados, produtos }` (chamados em andamento da conta) |
| GET | `/formulario` | `{ categorias, categoria_padrao, prioridades, email, prazo, anexos }` |
| GET | `/chamados?q=&categoria=&page=` | `{ data, pagination, categorias }` |
| POST | `/chamados` | multipart: `titulo, email_contato, id_chamado_categoria, prioridade, descricao, arquivos[]` → 201 `{ id, message }` |
| GET | `/chamados/{id}` | `{ chamado }` com `mensagens` e `encerrado`; 404 se a conta não tem o chamado |
| POST | `/chamados/{id}/mensagens` | multipart: `descricao, arquivos[]` → `{ message, chamado }` |
| GET | `/avisos` | `{ data }` |
| GET | `/manuais?q=&categoria=&page=` | `{ data, pagination, categorias }` |
| GET | `/video-aulas?q=&categoria=&page=` | `{ data, pagination, categorias }` |
| GET | `/contadores` | `{ respostas, avisos }` |
| GET | `/produtos` | `{ data }`, vazio se a API falhar |

`descricao` chega como texto simples e vira parágrafos (escapados) antes de ir para a API. Erros de validação voltam em 422, no formato do Laravel. Categorias e prioridades vêm como lista `[{ valor, rotulo }]`; `categoria_padrao` é o `valor` da categoria de `suporte-tecnico.categoria_padrao` (nome igual, que começa com ele ou que o contém, nessa ordem), ou `null`.

## Componente Vue

Os arquivos JS ficam no próprio pacote, em `vendor/dynamikasolucoesweb/laravel-suporte-tecnico/resources/js`. Aponte um alias do Vite para lá e o `composer update` já traz o front novo, sem copiar nada para o sistema:

```js
// vite.config.js
import { existsSync, realpathSync } from 'node:fs'
import { fileURLToPath } from 'node:url'
import { defineConfig, searchForWorkspaceRoot } from 'vite'

const suporteTecnico = fileURLToPath(new URL('./vendor/dynamikasolucoesweb/laravel-suporte-tecnico/resources/js', import.meta.url))

export default defineConfig({
    resolve: {
        alias: { '@suporte-tecnico': suporteTecnico },
        dedupe: ['vue'], // os .vue do pacote usam o Vue do sistema
    },
    server: {
        // só é preciso quando o pacote está instalado por link (repositório path do Composer)
        fs: { allow: [searchForWorkspaceRoot(process.cwd()), existsSync(suporteTecnico) ? realpathSync(suporteTecnico) : suporteTecnico] },
    },
    // plugins: [laravel(...), vue()],
})
```

O build do front precisa da pasta `vendor/`: no deploy, rode o `composer install` antes do `npm run build`.

- `suporte.js`: núcleo sem dependências (`criarSuporte({ url })`), com um método por rota. Envia o `X-XSRF-TOKEN` do Laravel e devolve `ErroSuporte` (com `status` e `erros` de validação) quando a resposta não é 2xx.
- `vue/SuporteTecnico.vue`: o suporte inteiro (início, chamados, abrir, conversa, avisos, manuais e vídeo-aulas). Precisa do `@vitejs/plugin-vue`.

Para alterar os arquivos, dá para copiá-los com `php artisan vendor:publish --tag=suporte-tecnico-js` (vão para `resources/js/vendor/suporte-tecnico/`), mas aí cada atualização do pacote exige publicar de novo com `--force`.

```vue
<script setup>
import SuporteTecnico from '@suporte-tecnico/vue/SuporteTecnico.vue'
</script>

<template>
    <SuporteTecnico url="/painel/suporte/api" titulo="Suporte técnico" class="meu-tema" />
</template>
```

A navegação interna usa o hash da URL (`#/chamados/12`), então funciona em qualquer página, com ou sem Inertia ou vue-router. O CSS é próprio (classes `st-*`) e não depende do CSS do sistema. Para combinar com o visual do sistema, troque as variáveis:

```css
.meu-tema {
    --st-cor: #0b4f8a;      /* botões, abas, links */
    --st-cor-texto: #fff;
    --st-texto: #1c1c1a;
    --st-suave: #55554f;
    --st-borda: #e4e4e0;
    --st-fundo: #fff;
    --st-fundo-2: #f6f6f4;
    --st-raio: 8px;
    --st-erro: #b42318;     /* cores de status: no tema escuro, use tons claros */
    --st-ok: #067647;
    --st-atencao: #93370d;
}
```

A classe vai no próprio componente (`<SuporteTecnico class="meu-tema" />` ou `createApp(SuporteTecnico, { class: 'meu-tema' })`). Os padrões do pacote têm peso zero (`:where(.st)`), então a classe do sistema sempre vence, em qualquer ordem de CSS. Com Bootstrap 5, dá para apontar tudo para as variáveis dele (`--bs-primary`, `--bs-body-bg`, `--bs-danger-text-emphasis`...) e o suporte acompanha o tema escuro.

Props: `url` (rotas JSON), `api` (um objeto de `criarSuporte`, para trocar cabeçalhos ou o `fetch`), `titulo`, `mostrarTitulo` e `editor`.

### Contador no menu

Para mostrar no menu do sistema quantas novidades o suporte tem (chamados com resposta nova e avisos):

```vue
<script setup>
import { onMounted, ref } from 'vue'
import { contadoresDoSuporte } from '@suporte-tecnico/suporte.js'

const suporte = ref({ respostas: 0, avisos: 0, total: 0 })
onMounted(async () => { suporte.value = await contadoresDoSuporte({ url: '/painel/suporte/api' }) })
</script>

<template>
    <a href="/painel/suporte">Suporte técnico <span v-if="suporte.total">{{ suporte.total }}</span></a>
</template>
```

O resultado fica 3 minutos na sessão do navegador (opção `validade`, em milissegundos), para não consultar a API a cada página; se a API falhar, volta zero. Quando a pessoa abre o `SuporteTecnico.vue`, ele consulta os números de novo e atualiza esse cache, e o menu acompanha na página seguinte.

### Editor de texto

Sem `editor`, a descrição e as respostas são um campo de texto simples. Para usar o editor do sistema, passe um componente com `v-model` de HTML (ele recebe também o `id` do campo). O pacote envia `formato=html` e o servidor limpa o HTML: ficam formatação, listas, links e tabelas; imagens, vídeos, frames e scripts saem. Editor vazio (`<p><br></p>`) conta como campo vazio.

```vue
<script setup>
import { h } from 'vue'
import EditorTexto from '@/Componentes/EditorTexto.vue'

const EditorSuporte = (props, { attrs }) => h(EditorTexto, { ...attrs, altura: 260 })
</script>

<template>
    <SuporteTecnico url="/painel/suporte/api" :editor="EditorSuporte" />
</template>
```

Os manuais abrem num modal com o PDF (e o botão Baixar PDF). A conversa do chamado tem altura máxima, abre na última mensagem e continua no fim quando chegam imagens ou a largura muda, a menos que a pessoa tenha rolado para cima.

## Testes

```bash
composer install && vendor/bin/phpunit
```
