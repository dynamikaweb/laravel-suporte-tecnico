<section class="row g-3 mb-4" aria-label="Produtos da Dynamika">
    @foreach ($produtos as $produto)
        <div class="col-sm-6 col-lg-4">
            <button type="button" class="st-capa st-produto rounded shadow-sm" data-bs-toggle="modal" data-bs-target="#st-modal-video" data-st-video="{{ $produto['video_url'] }}" data-st-titulo="{{ $produto['nome'] ?? '' }}" data-st-resumo="{{ $produto['resumo'] ?? '' }}" data-st-link="{{ $produto['link'] ?? '' }}" title="{{ $produto['nome'] ?? '' }}" aria-label="Assistir ao vídeo: {{ $produto['nome'] ?? 'produto' }}">
                @if (! empty($produto['imagem_url']))
                    <img src="{{ $produto['imagem_url'] }}" alt="" loading="lazy">
                @else
                    <video src="{{ $produto['video_url'] }}#t=2" preload="metadata" muted playsinline tabindex="-1"></video>
                @endif
                <span aria-hidden="true">▶</span>
            </button>
        </div>
    @endforeach
</section>

@include('suporte-tecnico::_modal-video')
