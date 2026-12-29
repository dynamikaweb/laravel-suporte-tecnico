<script setup>
import { onMounted } from 'vue';
import { usarCarga, usarSuporte } from './carga.js';
import StEstado from './StEstado.vue';
import StListaChamados from './StListaChamados.vue';
import StProdutos from './StProdutos.vue';

const { api } = usarSuporte();
const { dados, carregando, erro, carregar } = usarCarga(() => api.inicio());
onMounted(carregar);
</script>

<template>
    <StEstado :carregando="carregando && !dados" :erro="erro" @tentar="carregar" />
    <div v-if="dados" class="st-pilha">
        <section v-if="dados.avisos.length" aria-labelledby="st-t-avisos" class="st-cartao">
            <h2 id="st-t-avisos" class="st-titulo-secao">Avisos importantes</h2>
            <article v-for="(a, i) in dados.avisos" :key="i" class="st-alerta st-alerta-atencao">
                <strong>{{ a.nome }}</strong>
                <div class="st-texto" v-html="a.descricao"></div>
            </article>
        </section>

        <StProdutos v-if="dados.produtos?.length" :produtos="dados.produtos" />

        <section aria-labelledby="st-t-abertos" class="st-cartao">
            <div class="st-cabecalho-secao">
                <h2 id="st-t-abertos" class="st-titulo-secao">Chamados em andamento</h2>
                <a href="#/chamados" class="st-link">Ver todos</a>
            </div>
            <StListaChamados v-if="dados.chamados.length" :chamados="dados.chamados" />
            <div v-else class="st-vazio">
                <p>Nenhum chamado em andamento.</p>
                <a href="#/novo" class="st-botao">Abrir chamado</a>
            </div>
        </section>

        <section v-if="dados.banners.length" aria-label="Destaques da Dynamika" class="st-banners">
            <component :is="b.link ? 'a' : 'div'" v-for="(b, i) in dados.banners" :key="i" :href="b.link || undefined" :target="b.link ? '_blank' : undefined" :rel="b.link ? 'noopener' : undefined" class="st-banner">
                <img :src="b.imagem_url" :alt="b.legenda || ''" loading="lazy" />
                <span v-if="b.legenda" class="st-banner-legenda">{{ b.legenda }}</span>
            </component>
        </section>
    </div>
</template>
