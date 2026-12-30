# Changelog

## 1.4.1

- 4 produtos por linha no computador, no início do sistema e no início do suporte, nas telas Blade e no Vue; tablet, celular e janela continuam iguais.

## 1.4.0

- Produtos na tela inicial do sistema: `<x-suporte-tecnico::produtos />` nas telas Blade e `vue/ProdutosDoPainel.vue` no Vue, com popup opcional que aparece de tempos em tempos e pode ser dispensado de vez ("Não quero mais visualizar").
- `SuporteTecnico::produtosDoPainel()`, em cache e sem exceção, e a rota JSON `/produtos`.

## 1.3.0

- Início com a thumb dos produtos da Dynamika que têm vídeo de apresentação, nas telas Blade e no componente Vue: ao clicar, o vídeo abre num modal com o resumo e o link do produto.
- `produtos` na rota JSON do início e em `SuporteTecnico::inicio()`, e o método `SuporteTecnico::produtos()`. Com a API anterior a esse recurso, a lista vem vazia.
- Página padrão das telas Blade (sem `telas.layout`): corrigido o hash de integridade do JavaScript do Bootstrap, que fazia o navegador bloqueá-lo e nenhum modal abrir.

## 1.2.1

- `categoria_padrao` também acha a categoria cujo nome começa com o texto e, por último, a que o contém (`Ouveweb` pega "Ouveweb (Sistema Ouvidoria)" e "Sistema de Ouvidoria (Ouveweb)"); o nome igual continua tendo preferência.

## 1.2.0

- `categoria_padrao` (env `SUPORTE_TECNICO_CATEGORIA`): nome da categoria que já vem marcada ao abrir chamado, no componente Vue, nas telas Blade e no `/formulario` (para apps).
- Abas do componente Vue sem a rolagem vertical que aparecia sob a linha das abas.

## 1.1.0

- Início numa consulta só (`suporte/inicio` da API) e os dois contadores também (`suporte/contagem`), guardados juntos num cache por conta.
- Com a API anterior a esses endpoints, volta sozinho às consultas antigas, uma de cada vez.

## 1.0.1

- Início volta a fazer uma consulta de cada vez: a API da Dynamika responde 500 a consultas simultâneas da mesma conta, e a tela mostrava "indisponível" (`Cliente::getVarios` removido).
- Leitura (GET) que receber erro 5xx é refeita uma vez, após 200 ms, para quando duas abas ou a tela e o contador consultam ao mesmo tempo. Envios não são refeitos, para não duplicar chamado ou mensagem.

## 1.0.0

- Cliente da API da Dynamika (chamados, avisos, banners, manuais e vídeo-aulas), com token em cache por conta.
- Serviço `SuporteTecnico`, com `SuporteTecnico::com($credenciais)` para sistemas com várias contas.
- Contexto das rotas JSON (`Contracts\Contexto`): qual conta usar e quem está pedindo.
- Rotas JSON (`Route::suporteTecnico()`), núcleo `suporte.js` e componente Vue 3 `SuporteTecnico.vue`.
- Prop `editor` para usar o editor de texto do sistema na abertura e nas respostas (`formato=html`, limpo por `Html::deEditor`, sem imagens).
- Manuais em modal com o PDF; conversa com altura máxima que fica na última mensagem, com folga antes da linha que a separa da resposta.
- `contadoresDoSuporte()` no `suporte.js`: contadores para o menu do sistema, com cache na sessão do navegador.
- Front usado direto do pacote por alias do Vite (`@suporte-tecnico`); o `vendor:publish` dos arquivos JS ficou opcional.
- Tema: padrões com peso zero (`:where(.st)`) e alertas com cores derivadas de `--st-erro`/`--st-ok`/`--st-atencao` e `--st-fundo`, para funcionar no tema escuro.
- Nas rotas JSON, conta não configurada ou API fora do ar respondem 503/502 em JSON mesmo sem `Accept: application/json`.
- Telas Blade + Bootstrap 5 (`Route::suporteTecnicoTelas()`), para sistemas sem Vue: no layout do sistema (`telas.layout` e `telas.secoes`), com o editor de texto do sistema (`telas.editor`). Mesmas validações e mesmo contexto das rotas JSON; nelas, conta não configurada ou API fora do ar mostram um aviso na tela.
- Foto do atendente (`atendido_por_imagem_url`, ou a inicial do nome) no início, na lista de chamados e no chamado, nas telas Blade e no componente Vue.
- Manuais em cartões (até 4 por linha) com ícone de PDF, categoria, descrição e botões próprios (Visualizar em tom suave e Baixar só com ícone), nas telas Blade e no componente Vue.
- Chamado com resposta nova destacado na lista (linha em vermelho claro e selo "Resposta nova" ao lado do assunto), nas telas Blade e no componente Vue.
- Telas Blade: coluna Ações na lista de chamados, com botão de olho que abre o chamado.
- Telas Blade sem `btn-primary`: botões e realces usam o `info` do Bootstrap; filtros num cartão.
- Início com as três consultas (banners, avisos, chamados em aberto) em paralelo: a tela espera a mais lenta, não a soma (`Cliente::getVarios`, `SuporteTecnico::inicio`).
- Tempos-limite separados: `api.timeout` 15 s, `api.timeout_envio` 60 s (anexos) e `api.timeout_conexao` 5 s.
- Credenciais do contexto montadas uma vez por requisição.
- Requer Laravel 12 ou 13 (todas as versões do 11 têm alertas de segurança e o Composer não as instala).
- Configuração do Scrutinizer.
