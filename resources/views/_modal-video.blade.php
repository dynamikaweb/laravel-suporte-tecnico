<div class="modal fade" id="st-modal-video" tabindex="-1" aria-labelledby="st-modal-video-titulo" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h2 class="modal-title h5" id="st-modal-video-titulo">Vídeo-aula</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fechar"></button>
            </div>
            <div class="modal-body">
                <div class="ratio ratio-16x9 bg-black rounded overflow-hidden"><video controls playsinline preload="none"></video></div>
                <p class="mt-3 mb-0" data-st-modal-resumo hidden></p>
                <p class="mt-2 mb-0" data-st-modal-link hidden><a target="_blank" rel="noopener noreferrer">Saiba mais</a></p>
            </div>
        </div>
    </div>
</div>
<script>
    (() => {
        const modal = document.getElementById('st-modal-video');
        const video = modal.querySelector('video');
        const resumo = modal.querySelector('[data-st-modal-resumo]');
        const link = modal.querySelector('[data-st-modal-link]');
        modal.addEventListener('show.bs.modal', (e) => {
            modal.querySelector('.modal-title').textContent = e.relatedTarget.dataset.stTitulo;
            video.src = e.relatedTarget.dataset.stVideo;
            resumo.textContent = e.relatedTarget.dataset.stResumo ?? '';
            resumo.hidden = !resumo.textContent;
            link.querySelector('a').href = e.relatedTarget.dataset.stLink || '#';
            link.hidden = !e.relatedTarget.dataset.stLink;
        });
        modal.addEventListener('shown.bs.modal', () => { video.play().catch(() => {}); });
        modal.addEventListener('hidden.bs.modal', () => { video.pause(); video.removeAttribute('src'); video.load(); });
    })();
</script>
