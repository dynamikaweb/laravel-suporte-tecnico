<script setup>
import { formatarData } from '../suporte.js';
import StAtendente from './StAtendente.vue';
import StStatus from './StStatus.vue';

defineProps({ chamados: { type: Array, default: () => [] } });
</script>

<template>
    <ul class="st-lista">
        <li v-for="c in chamados" :key="c.id">
            <a :href="`#/chamados/${c.id}`" :class="['st-chamado-linha', { 'st-chamado-novo': c.tem_nova_mensagem_dynamika }]">
                <span class="st-chamado-principal">
                    <span class="st-suave st-pequeno">Nº {{ c.protocolo || c.id }}<template v-if="c.nome_categoria"> · {{ c.nome_categoria }}</template></span>
                    <span class="st-chamado-cabeca">
                        <strong class="st-chamado-titulo">{{ c.titulo }}</strong>
                        <span v-if="c.tem_nova_mensagem_dynamika" class="st-selo"><span class="st-pulso" aria-hidden="true"></span>Resposta nova</span>
                    </span>
                    <span class="st-chamado-rodape st-suave st-pequeno">
                        <StAtendente :chamado="c" />
                        <span v-if="c.data_modificacao">Atualizado em {{ formatarData(c.data_modificacao) }}</span>
                    </span>
                </span>
                <span class="st-chamado-lado">
                    <StStatus :chamado="c" />
                </span>
            </a>
        </li>
    </ul>
</template>
