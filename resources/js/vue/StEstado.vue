<script setup>
defineProps({ carregando: Boolean, erro: Object, vazio: Boolean, textoVazio: { type: String, default: 'Nada por aqui ainda.' } });
defineEmits(['tentar']);
</script>

<template>
    <p v-if="carregando" class="st-estado" role="status"><span class="st-girando" aria-hidden="true"></span>Carregando…</p>
    <div v-else-if="erro" class="st-alerta st-alerta-erro" role="alert">
        <p>{{ erro.message }}</p>
        <button type="button" class="st-botao st-botao-secundario st-botao-pequeno" @click="$emit('tentar')">Tentar de novo</button>
    </div>
    <p v-else-if="vazio" class="st-estado">{{ textoVazio }}</p>
</template>
