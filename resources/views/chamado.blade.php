@use('DynamikaSolucoesWeb\SuporteTecnico\Http\Controllers\Telas\SuporteController', 'Telas')
@extends('suporte-tecnico::_base')

@section('st-migalhas')
    <li class="breadcrumb-item"><a href="{{ $rota('chamados.index') }}">Chamados</a></li>
@endsection

@section('st-conteudo')
    <a href="{{ $rota('chamados.index') }}" class="d-inline-block small mb-3">← Chamados</a>

    <div class="row g-3">
        <div class="col-lg-8 order-2 order-lg-1">
            <div class="card shadow-sm">
                <div class="card-body">
                    <h2 class="h5 fw-bold mb-3">Conversa</h2>
                    <ol class="st-conversa" id="st-conversa" tabindex="0" aria-label="Mensagens do chamado">
                        @forelse ($chamado['mensagens'] as $mensagem)
                            <li @class(['st-mensagem', 'st-mensagem-suporte' => ! empty($mensagem['is_suporte'])])>
                                @if (! empty($mensagem['autor_avatar_url']))
                                    <img src="{{ $mensagem['autor_avatar_url'] }}" alt="" class="st-avatar">
                                @endif
                                <div class="d-grid gap-1" style="min-width: 0">
                                    <p class="st-meta small mb-0">
                                        <strong>{{ $mensagem['autor_nome'] ?? (empty($mensagem['is_suporte']) ? 'Você' : 'Dynamika') }}</strong>
                                        <span class="text-body-secondary">{{ Telas::data($mensagem['data_criacao'] ?? null) }}</span>
                                    </p>
                                    <div class="st-balao">
                                        {{-- Limpo por Html::limpar no controller. --}}
                                        <div class="st-descricao">{!! $mensagem['descricao'] !!}</div>
                                        @if (! empty($mensagem['arquivos']))
                                            <div class="d-flex flex-wrap gap-2">
                                                @foreach ($mensagem['arquivos'] as $arquivo)
                                                    <a href="{{ $arquivo['url'] ?? '#' }}" target="_blank" rel="noopener" class="st-arquivo">
                                                        @if (! empty($arquivo['is_imagem']))
                                                            <img src="{{ $arquivo['url'] }}" alt="">
                                                        @endif
                                                        <span>📎 {{ $arquivo['nome_original'] ?? $arquivo['file_name'] ?? 'Anexo' }}</span>
                                                    </a>
                                                @endforeach
                                            </div>
                                        @endif
                                    </div>
                                </div>
                            </li>
                        @empty
                            <li class="text-center text-body-secondary py-4">Nenhuma mensagem neste chamado.</li>
                        @endforelse
                    </ol>
                    <script>
                        (() => {
                            const conversa = document.getElementById('st-conversa');
                            const descer = () => { conversa.scrollTop = conversa.scrollHeight; };
                            descer();
                            conversa.querySelectorAll('img').forEach((img) => img.addEventListener('load', descer, { once: true }));
                        })();
                    </script>

                    <hr>

                    @if ($chamado['encerrado'])
                        <p class="text-body-secondary small mb-0">Este chamado foi encerrado e não recebe novas mensagens. Se precisar, abra um novo chamado.</p>
                    @else
                        <form method="POST" action="{{ $rota('chamados.responder', $chamado['id']) }}" enctype="multipart/form-data">
                            @csrf
                            @include('suporte-tecnico::_campos-mensagem', ['idDescricao' => 'st-resposta', 'rotuloDescricao' => 'Sua resposta', 'linhas' => 4])
                            <button type="submit" class="btn btn-info">Enviar mensagem</button>
                        </form>
                    @endif
                </div>
            </div>
        </div>

        <div class="col-lg-4 order-1 order-lg-2">
            <div class="card shadow-sm">
                <div class="card-body">
                    <p class="small text-body-secondary mb-1">Chamado nº {{ $chamado['protocolo'] ?? $chamado['id'] }}</p>
                    <h2 class="h5 fw-bold mb-3">{{ $chamado['titulo'] ?? ($chamado['assunto'] ?? 'Chamado') }}</h2>
                    <dl class="st-dados mb-0">
                        <dt>Situação</dt>
                        <dd><div class="d-flex flex-wrap gap-1">@include('suporte-tecnico::_status')@include('suporte-tecnico::_resposta-nova')</div></dd>
                        @if (! empty($chamado['nome_categoria']))
                            <dt>Categoria</dt><dd>{{ $chamado['nome_categoria'] }}</dd>
                        @endif
                        @if (! empty($chamado['atendido_por']))
                            <dt>Atendido por</dt><dd>@include('suporte-tecnico::_atendente', ['tamanho' => 28])</dd>
                        @endif
                        @if (! empty($chamado['email_contato']))
                            <dt>E-mail para contato</dt><dd class="text-break">{{ $chamado['email_contato'] }}</dd>
                        @endif
                        @if (! empty($chamado['prazo_resposta']))
                            <dt>Prazo de resposta</dt><dd>{{ Telas::data($chamado['prazo_resposta'], false) }}</dd>
                        @endif
                        @if (! empty($chamado['data_modificacao']))
                            <dt>Atualizado em</dt><dd class="mb-0">{{ Telas::data($chamado['data_modificacao']) }}</dd>
                        @endif
                    </dl>
                </div>
            </div>
        </div>
    </div>
@endsection
