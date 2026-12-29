<script setup>
defineProps({ produto: { type: Object, required: true } });
</script>

<template>
    <button type="button" class="st-capa" :title="produto.nome" :aria-label="`Assistir ao vídeo: ${produto.nome}`">
        <img v-if="produto.imagem_url" :src="produto.imagem_url" alt="" loading="lazy" />
        <video v-else :src="`${produto.video_url}#t=2`" preload="metadata" muted playsinline tabindex="-1"></video>
        <span class="st-play" aria-hidden="true">▶</span>
    </button>
</template>
