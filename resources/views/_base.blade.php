@use('DynamikaSolucoesWeb\SuporteTecnico\Http\Controllers\Telas\SuporteController', 'Telas')
@extends(config('suporte-tecnico.telas.layout') ?: 'suporte-tecnico::pagina')

@section(config('suporte-tecnico.telas.secoes.titulo') ?: 'title', $titulo)

@if ($secaoMigalhas = config('suporte-tecnico.telas.secoes.migalhas'))
    @section($secaoMigalhas)
        @if ($titulo === 'Suporte Técnico' || ! isset($rota))
            <li class="breadcrumb-item active" aria-current="page">Suporte Técnico</li>
        @else
            <li class="breadcrumb-item"><a href="{{ $rota('index') }}">Suporte Técnico</a></li>
            @yield('st-migalhas')
            <li class="breadcrumb-item active" aria-current="page">{{ $titulo }}</li>
        @endif
    @endsection
@endif

@section(config('suporte-tecnico.telas.secoes.conteudo') ?: 'content')
    <div class="st-telas">
        @include('suporte-tecnico::_estilos')

        @isset($rota)
            <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
                <h1 class="h3 fw-bold mb-0">Suporte Técnico</h1>
                <a href="{{ $rota('chamados.create') }}" class="btn btn-info">Abrir chamado</a>
            </div>
            @include('suporte-tecnico::_abas')
        @endisset

        @if (session(Telas::SUCESSO))
            <div class="alert alert-success" role="status">{{ session(Telas::SUCESSO) }}</div>
        @endif
        @error('geral')
            <div class="alert alert-danger" role="alert">{{ $message }}</div>
        @enderror

        @yield('st-conteudo')
    </div>
@endsection
