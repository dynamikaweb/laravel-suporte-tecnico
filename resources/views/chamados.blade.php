@use('DynamikaSolucoesWeb\SuporteTecnico\Http\Controllers\Telas\SuporteController', 'Telas')
@extends('suporte-tecnico::_base')

@section('st-conteudo')
    @include('suporte-tecnico::_filtro', ['acao' => $rota('chamados.index'), 'placeholder' => 'Nº do chamado, assunto...'])

    <div class="card shadow-sm">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead>
                    <tr>
                        <th scope="col">Nº</th>
                        <th scope="col">Assunto</th>
                        <th scope="col" class="d-none d-md-table-cell">Atendido por</th>
                        <th scope="col">Situação</th>
                        <th scope="col" class="d-none d-lg-table-cell">Atualizado em</th>
                        <th scope="col" class="text-end">Ações</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($chamados as $chamado)
                        @php($novo = ! empty($chamado['tem_nova_mensagem_dynamika']) && ! \DynamikaSolucoesWeb\SuporteTecnico\SuporteTecnico::encerrado($chamado))
                        <tr @class(['st-linha-nova' => $novo])>
                            <td class="text-nowrap"><a href="{{ $rota('chamados.show', $chamado['id']) }}">{{ $chamado['protocolo'] ?? $chamado['id'] }}</a></td>
                            <td>
                                <div class="d-flex flex-wrap align-items-center gap-2">
                                    <a href="{{ $rota('chamados.show', $chamado['id']) }}" class="fw-semibold text-body text-decoration-none">{{ $chamado['titulo'] ?? 'Chamado' }}</a>
                                    @include('suporte-tecnico::_resposta-nova')
                                </div>
                                @if (! empty($chamado['nome_categoria']))
                                    <div class="small text-body-secondary">{{ $chamado['nome_categoria'] }}</div>
                                @endif
                            </td>
                            <td class="d-none d-md-table-cell">@include('suporte-tecnico::_atendente', ['tamanho' => 32])</td>
                            <td><div class="d-flex flex-wrap gap-1">@include('suporte-tecnico::_status')</div></td>
                            <td class="d-none d-lg-table-cell small text-body-secondary text-nowrap">{{ Telas::data($chamado['data_modificacao'] ?? null) }}</td>
                            <td class="text-end">
                                <a href="{{ $rota('chamados.show', $chamado['id']) }}" class="st-btn-icone" title="Ver chamado" aria-label="Ver chamado {{ $chamado['protocolo'] ?? $chamado['id'] }}"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/></svg></a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="text-center text-body-secondary py-5">Nenhum chamado encontrado.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($chamados->hasPages())
            <div class="card-footer d-flex justify-content-center">{{ $chamados->onEachSide(1)->links('pagination::bootstrap-5') }}</div>
        @endif
    </div>
@endsection
