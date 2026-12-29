@extends('suporte-tecnico::_base')

@section('st-conteudo')
    @include('suporte-tecnico::_avisos')

    @if (! empty($banners))
        <div class="row g-3 mb-4">
            @foreach ($banners as $banner)
                <div class="col-md-6">
                    @if (! empty($banner['link']))
                        <a href="{{ $banner['link'] }}" target="_blank" rel="noopener noreferrer" class="d-block">
                    @endif
                    <img src="{{ $banner['imagem_url'] ?? '' }}" alt="{{ $banner['legenda'] ?? '' }}" class="img-fluid w-100 rounded shadow-sm" loading="lazy">
                    @if (! empty($banner['link']))
                        </a>
                    @endif
                </div>
            @endforeach
        </div>
    @endif

    @if (! empty($produtos))
        @include('suporte-tecnico::_produtos')
    @endif

    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
        <h2 class="h5 fw-bold mb-0">Chamados em andamento</h2>
        <a href="{{ $rota('chamados.index') }}" class="small">Ver todos os chamados</a>
    </div>

    <div class="row g-3">
        @forelse ($chamados as $chamado)
            <div class="col-md-6 col-xl-4">
                @include('suporte-tecnico::_cartao-chamado')
            </div>
        @empty
            <div class="col-12">
                <div class="card card-body text-center text-body-secondary py-5">
                    <p class="mb-3">Nenhum chamado em andamento.</p>
                    <div><a href="{{ $rota('chamados.create') }}" class="btn btn-outline-info">Abrir chamado</a></div>
                </div>
            </div>
        @endforelse
    </div>
@endsection
