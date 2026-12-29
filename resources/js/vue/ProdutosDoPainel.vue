<script setup>
import { onMounted, ref } from 'vue';
import { criarSuporte, produtosDoSuporte } from '../suporte.js';
import StProdutos from './StProdutos.vue';
import './suporte-tecnico.css';

const props = defineProps({
    url: { type: String, default: null },
    api: { type: Object, default: null },
    usuario: { type: [String, Number], default: '' },
    popup: { type: Boolean, default: false },
    intervalo: { type: Number, default: 15 },
});

const produtos = ref([]);
onMounted(async () => { produtos.value = await produtosDoSuporte({ api: props.api ?? criarSuporte({ url: props.url }), usuario: props.usuario }); });
</script>

<template>
    <div v-if="produtos.length" class="st">
        <StProdutos :produtos="produtos" :popup="popup" :intervalo="intervalo" :chave="`st-produtos-${usuario}`" />
    </div>
</template>
