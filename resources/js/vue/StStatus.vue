<script setup>
defineProps({ chamado: { type: Object, required: true } });
</script>

<template>
    <span class="st-status" :style="{ '--st-status': chamado.cor_status || '#6b7280' }"><span class="st-status-ponto" aria-hidden="true"></span>{{ chamado.status || '—' }}</span>
</template>
