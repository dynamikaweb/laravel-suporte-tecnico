<section class="row g-3 mb-4" aria-label="Produtos da Dynamika">
    @foreach ($produtos as $produto)
        <div class="col-sm-6 col-lg-4">
            @include('suporte-tecnico::_produto')
        </div>
    @endforeach
</section>

@include('suporte-tecnico::_modal-video')
