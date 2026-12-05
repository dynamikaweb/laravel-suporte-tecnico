<script setup>
import { computed } from 'vue';

const props = defineProps({ paginacao: { type: Object, default: () => ({}) } });
defineEmits(['pagina']);
const atual = computed(() => Number(props.paginacao.currentPage || 1));
const total = computed(() => Number(props.paginacao.pageCount || Math.ceil((props.paginacao.totalCount || 0) / (props.paginacao.perPage || 20)) || 1));
</script>

<template>
    <nav v-if="total > 1" class="st-paginacao" aria-label="Paginação">
        <button type="button" class="st-botao st-botao-secundario st-botao-pequeno" :disabled="atual <= 1" @click="$emit('pagina', atual - 1)">Anterior</button>
        <span>Página {{ atual }} de {{ total }}</span>
        <button type="button" class="st-botao st-botao-secundario st-botao-pequeno" :disabled="atual >= total" @click="$emit('pagina', atual + 1)">Próxima</button>
    </nav>
</template>
