@php
    $abaAtual = str((string) request()->route()?->getName())->afterLast('suporte.')->before('.')->value();
    $abas = [
        'index' => ['Início', 0],
        'chamados' => ['Chamados', $contadores['respostas'] ?? 0],
        'avisos' => ['Avisos', $contadores['avisos'] ?? 0],
        'manuais' => ['Manuais', 0],
        'video-aulas' => ['Vídeos Aulas', 0],
    ];
@endphp
<ul class="nav nav-tabs flex-nowrap overflow-x-auto overflow-y-hidden mb-3 st-abas">
    @foreach ($abas as $chave => [$rotulo, $novidades])
        <li class="nav-item">
            <a href="{{ $rota($chave === 'index' ? 'index' : $chave . '.index') }}" @class(['nav-link text-nowrap', 'active' => $abaAtual === $chave]) @if ($abaAtual === $chave) aria-current="page" @endif>
                {{ $rotulo }}
                @if ($novidades > 0)
                    <span class="badge rounded-pill text-bg-danger ms-1" title="{{ $chave === 'chamados' ? 'Chamados com resposta nova' : 'Avisos' }}">{{ $novidades }}</span>
                @endif
            </a>
        </li>
    @endforeach
</ul>
