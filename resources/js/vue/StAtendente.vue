<script setup>
import { computed } from 'vue';

const props = defineProps({ chamado: { type: Object, required: true }, tamanho: { type: Number, default: 24 } });
const inicial = computed(() => (props.chamado.atendido_por || '?').trim().charAt(0).toUpperCase());
</script>

<template>
    <span class="st-atendente" :style="{ '--st-tam': `${tamanho}px` }">
        <img v-if="chamado.atendido_por_imagem_url" :src="chamado.atendido_por_imagem_url" alt="" class="st-atendente-foto" loading="lazy" />
        <span v-else class="st-atendente-foto st-atendente-inicial" aria-hidden="true">{{ inicial }}</span>
        <span class="st-atendente-nome">{{ chamado.atendido_por || 'Aguardando atendimento' }}</span>
    </span>
</template>
