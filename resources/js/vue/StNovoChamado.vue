<script setup>
import { computed, onMounted, reactive, ref } from 'vue';
import { usarCarga, usarSuporte } from './carga.js';
import StAnexos from './StAnexos.vue';
import StEstado from './StEstado.vue';

const { api, ir, editor } = usarSuporte();
const form = reactive({ titulo: '', email_contato: '', id_chamado_categoria: '', prioridade: '', descricao: '' });
const arquivos = ref([]);
const erros = ref({});
const enviando = ref(false);
const { dados, carregando, erro, carregar } = usarCarga(async () => {
    const r = await api.formulario();
    form.email_contato ||= r.email ?? '';
    form.id_chamado_categoria ||= r.categoria_padrao ?? '';
    return r;
});

const primeiroErro = (campo) => [].concat(erros.value[campo] ?? [])[0];
const erroAnexos = computed(() => primeiroErro('arquivos') ?? Object.entries(erros.value).find(([k]) => k.startsWith('arquivos.'))?.[1]?.[0]);

async function enviar() {
    enviando.value = true;
    erros.value = {};
    try {
        const r = await api.abrir({ ...form, formato: editor ? 'html' : 'texto' }, arquivos.value);
        ir(r.id ? `chamados/${r.id}` : 'chamados');
    } catch (e) {
        erros.value = Object.keys(e.erros ?? {}).length ? e.erros : { geral: [e.message] };
        document.querySelector('.st-novo [aria-invalid="true"], .st-novo .st-alerta-erro')?.focus?.();
    } finally {
        enviando.value = false;
    }
}

onMounted(carregar);
</script>

<template>
    <a href="#/chamados" class="st-link st-voltar">← Chamados</a>
    <StEstado :carregando="carregando" :erro="erro" @tentar="carregar" />
    <section v-if="dados" class="st-cartao st-novo" aria-labelledby="st-t-novo">
        <h2 id="st-t-novo" class="st-titulo-secao">Abrir chamado</h2>
        <div class="st-alerta st-alerta-info">
            <p><strong>Canal oficial de atendimento da Dynamika.</strong> Pedidos por e-mail ou WhatsApp não são recebidos pela equipe.</p>
            <p v-if="dados.prazo">Prazo de resposta: até <strong>{{ dados.prazo }}</strong>.</p>
        </div>

        <form class="st-pilha" novalidate @submit.prevent="enviar">
            <p v-if="erros.geral" class="st-alerta st-alerta-erro" role="alert" tabindex="-1">{{ erros.geral[0] }}</p>
            <div class="st-grade">
                <div class="st-campo">
                    <label for="st-titulo">Assunto *</label>
                    <input id="st-titulo" v-model="form.titulo" maxlength="255" required :aria-invalid="!!primeiroErro('titulo')" />
                    <small v-if="primeiroErro('titulo')" class="st-erro" role="alert">{{ primeiroErro('titulo') }}</small>
                </div>
                <div class="st-campo">
                    <label for="st-email">E-mail para contato *</label>
                    <input id="st-email" v-model="form.email_contato" type="email" maxlength="255" required :aria-invalid="!!primeiroErro('email_contato')" />
                    <small v-if="primeiroErro('email_contato')" class="st-erro" role="alert">{{ primeiroErro('email_contato') }}</small>
                </div>
                <div class="st-campo">
                    <label for="st-cat">Categoria *</label>
                    <select id="st-cat" v-model="form.id_chamado_categoria" required :aria-invalid="!!primeiroErro('id_chamado_categoria')">
                        <option value="" disabled>Selecione</option>
                        <option v-for="c in dados.categorias" :key="c.valor" :value="c.valor">{{ c.rotulo }}</option>
                    </select>
                    <small v-if="primeiroErro('id_chamado_categoria')" class="st-erro" role="alert">{{ primeiroErro('id_chamado_categoria') }}</small>
                </div>
                <div class="st-campo">
                    <label for="st-prio">Prioridade *</label>
                    <select id="st-prio" v-model="form.prioridade" required :aria-invalid="!!primeiroErro('prioridade')">
                        <option value="" disabled>Selecione</option>
                        <option v-for="p in dados.prioridades" :key="p.valor" :value="p.valor">{{ p.rotulo }}</option>
                    </select>
                    <small v-if="primeiroErro('prioridade')" class="st-erro" role="alert">{{ primeiroErro('prioridade') }}</small>
                </div>
            </div>
            <div class="st-campo">
                <label for="st-desc">Descrição *</label>
                <component :is="editor" v-if="editor" id="st-desc" v-model="form.descricao" />
                <textarea v-else id="st-desc" v-model="form.descricao" rows="7" maxlength="20000" required :aria-invalid="!!primeiroErro('descricao')" aria-describedby="st-desc-ajuda"></textarea>
                <small id="st-desc-ajuda" class="st-suave st-pequeno">Conte o que aconteceu, em que tela e, se possível, o passo a passo para repetir o problema.</small>
                <small v-if="primeiroErro('descricao')" class="st-erro" role="alert">{{ primeiroErro('descricao') }}</small>
            </div>
            <StAnexos id="st-anexos-novo" v-model="arquivos" :limites="dados.anexos" :erro="erroAnexos" />
            <div class="st-acoes">
                <button type="submit" class="st-botao" :disabled="enviando">{{ enviando ? 'Enviando…' : 'Abrir chamado' }}</button>
                <a href="#/chamados" class="st-botao st-botao-secundario">Cancelar</a>
            </div>
        </form>
    </section>
</template>
