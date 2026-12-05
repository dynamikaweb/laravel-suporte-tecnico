<script setup>
import { computed, onBeforeUnmount, onMounted, provide, ref } from 'vue';
import { criarSuporte, guardarContadoresDoSuporte } from '../suporte.js';
import StAvisos from './StAvisos.vue';
import StBiblioteca from './StBiblioteca.vue';
import StChamado from './StChamado.vue';
import StChamados from './StChamados.vue';
import StInicio from './StInicio.vue';
import StNovoChamado from './StNovoChamado.vue';
import './suporte-tecnico.css';

/**
 * Suporte Técnico completo (início, chamados, avisos, manuais e vídeo-aulas) num componente só.
 * A navegação interna usa o hash da URL (#/chamados/12), então funciona em qualquer página do sistema, com ou sem Inertia.
 * `editor`: componente de texto rico do sistema (com v-model de HTML) para a descrição e as respostas; sem ele, campo simples.
 */
const props = defineProps({
    url: { type: String, default: null },
    api: { type: Object, default: null },
    titulo: { type: String, default: 'Suporte Técnico' },
    mostrarTitulo: { type: Boolean, default: true },
    editor: { type: [Object, Function], default: null },
});

const api = props.api ?? criarSuporte({ url: props.url });
const raiz = ref(null);
const hash = ref(typeof location !== 'undefined' ? location.hash : '');
const contadores = ref({ respostas: 0, avisos: 0 });

const rota = computed(() => {
    const [secao = '', id] = hash.value.replace(/^#\/?/, '').split('/');
    if (secao === 'chamados' && id) return { nome: 'chamado', id };
    return { nome: ['chamados', 'novo', 'avisos', 'manuais', 'video-aulas'].includes(secao) ? secao : 'inicio' };
});

const abas = computed(() => [
    { rota: 'inicio', href: '#/', rotulo: 'Início' },
    { rota: 'chamados', href: '#/chamados', rotulo: 'Chamados', contagem: contadores.value.respostas, rotuloContagem: 'com resposta nova' },
    { rota: 'avisos', href: '#/avisos', rotulo: 'Avisos', contagem: contadores.value.avisos, rotuloContagem: 'avisos' },
    { rota: 'manuais', href: '#/manuais', rotulo: 'Manuais' },
    { rota: 'video-aulas', href: '#/video-aulas', rotulo: 'Vídeos Aulas' },
]);
const abaAtiva = computed(() => ({ chamado: 'chamados', novo: 'chamados' })[rota.value.nome] ?? rota.value.nome);

function aoMudarHash() {
    hash.value = location.hash;
    const topo = raiz.value?.getBoundingClientRect().top ?? 0;
    if (topo < 0) raiz.value.scrollIntoView({ block: 'start' });
    if (rota.value.nome === 'chamados' || rota.value.nome === 'chamado') atualizarContadores();
}
const ir = (caminho) => { location.hash = `#/${caminho}`; };

const atualizarContadores = () => api.contadores().then((c) => { contadores.value = c; if (api.url) guardarContadoresDoSuporte(api.url, c); }).catch(() => {});

provide('suporteTecnico', { api, ir, editor: props.editor });
onMounted(() => { addEventListener('hashchange', aoMudarHash); atualizarContadores(); });
onBeforeUnmount(() => removeEventListener('hashchange', aoMudarHash));
</script>

<template>
    <div ref="raiz" class="st">
        <div class="st-topo">
            <h1 v-if="mostrarTitulo" class="st-titulo">{{ titulo }}</h1>
            <a v-if="rota.nome !== 'novo'" href="#/novo" class="st-botao">Abrir chamado</a>
        </div>
        <nav class="st-abas" aria-label="Seções do suporte">
            <a v-for="a in abas" :key="a.rota" :href="a.href" :aria-current="abaAtiva === a.rota ? 'page' : undefined" :class="['st-aba', { 'st-aba-ativa': abaAtiva === a.rota }]">
                {{ a.rotulo }}
                <span v-if="a.contagem" class="st-contagem"><span class="st-oculto-visual">{{ a.contagem }} {{ a.rotuloContagem }}</span><span aria-hidden="true">{{ a.contagem }}</span></span>
            </a>
        </nav>

        <StInicio v-if="rota.nome === 'inicio'" />
        <StChamados v-else-if="rota.nome === 'chamados'" />
        <StChamado v-else-if="rota.nome === 'chamado'" :id="rota.id" />
        <StNovoChamado v-else-if="rota.nome === 'novo'" />
        <StAvisos v-else-if="rota.nome === 'avisos'" />
        <StBiblioteca v-else-if="rota.nome === 'manuais'" key="manuais" tipo="manuais" />
        <StBiblioteca v-else key="videos" tipo="videos" />
    </div>
</template>
