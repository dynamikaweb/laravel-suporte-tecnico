<script setup>
import { onMounted } from 'vue';
import { usarCarga, usarSuporte } from './carga.js';
import StEstado from './StEstado.vue';

const { api } = usarSuporte();
const { dados, carregando, erro, carregar } = usarCarga(() => api.avisos());
onMounted(carregar);
</script>

<template>
    <section class="st-cartao" aria-labelledby="st-t-lista-avisos">
        <h2 id="st-t-lista-avisos" class="st-titulo-secao">Avisos da Dynamika</h2>
        <StEstado :carregando="carregando" :erro="erro" :vazio="dados && !dados.data.length" texto-vazio="Nenhum aviso no momento." @tentar="carregar" />
        <div v-if="dados && !carregando" class="st-pilha">
            <article v-for="(a, i) in dados.data" :key="i" class="st-alerta st-alerta-atencao">
                <strong>{{ a.nome }}</strong>
                <div class="st-texto" v-html="a.descricao"></div>
            </article>
        </div>
    </section>
</template>
