<script setup>
import { nextTick, ref } from 'vue';

defineProps({ produtos: { type: Array, required: true } });

const player = ref(null);
const produto = ref(null);
const assistir = async (p) => { produto.value = p; await nextTick(); player.value?.showModal(); };
</script>

<template>
    <section aria-label="Produtos da Dynamika" class="st-produtos">
        <button v-for="p in produtos" :key="p.id" type="button" class="st-capa" :title="p.nome" :aria-label="`Assistir ao vídeo: ${p.nome}`" @click="assistir(p)">
            <img v-if="p.imagem_url" :src="p.imagem_url" alt="" loading="lazy" />
            <video v-else :src="`${p.video_url}#t=2`" preload="metadata" muted playsinline tabindex="-1"></video>
            <span class="st-play" aria-hidden="true">▶</span>
        </button>

        <dialog ref="player" class="st-dialogo" aria-labelledby="st-t-produto" @click.self="player?.close()" @close="produto = null">
            <div v-if="produto" class="st-pilha">
                <div class="st-cabecalho-secao">
                    <h3 id="st-t-produto" class="st-titulo-secao">{{ produto.nome }}</h3>
                    <button type="button" class="st-botao st-botao-secundario st-botao-pequeno" @click="player?.close()">Fechar</button>
                </div>
                <video :src="produto.video_url" controls autoplay playsinline class="st-video"></video>
                <p v-if="produto.resumo">{{ produto.resumo }}</p>
                <a v-if="produto.link" :href="produto.link" target="_blank" rel="noopener" class="st-link">Saiba mais</a>
            </div>
        </dialog>
    </section>
</template>
