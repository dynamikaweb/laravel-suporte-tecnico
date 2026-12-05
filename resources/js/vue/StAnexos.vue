<script setup>
import { ref } from 'vue';

const props = defineProps({ id: { type: String, required: true }, modelValue: { type: Array, default: () => [] }, limites: { type: Object, default: () => ({}) }, erro: String });
const emit = defineEmits(['update:modelValue']);
const campo = ref(null);

const escolher = (e) => {
    emit('update:modelValue', [...props.modelValue, ...Array.from(e.target.files ?? [])].slice(0, props.limites.maximo ?? 5));
    e.target.value = '';
};
const remover = (i) => emit('update:modelValue', props.modelValue.filter((_, j) => j !== i));
const tamanho = (b) => (b > 1048576 ? `${(b / 1048576).toFixed(1)} MB` : `${Math.max(1, Math.round(b / 1024))} KB`);
defineExpose({ limpar: () => emit('update:modelValue', []) });
</script>

<template>
    <div class="st-campo">
        <span :id="`${id}-rotulo`" class="st-rotulo">Anexos <span class="st-suave">(opcional)</span></span>
        <div class="st-anexos">
            <label :for="id" class="st-botao st-botao-secundario st-botao-pequeno">Escolher arquivos</label>
            <input :id="id" ref="campo" type="file" multiple class="st-oculto-visual" :aria-labelledby="`${id}-rotulo`" :accept="(limites.extensoes ?? []).map((e) => `.${e}`).join(',')" @change="escolher" />
            <span class="st-suave st-pequeno">Até {{ limites.maximo ?? 5 }} arquivos de {{ Math.round((limites.tamanho_kb ?? 10240) / 1024) }} MB.</span>
        </div>
        <ul v-if="modelValue.length" class="st-lista-anexos">
            <li v-for="(a, i) in modelValue" :key="i">
                <span>{{ a.name }} <span class="st-suave">({{ tamanho(a.size) }})</span></span>
                <button type="button" class="st-link" :aria-label="`Remover ${a.name}`" @click="remover(i)">Remover</button>
            </li>
        </ul>
        <small v-if="erro" class="st-erro" role="alert">{{ erro }}</small>
    </div>
</template>
