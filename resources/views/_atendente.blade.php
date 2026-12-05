@php($atendente = $chamado['atendido_por'] ?? null)
<span class="st-atendente" style="--st-tam: {{ (int) ($tamanho ?? 28) }}px">
    @if (! empty($chamado['atendido_por_imagem_url']))
        <img src="{{ $chamado['atendido_por_imagem_url'] }}" alt="" class="st-atendente-foto" loading="lazy">
    @else
        <span class="st-atendente-foto st-atendente-inicial" aria-hidden="true">{{ $atendente ? mb_strtoupper(mb_substr($atendente, 0, 1)) : '?' }}</span>
    @endif
    <span class="text-truncate">{{ $atendente ?? 'Aguardando atendimento' }}</span>
</span>
