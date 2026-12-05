<script setup>
import { computed, onMounted, reactive, ref } from 'vue';
import { usarCarga, usarSuporte } from './carga.js';
import StEstado from './StEstado.vue';
import StPaginacao from './StPaginacao.vue';

const props = defineProps({ tipo: { type: String, required: true } });
const { api } = usarSuporte();
const filtros = reactive({ q: '', categoria: '', page: 1 });
const { dados, carregando, erro, carregar } = usarCarga(() => (props.tipo === 'videos' ? api.videoAulas({ ...filtros }) : api.manuais({ ...filtros })));
const total = computed(() => Number(dados.value?.pagination?.totalCount ?? dados.value?.data.length ?? 0));
const buscar = () => { filtros.page = 1; carregar(); };
const pagina = (p) => { filtros.page = p; carregar(); };

const player = ref(null);
const video = ref(null);
const assistir = (v) => { video.value = v; player.value?.showModal(); };
const fechar = () => { player.value?.close(); };

const leitor = ref(null);
const manual = ref(null);
const ler = (m) => { manual.value = m; leitor.value?.showModal(); };

onMounted(carregar);
</script>

<template>
    <section class="st-cartao" :aria-labelledby="`st-t-${tipo}`">
        <div class="st-cabecalho-secao">
            <h2 :id="`st-t-${tipo}`" class="st-titulo-secao">{{ tipo === 'videos' ? 'Vídeos Aulas' : 'Manuais' }}</h2>
            <span v-if="tipo !== 'videos' && dados && !carregando" class="st-chip st-chip-neutro">{{ total }} {{ total === 1 ? 'manual' : 'manuais' }}</span>
        </div>
        <form class="st-filtros" role="search" @submit.prevent="buscar">
            <div class="st-campo st-campo-largo">
                <label :for="`st-q-${tipo}`">Buscar</label>
                <input :id="`st-q-${tipo}`" v-model="filtros.q" type="search" />
            </div>
            <div class="st-campo">
                <label :for="`st-c-${tipo}`">Categoria</label>
                <select :id="`st-c-${tipo}`" v-model="filtros.categoria" @change="buscar">
                    <option value="">Todas</option>
                    <option v-for="c in dados?.categorias ?? []" :key="c.valor" :value="c.valor">{{ c.rotulo }}</option>
                </select>
            </div>
            <button type="submit" class="st-botao st-botao-secundario">Filtrar</button>
        </form>

        <StEstado :carregando="carregando" :erro="erro" :vazio="dados && !dados.data.length" :texto-vazio="tipo === 'videos' ? 'Nenhuma vídeo-aula encontrada.' : 'Nenhum manual encontrado.'" @tentar="carregar" />
        <template v-if="dados && !carregando && dados.data.length">
            <ul :class="['st-cartoes', { 'st-cartoes-largos': tipo !== 'videos' }]">
                <li v-for="item in dados.data" :key="item.id" :class="['st-item', { 'st-manual': tipo !== 'videos' }]">
                    <template v-if="tipo === 'videos'">
                        <button type="button" class="st-capa" :aria-label="`Assistir: ${item.modulo}`" @click="assistir(item)">
                            <img v-if="item.imagem_capa_url" :src="item.imagem_capa_url" alt="" loading="lazy" />
                            <span class="st-play" aria-hidden="true">▶</span>
                        </button>
                        <span v-if="item.nome_categoria" class="st-suave st-pequeno">{{ item.nome_categoria }}</span>
                        <strong>{{ item.modulo }}</strong>
                    </template>
                    <template v-else>
                        <div class="st-manual-topo">
                            <span class="st-manual-icone" aria-hidden="true">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M14 3H7a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V8z" /><path d="M14 3v5h5" /><path d="M9 13h6M9 17h4" /></svg>
                                <span>PDF</span>
                            </span>
                            <span v-if="item.nome_categoria" class="st-chip">{{ item.nome_categoria }}</span>
                        </div>
                        <div class="st-manual-texto">
                            <strong class="st-manual-nome">{{ item.nome }}</strong>
                            <div v-if="item.descricao" class="st-texto st-pequeno st-suave st-limitar" v-html="item.descricao"></div>
                            <span v-else class="st-suave st-pequeno"><em>Sem descrição.</em></span>
                        </div>
                        <div class="st-manual-acoes">
                            <template v-if="item.documento_url">
                                <button type="button" class="st-botao-ver" @click="ler(item)">
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12z" /><circle cx="12" cy="12" r="3" /></svg>
                                    Visualizar
                                </button>
                                <a :href="item.documento_url" target="_blank" rel="noopener" download class="st-botao-icone" title="Baixar PDF" :aria-label="`Baixar ${item.nome}`"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 3v12M7 10l5 5 5-5M5 21h14" /></svg></a>
                            </template>
                            <span v-else class="st-suave st-pequeno">Documento indisponível.</span>
                        </div>
                    </template>
                </li>
            </ul>
            <StPaginacao :paginacao="dados.pagination" @pagina="pagina" />
        </template>

        <dialog ref="player" class="st-dialogo" aria-labelledby="st-t-video" @close="video = null">
            <div v-if="video" class="st-pilha">
                <div class="st-cabecalho-secao">
                    <h3 id="st-t-video" class="st-titulo-secao">{{ video.modulo }}</h3>
                    <button type="button" class="st-botao st-botao-secundario st-botao-pequeno" @click="fechar">Fechar</button>
                </div>
                <video :src="video.video_url" controls autoplay playsinline class="st-video"></video>
            </div>
        </dialog>

        <dialog ref="leitor" class="st-dialogo st-dialogo-largo" aria-labelledby="st-t-manual" @close="manual = null">
            <div v-if="manual" class="st-pilha">
                <div class="st-cabecalho-secao">
                    <h3 id="st-t-manual" class="st-titulo-secao">{{ manual.nome }}</h3>
                    <div class="st-acoes">
                        <a :href="manual.documento_url" target="_blank" rel="noopener" download class="st-botao st-botao-secundario st-botao-pequeno">Baixar PDF</a>
                        <button type="button" class="st-botao st-botao-secundario st-botao-pequeno" @click="leitor?.close()">Fechar</button>
                    </div>
                </div>
                <iframe :src="manual.documento_url" :title="manual.nome" class="st-pdf"></iframe>
            </div>
        </dialog>
    </section>
</template>
