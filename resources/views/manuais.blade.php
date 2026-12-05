@extends('suporte-tecnico::_base')

@section('st-conteudo')
    @include('suporte-tecnico::_filtro', ['acao' => $rota('manuais.index'), 'placeholder' => 'Nome do manual...'])

    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
        <h2 class="h5 fw-bold mb-0">Documentação e manuais</h2>
        <span class="badge rounded-pill bg-body-tertiary text-body-secondary border fw-normal px-3 py-2">
            {{ $itens->total() }} {{ $itens->total() === 1 ? 'manual' : 'manuais' }}
        </span>
    </div>

    <div class="row g-3">
        @forelse ($itens as $manual)
            <div class="col-sm-6 col-lg-4 col-xl-3">
                <article class="card h-100 shadow-sm st-manual">
                    <div class="card-body d-flex flex-column">
                        <div class="d-flex align-items-start justify-content-between gap-2 mb-3">
                            <div class="st-manual-icone" aria-hidden="true">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M14 3H7a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V8z"/><path d="M14 3v5h5"/><path d="M9 13h6M9 17h4"/></svg>
                                <span>PDF</span>
                            </div>
                            @if ($categoria = $manual['nome_categoria'] ?? ($categorias[$manual['id_treinamento_categoria'] ?? ''] ?? null))
                                <span class="badge rounded-pill bg-info-subtle text-info-emphasis text-wrap text-end">{{ $categoria }}</span>
                            @endif
                        </div>
                        <h3 class="h6 fw-bold mb-1 st-manual-titulo">{{ $manual['nome'] ?? 'Manual' }}</h3>
                        @if (! empty($manual['descricao']))
                            <div class="st-descricao st-limitar small text-body-secondary">{!! $manual['descricao'] !!}</div>
                        @else
                            <p class="small text-body-secondary fst-italic mb-0">Sem descrição.</p>
                        @endif
                    </div>
                    <div class="card-footer bg-transparent">
                        @if (! empty($manual['documento_url']))
                            <div class="st-manual-acoes">
                                <button type="button" class="st-btn-ver" data-bs-toggle="modal" data-bs-target="#st-modal-manual" data-st-pdf="{{ $manual['documento_url'] }}" data-st-titulo="{{ $manual['nome'] ?? 'Manual' }}">
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/></svg>
                                    Visualizar
                                </button>
                                <a href="{{ $manual['documento_url'] }}" target="_blank" rel="noopener" download class="st-btn-icone" title="Baixar PDF" aria-label="Baixar {{ $manual['nome'] ?? 'manual' }}"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 3v12M7 10l5 5 5-5M5 21h14"/></svg></a>
                            </div>
                        @else
                            <span class="small text-body-secondary d-block text-center py-1">Documento indisponível.</span>
                        @endif
                    </div>
                </article>
            </div>
        @empty
            <div class="col-12">
                <div class="card card-body text-center text-body-secondary py-5">Nenhum manual encontrado.</div>
            </div>
        @endforelse
    </div>

    @if ($itens->hasPages())
        <div class="d-flex justify-content-center mt-3">{{ $itens->onEachSide(1)->links('pagination::bootstrap-5') }}</div>
    @endif

    {{-- Um modal só: o PDF é carregado ao abrir, não um por manual junto com a página. --}}
    <div class="modal fade" id="st-modal-manual" tabindex="-1" aria-labelledby="st-modal-manual-titulo" aria-hidden="true">
        <div class="modal-dialog modal-xl modal-dialog-centered modal-fullscreen-md-down">
            <div class="modal-content">
                <div class="modal-header">
                    <h2 class="modal-title h5" id="st-modal-manual-titulo">Manual</h2>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fechar"></button>
                </div>
                <div class="modal-body p-0"><iframe class="st-pdf d-block" title="Manual"></iframe></div>
                <div class="modal-footer">
                    <a href="#" target="_blank" rel="noopener" download class="btn btn-info" data-st-baixar>Baixar PDF</a>
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Fechar</button>
                </div>
            </div>
        </div>
    </div>
    <script>
        (() => {
            const modal = document.getElementById('st-modal-manual');
            const iframe = modal.querySelector('iframe');
            modal.addEventListener('show.bs.modal', (e) => {
                const botao = e.relatedTarget;
                modal.querySelector('.modal-title').textContent = botao.dataset.stTitulo;
                iframe.title = botao.dataset.stTitulo;
                iframe.src = botao.dataset.stPdf;
                modal.querySelector('[data-st-baixar]').href = botao.dataset.stPdf;
            });
            modal.addEventListener('hidden.bs.modal', () => { iframe.removeAttribute('src'); });
        })();
    </script>
@endsection
