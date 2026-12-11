@extends('suporte-tecnico::_base')

@section('st-migalhas')
    <li class="breadcrumb-item"><a href="{{ $rota('chamados.index') }}">Chamados</a></li>
@endsection

@section('st-conteudo')
    <div class="card shadow-sm">
        <div class="card-body">
            <h2 class="h5 fw-bold">Abrir chamado</h2>
            <div class="alert alert-info small">
                Este é o canal oficial de atendimento da Dynamika: pedidos por e-mail ou WhatsApp não são recebidos.
                @if (config('suporte-tecnico.prazo_resposta'))
                    Prazo de resposta: até <strong>{{ config('suporte-tecnico.prazo_resposta') }}</strong>.
                @endif
            </div>

            <form method="POST" action="{{ $rota('chamados.store') }}" enctype="multipart/form-data">
                @csrf
                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label for="st-titulo" class="form-label">Assunto</label>
                        <input type="text" name="titulo" id="st-titulo" maxlength="255" value="{{ old('titulo') }}" @class(['form-control', 'is-invalid' => $errors->has('titulo')]) required>
                        @error('titulo') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>
                    <div class="col-md-6 mb-3">
                        <label for="st-email" class="form-label">E-mail para contato</label>
                        <input type="email" name="email_contato" id="st-email" maxlength="255" value="{{ old('email_contato', $email) }}" @class(['form-control', 'is-invalid' => $errors->has('email_contato')]) required>
                        @error('email_contato') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>
                    <div class="col-md-6 mb-3">
                        <label for="st-cat" class="form-label">Categoria</label>
                        <select name="id_chamado_categoria" id="st-cat" @class(['form-select', 'is-invalid' => $errors->has('id_chamado_categoria')]) required>
                            <option value="">Selecione</option>
                            @foreach ($categorias as $id => $nome)
                                <option value="{{ $id }}" @selected((string) old('id_chamado_categoria', $categoriaPadrao) === (string) $id)>{{ $nome }}</option>
                            @endforeach
                        </select>
                        @error('id_chamado_categoria') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>
                    <div class="col-md-6 mb-3">
                        <label for="st-prio" class="form-label">Prioridade</label>
                        <select name="prioridade" id="st-prio" @class(['form-select', 'is-invalid' => $errors->has('prioridade')]) required>
                            <option value="">Selecione</option>
                            @foreach ($prioridades as $id => $nome)
                                <option value="{{ $id }}" @selected((string) old('prioridade') === (string) $id)>{{ $nome }}</option>
                            @endforeach
                        </select>
                        @error('prioridade') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>
                </div>

                @include('suporte-tecnico::_campos-mensagem', ['idDescricao' => 'st-descricao', 'rotuloDescricao' => 'Descrição'])

                <div class="d-flex flex-wrap gap-2">
                    <button type="submit" class="btn btn-info">Abrir chamado</button>
                    <a href="{{ $rota('chamados.index') }}" class="btn btn-outline-secondary">Cancelar</a>
                </div>
            </form>
        </div>
    </div>
@endsection
