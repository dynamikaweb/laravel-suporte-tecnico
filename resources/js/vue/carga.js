import { inject, ref } from 'vue';

export const usarSuporte = () => inject('suporteTecnico');

export function usarCarga(consultar) {
    const dados = ref(null);
    const carregando = ref(false);
    const erro = ref(null);
    let ultima = 0;

    async function carregar(...args) {
        const esta = ++ultima;
        carregando.value = true;
        erro.value = null;
        try {
            const r = await consultar(...args);
            if (esta === ultima) dados.value = r;
        } catch (e) {
            if (esta === ultima) erro.value = e;
        } finally {
            if (esta === ultima) carregando.value = false;
        }
    }

    return { dados, carregando, erro, carregar };
}
