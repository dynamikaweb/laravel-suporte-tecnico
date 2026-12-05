{{-- Descrição (editor do sistema ou textarea) e anexos, usados ao abrir e ao responder. --}}
@php
    $editor = config('suporte-tecnico.telas.editor');
    $anexos = config('suporte-tecnico.anexos');
    $erroAnexos = $errors->first('arquivos') ?: collect($errors->getMessages())->first(fn ($m, $k) => str_starts_with($k, 'arquivos.'))[0] ?? null;
@endphp
<div class="mb-3">
    <label for="{{ $idDescricao }}" class="form-label">{{ $rotuloDescricao }}</label>
    @if ($editor)
        <input type="hidden" name="formato" value="html">
        {{-- A view do editor mostra o próprio erro de "descricao". --}}
        @include($editor, ['nome' => 'descricao', 'id' => $idDescricao, 'valor' => old('descricao', '')])
    @else
        <textarea name="descricao" id="{{ $idDescricao }}" rows="{{ $linhas ?? 6 }}" @class(['form-control', 'is-invalid' => $errors->has('descricao')])>{{ old('descricao') }}</textarea>
        @error('descricao')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    @endif
</div>
<div class="mb-3">
    <label for="{{ $idDescricao }}-anexos" class="form-label">Anexos <span class="text-body-secondary small">(opcional)</span></label>
    <input type="file" name="arquivos[]" id="{{ $idDescricao }}-anexos" multiple accept=".{{ implode(',.', $anexos['extensoes']) }}" @class(['form-control', 'is-invalid' => $erroAnexos])>
    <div class="form-text">Até {{ $anexos['maximo'] }} arquivos de {{ round($anexos['tamanho_kb'] / 1024) }} MB.</div>
    @if ($erroAnexos)
        <div class="invalid-feedback d-block">{{ $erroAnexos }}</div>
    @endif
</div>
