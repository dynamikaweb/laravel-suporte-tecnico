<script setup>
import { nextTick, onBeforeUnmount, onMounted, ref } from 'vue';
import StProdutoThumb from './StProdutoThumb.vue';

const props = defineProps({
    produtos: { type: Array, required: true },
    popup: { type: Boolean, default: false },
    intervalo: { type: Number, default: 15 },
    chave: { type: String, default: 'st-produtos' },
});

const player = ref(null);
const produto = ref(null);
const assistir = async (p) => { produto.value = p; await nextTick(); player.value?.showModal(); };

const janela = ref(null);
const aberto = ref(false);
const ler = () => { try { return JSON.parse(localStorage.getItem(props.chave)) || {}; } catch { return {}; } };
const gravar = (dados) => { try { localStorage.setItem(props.chave, JSON.stringify(dados)); return true; } catch { return false; } };
const nunca = (e) => gravar({ ...ler(), nunca: e.target.checked });

let espera;
onMounted(() => {
    if (!props.popup) return;
    espera = setTimeout(async () => {
        const dados = ler();
        if (dados.nunca || dados.proxima > Date.now() || document.querySelector('dialog[open], [aria-modal="true"]')) return;
        if (!gravar({ ...dados, proxima: Date.now() + props.intervalo * 86400000 })) return;
        aberto.value = true;
        await nextTick();
        janela.value?.showModal();
    }, 1000);
});
onBeforeUnmount(() => clearTimeout(espera));
</script>

<template>
    <section aria-label="Produtos da Dynamika" class="st-produtos">
        <StProdutoThumb v-for="p in produtos" :key="p.id" :produto="p" @click="assistir(p)" />

        <dialog v-if="popup" ref="janela" class="st-dialogo" aria-label="Produtos da Dynamika" @click.self="janela?.close()" @close="aberto = false">
            <div v-if="aberto" class="st-pilha">
                <button type="button" class="st-botao st-botao-secundario st-botao-pequeno st-ao-fim" @click="janela?.close()">Fechar</button>
                <div class="st-produtos st-produtos-popup">
                    <StProdutoThumb v-for="p in produtos" :key="p.id" :produto="p" @click="assistir(p)" />
                </div>
                <label class="st-nunca"><input type="checkbox" @change="nunca" /> Não quero mais visualizar</label>
            </div>
        </dialog>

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
