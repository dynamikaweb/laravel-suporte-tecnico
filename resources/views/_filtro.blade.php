<form method="GET" action="{{ $acao }}" class="card card-body shadow-sm mb-4" role="search">
    <div class="row g-2 align-items-end">
        <div class="col-12 col-md-6">
            <label for="st-q" class="form-label small text-body-secondary mb-1">Buscar</label>
            <input type="search" name="q" id="st-q" class="form-control" value="{{ request('q') }}" placeholder="{{ $placeholder }}">
        </div>
        <div class="col-12 col-sm-8 col-md-4">
            <label for="st-categoria" class="form-label small text-body-secondary mb-1">Categoria</label>
            <select name="categoria" id="st-categoria" class="form-select">
                <option value="">Todas</option>
                @foreach ($categorias as $id => $nome)
                    <option value="{{ $id }}" @selected((string) request('categoria') === (string) $id)>{{ $nome }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-12 col-sm-4 col-md-2 d-flex gap-2">
            <button type="submit" class="btn btn-info flex-fill">Filtrar</button>
            @if (request()->hasAny(['q', 'categoria']))
                <a href="{{ $acao }}" class="btn btn-outline-secondary" title="Limpar filtros" aria-label="Limpar filtros">✕</a>
            @endif
        </div>
    </div>
</form>
