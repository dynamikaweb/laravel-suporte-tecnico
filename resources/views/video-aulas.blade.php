@extends('suporte-tecnico::_base')

@section('st-conteudo')
    @include('suporte-tecnico::_filtro', ['acao' => $rota('video-aulas.index'), 'placeholder' => 'Módulo ou assunto...'])

    <div class="row g-3">
        @forelse ($itens as $video)
            <div class="col-sm-6 col-lg-4 col-xl-3">
                <div class="card h-100 shadow-sm overflow-hidden">
                    <button type="button" class="st-capa" data-bs-toggle="modal" data-bs-target="#st-modal-video" data-st-video="{{ $video['video_url'] ?? '' }}" data-st-titulo="{{ $video['modulo'] ?? 'Vídeo-aula' }}" aria-label="Assistir: {{ $video['modulo'] ?? 'vídeo-aula' }}">
                        @if (! empty($video['imagem_capa_url']))
                            <img src="{{ $video['imagem_capa_url'] }}" alt="" loading="lazy">
                        @endif
                        <span aria-hidden="true">▶</span>
                    </button>
                    <div class="card-body">
                        @if ($categoria = $video['nome_categoria'] ?? ($categorias[$video['id_video_aula_categoria'] ?? ''] ?? null))
                            <div class="small text-body-secondary mb-1">{{ $categoria }}</div>
                        @endif
                        <h2 class="h6 fw-bold mb-0">{{ $video['modulo'] ?? 'Vídeo-aula' }}</h2>
                    </div>
                </div>
            </div>
        @empty
            <div class="col-12">
                <div class="card card-body text-center text-body-secondary py-5">Nenhuma vídeo-aula encontrada.</div>
            </div>
        @endforelse
    </div>

    @if ($itens->hasPages())
        <div class="d-flex justify-content-center mt-3">{{ $itens->onEachSide(1)->links('pagination::bootstrap-5') }}</div>
    @endif

    <div class="modal fade" id="st-modal-video" tabindex="-1" aria-labelledby="st-modal-video-titulo" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h2 class="modal-title h5" id="st-modal-video-titulo">Vídeo-aula</h2>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fechar"></button>
                </div>
                <div class="modal-body">
                    <div class="ratio ratio-16x9 bg-black rounded overflow-hidden"><video controls playsinline preload="none"></video></div>
                </div>
            </div>
        </div>
    </div>
    <script>
        (() => {
            const modal = document.getElementById('st-modal-video');
            const video = modal.querySelector('video');
            modal.addEventListener('show.bs.modal', (e) => {
                modal.querySelector('.modal-title').textContent = e.relatedTarget.dataset.stTitulo;
                video.src = e.relatedTarget.dataset.stVideo;
            });
            modal.addEventListener('shown.bs.modal', () => { video.play().catch(() => {}); });
            modal.addEventListener('hidden.bs.modal', () => { video.pause(); video.removeAttribute('src'); video.load(); });
        })();
    </script>
@endsection
