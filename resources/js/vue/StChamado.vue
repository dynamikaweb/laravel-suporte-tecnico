<script setup>
import { computed, nextTick, onBeforeUnmount, onMounted, ref, watch } from 'vue';
import { formatarData } from '../suporte.js';
import { usarCarga, usarSuporte } from './carga.js';
import StAnexos from './StAnexos.vue';
import StAtendente from './StAtendente.vue';
import StEstado from './StEstado.vue';
import StStatus from './StStatus.vue';

const props = defineProps({ id: { type: [String, Number], required: true } });
const { api, editor } = usarSuporte();
const semTexto = (html) => !String(html ?? '').replace(/<[^>]*>|&nbsp;/g, '').trim();
const { dados, carregando, erro, carregar } = usarCarga(() => api.chamado(props.id));
const chamado = computed(() => dados.value?.chamado);

const descricao = ref('');
const arquivos = ref([]);
const enviando = ref(false);
const erros = ref({});
const aviso = ref('');
const conversa = ref(null);

const colado = ref(true);
const irParaOFim = async () => {
    await nextTick();
    if (conversa.value) conversa.value.scrollTop = conversa.value.scrollHeight;
    colado.value = true;
};
const aoRolar = () => {
    const el = conversa.value;
    colado.value = !!el && el.scrollHeight - el.clientHeight - el.scrollTop < 40;
};
const aoCarregarImagem = () => { if (colado.value) irParaOFim(); };
watch(() => chamado.value?.mensagens?.length, irParaOFim);

const observador = typeof ResizeObserver !== 'undefined' ? new ResizeObserver(() => { if (colado.value && conversa.value) conversa.value.scrollTop = conversa.value.scrollHeight; }) : null;
watch(conversa, (el, antigo) => { if (antigo) observador?.unobserve(antigo); if (el) observador?.observe(el); });
onBeforeUnmount(() => observador?.disconnect());

const primeiroErro = (campo) => [].concat(erros.value[campo] ?? erros.value[`${campo}.0`] ?? [])[0];
const erroAnexos = computed(() => primeiroErro('arquivos') ?? Object.entries(erros.value).find(([k]) => k.startsWith('arquivos.'))?.[1]?.[0]);

async function enviar() {
    enviando.value = true;
    erros.value = {};
    aviso.value = '';
    try {
        const r = await api.responder(props.id, descricao.value, arquivos.value, editor ? 'html' : 'texto');
        dados.value = { chamado: r.chamado };
        descricao.value = '';
        arquivos.value = [];
        aviso.value = r.message || 'Mensagem enviada.';
        irParaOFim();
    } catch (e) {
        erros.value = Object.keys(e.erros ?? {}).length ? e.erros : { geral: [e.message] };
    } finally {
        enviando.value = false;
    }
}

onMounted(carregar);
watch(() => props.id, carregar);
</script>

<template>
    <a href="#/chamados" class="st-link st-voltar">← Chamados</a>
    <StEstado :carregando="carregando && !dados" :erro="erro" @tentar="carregar" />
    <div v-if="chamado" class="st-pilha">
        <section class="st-cartao" aria-labelledby="st-t-chamado">
            <p class="st-suave st-pequeno">Chamado nº {{ chamado.protocolo || chamado.id }}</p>
            <h2 id="st-t-chamado" class="st-titulo-chamado">{{ chamado.titulo || chamado.assunto }}</h2>
            <dl class="st-dados">
                <div><dt>Situação</dt><dd><StStatus :chamado="chamado" /></dd></div>
                <div v-if="chamado.nome_categoria"><dt>Categoria</dt><dd>{{ chamado.nome_categoria }}</dd></div>
                <div v-if="chamado.prazo_resposta"><dt>Prazo de resposta</dt><dd>{{ formatarData(chamado.prazo_resposta) }}</dd></div>
                <div><dt>Atendido por</dt><dd><StAtendente :chamado="chamado" :tamanho="28" /></dd></div>
                <div v-if="chamado.data_modificacao"><dt>Atualizado em</dt><dd>{{ formatarData(chamado.data_modificacao) }}</dd></div>
            </dl>
        </section>

        <section class="st-cartao" aria-labelledby="st-t-conversa">
            <h2 id="st-t-conversa" class="st-titulo-secao">Conversa</h2>
            <ol ref="conversa" class="st-conversa" tabindex="0" aria-label="Mensagens do chamado" @scroll.passive="aoRolar">
                <li v-for="(m, i) in chamado.mensagens" :key="m.id ?? i" :class="['st-mensagem', { 'st-mensagem-suporte': m.is_suporte }]">
                    <img v-if="m.autor_avatar_url" :src="m.autor_avatar_url" alt="" class="st-avatar" @load="aoCarregarImagem" />
                    <div class="st-mensagem-corpo">
                        <p class="st-mensagem-meta"><strong>{{ m.autor_nome || (m.is_suporte ? 'Dynamika' : 'Você') }}</strong> <span class="st-suave">{{ formatarData(m.data_criacao) }}</span></p>
                        <div class="st-balao">
                            <div class="st-texto" v-html="m.descricao"></div>
                            <ul v-if="m.arquivos?.length" class="st-arquivos">
                                <li v-for="(a, j) in m.arquivos" :key="j">
                                    <a :href="a.url" target="_blank" rel="noopener" class="st-arquivo">
                                        <img v-if="a.is_imagem" :src="a.url" alt="" @load="aoCarregarImagem" />
                                        <span>📎 {{ a.nome_original || a.file_name || 'Anexo' }}</span>
                                    </a>
                                </li>
                            </ul>
                        </div>
                    </div>
                </li>
            </ol>

            <p v-if="chamado.encerrado" class="st-alerta">Este chamado foi encerrado. Se o problema voltar, abra um novo chamado.</p>
            <form v-else class="st-resposta" novalidate @submit.prevent="enviar">
                <p v-if="aviso" class="st-alerta st-alerta-ok" role="status">{{ aviso }}</p>
                <p v-if="erros.geral" class="st-alerta st-alerta-erro" role="alert">{{ erros.geral[0] }}</p>
                <div class="st-campo">
                    <label for="st-resposta">Responder</label>
                    <component :is="editor" v-if="editor" id="st-resposta" v-model="descricao" />
                    <textarea v-else id="st-resposta" v-model="descricao" rows="4" maxlength="20000" :aria-invalid="!!primeiroErro('descricao')" aria-describedby="st-resposta-erro"></textarea>
                    <small v-if="primeiroErro('descricao')" id="st-resposta-erro" class="st-erro" role="alert">{{ primeiroErro('descricao') }}</small>
                </div>
                <StAnexos id="st-anexos-resposta" v-model="arquivos" :erro="erroAnexos" />
                <div><button type="submit" class="st-botao" :disabled="enviando || (semTexto(descricao) && !arquivos.length)">{{ enviando ? 'Enviando…' : 'Enviar mensagem' }}</button></div>
            </form>
        </section>
    </div>
</template>
