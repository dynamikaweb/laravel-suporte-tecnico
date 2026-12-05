@extends('suporte-tecnico::_base')

@section('st-conteudo')
    @if (empty($avisos))
        <div class="card card-body text-center text-body-secondary py-5">Não há avisos da Dynamika no momento.</div>
    @else
        @include('suporte-tecnico::_avisos')
    @endif
@endsection
