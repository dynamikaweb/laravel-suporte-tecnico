@foreach ($avisos as $aviso)
    <div class="alert alert-warning" role="note">
        <h2 class="h6 fw-bold mb-1">{{ $aviso['nome'] ?? 'Aviso' }}</h2>
        @if (! empty($aviso['descricao']))
            {{-- Limpo por Html::limpar no controller. --}}
            <div class="st-descricao small">{!! $aviso['descricao'] !!}</div>
        @endif
    </div>
@endforeach
