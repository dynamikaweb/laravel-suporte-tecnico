/**
 * Núcleo do Suporte Técnico em JavaScript puro: conversa com as rotas JSON registradas por Route::suporteTecnico().
 * Não depende de Vue nem de axios; serve para qualquer frontend do mesmo domínio (sessão + XSRF-TOKEN do Laravel).
 */
export class ErroSuporte extends Error {
    constructor(status, dados = {}) {
        super(dados.message || 'Não foi possível falar com o Suporte Técnico. Tente de novo.');
        this.status = status;
        this.erros = dados.errors || {};
    }
}

const lerCookie = (nome) => decodeURIComponent(document.cookie.split('; ').find((c) => c.startsWith(`${nome}=`))?.split('=')[1] ?? '');

export function criarSuporte({ url, cabecalhos = {}, fetch: buscar = (...a) => globalThis.fetch(...a) } = {}) {
    if (!url) throw new Error('criarSuporte: informe a url das rotas JSON (ex.: /painel/suporte/api).');
    const base = url.replace(/\/+$/, '');

    async function pedir(caminho, { metodo = 'GET', corpo, query } = {}) {
        const busca = new URLSearchParams(Object.entries(query ?? {}).filter(([, v]) => v !== '' && v !== null && v !== undefined)).toString();
        let resposta;
        try {
            resposta = await buscar(`${base}${caminho}${busca ? `?${busca}` : ''}`, {
                method: metodo,
                credentials: 'same-origin',
                headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest', 'X-XSRF-TOKEN': lerCookie('XSRF-TOKEN'), ...cabecalhos },
                body: corpo,
            });
        } catch {
            throw new ErroSuporte(0, { message: 'Sem conexão com o servidor. Verifique a internet e tente de novo.' });
        }
        const dados = await resposta.json().catch(() => ({}));
        if (!resposta.ok) throw new ErroSuporte(resposta.status, dados);
        return dados;
    }

    const formulario = (campos, arquivos = []) => {
        const f = new FormData();
        Object.entries(campos).forEach(([k, v]) => v !== null && v !== undefined && f.append(k, v));
        arquivos.forEach((a) => f.append('arquivos[]', a));
        return f;
    };

    return {
        url: base,
        inicio: () => pedir(''),
        formulario: () => pedir('/formulario'),
        chamados: (filtros = {}) => pedir('/chamados', { query: filtros }),
        chamado: (id) => pedir(`/chamados/${id}`),
        abrir: (campos, arquivos) => pedir('/chamados', { metodo: 'POST', corpo: formulario(campos, arquivos) }),
        responder: (id, descricao, arquivos, formato = 'texto') => pedir(`/chamados/${id}/mensagens`, { metodo: 'POST', corpo: formulario({ descricao, formato }, arquivos) }),
        avisos: () => pedir('/avisos'),
        manuais: (filtros = {}) => pedir('/manuais', { query: filtros }),
        videoAulas: (filtros = {}) => pedir('/video-aulas', { query: filtros }),
        contadores: () => pedir('/contadores'),
        produtos: () => pedir('/produtos'),
    };
}

/*
 * Contadores para o menu do sistema (chamados com resposta nova e avisos). A API é externa: o resultado fica alguns
 * minutos na sessão do navegador para não pesar cada página, e uma falha devolve zero em vez de quebrar o menu.
 */
const chaveDosContadores = (url) => `suporte-tecnico.contadores:${String(url).replace(/\/+$/, '')}`;
const contagem = (c, em) => {
    const respostas = Number(c?.respostas) || 0;
    const avisos = Number(c?.avisos) || 0;
    return { respostas, avisos, total: respostas + avisos, em };
};

export function guardarContadoresDoSuporte(url, contadores) {
    try { sessionStorage.setItem(chaveDosContadores(url), JSON.stringify(contagem(contadores, Date.now()))); } catch { /* sessionStorage bloqueado */ }
}

export async function contadoresDoSuporte({ url, api, validade = 180000 } = {}) {
    const cliente = api ?? criarSuporte({ url });
    try {
        const guardado = JSON.parse(sessionStorage.getItem(chaveDosContadores(cliente.url)) || 'null');
        if (guardado && Date.now() - guardado.em < validade) return contagem(guardado, guardado.em);
    } catch { /* sem cache: consulta */ }
    try {
        const c = await cliente.contadores();
        guardarContadoresDoSuporte(cliente.url, c);
        return contagem(c, Date.now());
    } catch {
        return contagem(null, Date.now());
    }
}

export async function produtosDoSuporte({ url, api, usuario = '', validade = 600000 } = {}) {
    const cliente = api ?? criarSuporte({ url });
    const chave = `suporte-tecnico.produtos:${cliente.url}:${usuario}`;
    try {
        const guardado = JSON.parse(sessionStorage.getItem(chave) || 'null');
        if (guardado && Date.now() - guardado.em < validade) return guardado.produtos;
    } catch { /* sem cache: consulta */ }
    try {
        const produtos = (await cliente.produtos()).data ?? [];
        try { sessionStorage.setItem(chave, JSON.stringify({ produtos, em: Date.now() })); } catch { /* sessionStorage bloqueado */ }
        return produtos;
    } catch {
        return [];
    }
}

export function formatarData(valor) {
    if (!valor) return '';
    const d = new Date(String(valor).replace(' ', 'T'));
    return Number.isNaN(d.getTime()) ? String(valor) : d.toLocaleString('pt-BR', { day: '2-digit', month: '2-digit', year: 'numeric', hour: '2-digit', minute: '2-digit' });
}
