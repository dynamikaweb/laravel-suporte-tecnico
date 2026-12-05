<script setup>
import { onMounted, reactive } from 'vue';
import { usarCarga, usarSuporte } from './carga.js';
import StEstado from './StEstado.vue';
import StListaChamados from './StListaChamados.vue';
import StPaginacao from './StPaginacao.vue';

const { api } = usarSuporte();
const filtros = reactive({ q: '', categoria: '', page: 1 });
const { dados, carregando, erro, carregar } = usarCarga(() => api.chamados({ ...filtros }));
const buscar = () => { filtros.page = 1; carregar(); };
const pagina = (p) => { filtros.page = p; carregar(); };
onMounted(carregar);
</script>

<template>
    <section class="st-cartao" aria-labelledby="st-t-chamados">
        <h2 id="st-t-chamados" class="st-titulo-secao">Chamados</h2>
        <form class="st-filtros" role="search" @submit.prevent="buscar">
            <div class="st-campo st-campo-largo">
                <label for="st-busca">Buscar</label>
                <input id="st-busca" v-model="filtros.q" type="search" placeholder="Assunto ou protocolo" />
            </div>
            <div class="st-campo">
                <label for="st-categoria">Categoria</label>
                <select id="st-categoria" v-model="filtros.categoria" @change="buscar">
                    <option value="">Todas</option>
                    <option v-for="c in dados?.categorias ?? []" :key="c.valor" :value="c.valor">{{ c.rotulo }}</option>
                </select>
            </div>
            <button type="submit" class="st-botao st-botao-secundario">Filtrar</button>
        </form>

        <StEstado :carregando="carregando" :erro="erro" :vazio="dados && !dados.data.length" texto-vazio="Nenhum chamado encontrado." @tentar="carregar" />
        <template v-if="dados && !carregando && dados.data.length">
            <StListaChamados :chamados="dados.data" />
            <StPaginacao :paginacao="dados.pagination" @pagina="pagina" />
        </template>
    </section>
</template>
