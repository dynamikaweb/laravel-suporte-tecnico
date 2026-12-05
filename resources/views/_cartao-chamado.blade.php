@use('DynamikaSolucoesWeb\SuporteTecnico\Http\Controllers\Telas\SuporteController', 'Telas')
<a href="{{ $rota('chamados.show', $chamado['id']) }}" class="card h-100 shadow-sm st-cartao-link" style="border-left: 4px solid {{ Telas::cor($chamado['cor_status'] ?? null) }}">
    <div class="card-body">
        <div class="d-flex flex-wrap gap-1 mb-2">@include('suporte-tecnico::_status')@include('suporte-tecnico::_resposta-nova')</div>
        <h3 class="h6 fw-bold mb-1">{{ $chamado['titulo'] ?? 'Chamado' }}</h3>
        <p class="small text-body-secondary mb-2">
            Nº {{ $chamado['protocolo'] ?? $chamado['id'] }}
            @if (! empty($chamado['nome_categoria'])) · {{ $chamado['nome_categoria'] }} @endif
        </p>
        <ul class="list-unstyled small text-body-secondary mb-0">
            @if (! empty($chamado['data_modificacao']))
                <li>Atualizado em {{ Telas::data($chamado['data_modificacao']) }}</li>
            @endif
            @if (! empty($chamado['prazo_resposta']))
                <li>Prazo de resposta: {{ Telas::data($chamado['prazo_resposta'], false) }}</li>
            @endif
        </ul>
    </div>
    <div class="card-footer bg-transparent small text-body-secondary">
        @include('suporte-tecnico::_atendente', ['tamanho' => 28])
    </div>
</a>
