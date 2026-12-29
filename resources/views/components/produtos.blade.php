@props(['popup' => false, 'intervalo' => 15, 'usuario' => auth()->id(), 'produtos' => app(\DynamikaSolucoesWeb\SuporteTecnico\SuporteTecnico::class)->produtosDoPainel()])

@if ($produtos)
    <div {{ $attributes->class('st-telas') }}>
        @include('suporte-tecnico::_estilos')
        @include('suporte-tecnico::_produtos')

        @if ($popup)
            <button type="button" id="st-abrir-produtos" data-bs-toggle="modal" data-bs-target="#st-modal-produtos" hidden></button>
            <div class="modal fade" id="st-modal-produtos" tabindex="-1" aria-label="Produtos da Dynamika" aria-hidden="true" data-st-chave="st-produtos-{{ $usuario }}" data-st-intervalo="{{ $intervalo }}">
                <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
                    <div class="modal-content">
                        <div class="modal-header border-0 pb-0">
                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fechar"></button>
                        </div>
                        <div class="modal-body">
                            <div class="row g-3">
                                @foreach ($produtos as $produto)
                                    <div class="col-sm-6">
                                        @include('suporte-tecnico::_produto')
                                    </div>
                                @endforeach
                            </div>
                        </div>
                        <div class="modal-footer justify-content-between">
                            <div class="form-check mb-0">
                                <input type="checkbox" class="form-check-input" id="st-nunca-produtos">
                                <label class="form-check-label" for="st-nunca-produtos">Não quero mais visualizar</label>
                            </div>
                            <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Fechar</button>
                        </div>
                    </div>
                </div>
            </div>
            <script>
                (() => {
                    const popup = document.getElementById('st-modal-produtos');
                    const { stChave: chave, stIntervalo: intervalo } = popup.dataset;
                    const ler = () => { try { return JSON.parse(localStorage.getItem(chave)) || {}; } catch { return {}; } };
                    const gravar = (dados) => { try { localStorage.setItem(chave, JSON.stringify(dados)); return true; } catch { return false; } };
                    document.getElementById('st-nunca-produtos').addEventListener('change', (e) => { gravar({ ...ler(), nunca: e.target.checked }); });
                    popup.addEventListener('shown.bs.modal', () => { gravar({ ...ler(), proxima: Date.now() + intervalo * 86400000 }); });
                    setTimeout(() => {
                        const dados = ler();
                        if (dados.nunca || dados.proxima > Date.now() || document.querySelector('.modal.show, dialog[open], .swal2-container') || !gravar(dados)) return;
                        document.getElementById('st-abrir-produtos').click();
                    }, 1000);
                })();
            </script>
        @endif
    </div>
@endif
