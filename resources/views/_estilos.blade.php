@once
    {{-- Só variáveis do Bootstrap 5.3, para acompanhar o tema do sistema (inclusive o escuro). --}}
    <style>
        .st-telas .st-abas { scrollbar-width: thin; }
        .st-telas .st-cartao-link { color: inherit; text-decoration: none; transition: box-shadow .15s ease, transform .15s ease; }
        .st-telas .st-cartao-link:hover { box-shadow: var(--bs-box-shadow) !important; transform: translateY(-2px); }
        .st-telas .st-status { color: #fff; }
        .st-telas .st-descricao { overflow-wrap: anywhere; }
        .st-telas .st-descricao > :last-child { margin-bottom: 0; }
        .st-telas .st-descricao img { max-width: 100%; height: auto; border-radius: var(--bs-border-radius); }
        .st-telas .st-dados dt { font-weight: 400; color: var(--bs-secondary-color); font-size: .875rem; }
        .st-telas .st-dados dd { margin-bottom: .75rem; }
        .st-telas .st-conversa { display: flex; flex-direction: column; gap: 16px; max-height: 520px; overflow-y: auto; padding: 4px 8px 4px 2px; margin: 0; list-style: none; }
        /* Folga depois da última mensagem: padding-bottom do contêiner com rolagem não entra na área rolável. */
        .st-telas .st-conversa::after { content: ""; flex: none; height: 4px; }
        .st-telas .st-mensagem { display: flex; gap: 10px; align-items: flex-start; max-width: 92%; }
        .st-telas .st-mensagem-suporte { margin-left: auto; flex-direction: row-reverse; }
        .st-telas .st-mensagem-suporte .st-meta { text-align: right; }
        .st-telas .st-avatar { width: 36px; height: 36px; border-radius: 50%; object-fit: cover; flex: none; background: var(--bs-tertiary-bg); }
        .st-telas .st-balao { display: grid; gap: 10px; padding: .6rem .9rem; border-radius: var(--bs-border-radius-lg); background: var(--bs-tertiary-bg); border: 1px solid var(--bs-border-color); min-width: 0; }
        .st-telas .st-mensagem-suporte .st-balao { background: rgba(var(--bs-info-rgb), .08); border-color: rgba(var(--bs-info-rgb), .3); }
        .st-telas .st-arquivo { display: grid; gap: 4px; max-width: 220px; padding: 6px 8px; border: 1px solid var(--bs-border-color); border-radius: var(--bs-border-radius); background: var(--bs-body-bg); color: inherit; font-size: .8125rem; text-decoration: none; overflow-wrap: anywhere; }
        .st-telas .st-arquivo img { max-height: 120px; width: 100%; object-fit: cover; border-radius: var(--bs-border-radius-sm); }
        .st-telas .st-capa { position: relative; display: block; width: 100%; aspect-ratio: 16 / 9; padding: 0; border: 0; background: #0f172a; overflow: hidden; }
        .st-telas .st-capa :is(img, video) { display: block; width: 100%; height: 100%; object-fit: cover; }
        .st-telas .st-capa span { position: absolute; inset: 0; display: grid; place-items: center; color: #fff; font-size: 2.5rem; background: rgba(0, 0, 0, .25); }
        .st-telas .st-capa:hover span { background: rgba(0, 0, 0, .45); }
        .st-telas .st-produto span { margin: auto; width: 56px; height: 56px; border-radius: 50%; font-size: 1.25rem; background: rgba(0, 0, 0, .65); }
        .st-telas .st-produto:hover span { background: #000; }
        .st-telas .st-produto:focus-visible { outline: 3px solid var(--bs-info); outline-offset: 2px; }
        .st-telas .st-atendente { display: inline-flex; align-items: center; gap: .5rem; min-width: 0; max-width: 100%; vertical-align: middle; }
        .st-telas .st-atendente-foto { width: var(--st-tam, 28px); height: var(--st-tam, 28px); border-radius: 50%; object-fit: cover; flex: none; box-shadow: var(--bs-box-shadow-sm); }
        .st-telas .st-atendente-inicial { display: grid; place-items: center; background: var(--bs-info-bg-subtle); color: var(--bs-info-text-emphasis); font-size: .8rem; font-weight: 600; }
        .st-telas .st-manual { transition: box-shadow .15s ease, transform .15s ease; }
        .st-telas .st-manual:hover { box-shadow: var(--bs-box-shadow) !important; transform: translateY(-2px); }
        .st-telas .st-manual-icone { flex: none; width: 56px; height: 64px; display: grid; place-content: center; justify-items: center; gap: 2px; border-radius: var(--bs-border-radius-lg); background: var(--bs-danger-bg-subtle); color: var(--bs-danger-text-emphasis); }
        .st-telas .st-manual-icone svg { width: 26px; height: 26px; }
        .st-telas .st-manual-icone span { font-size: .65rem; font-weight: 700; letter-spacing: .06em; }
        .st-telas .st-manual-titulo { overflow-wrap: anywhere; }
        .st-telas .st-manual-acoes { display: flex; gap: .5rem; }
        .st-telas .st-btn-ver { flex: 1 1 auto; display: inline-flex; align-items: center; justify-content: center; gap: .5rem; min-height: 2.25rem; padding: .375rem .75rem; border: 1px solid var(--bs-info-border-subtle); border-radius: var(--bs-border-radius); background: var(--bs-info-bg-subtle); color: var(--bs-info-text-emphasis); font-size: .875rem; font-weight: 600; white-space: nowrap; cursor: pointer; transition: background-color .15s, border-color .15s; }
        .st-telas .st-btn-ver:hover { background: rgba(var(--bs-info-rgb), .28); border-color: var(--bs-info); }
        .st-telas .st-btn-ver svg, .st-telas .st-btn-icone svg { width: 1.05rem; height: 1.05rem; flex: none; }
        .st-telas .st-btn-icone { flex: none; display: inline-grid; place-items: center; width: 2.25rem; height: 2.25rem; border: 1px solid var(--bs-border-color); border-radius: var(--bs-border-radius); background: var(--bs-body-bg); color: var(--bs-secondary-color); text-decoration: none; transition: background-color .15s, border-color .15s, color .15s; }
        .st-telas .st-btn-icone:hover { background: var(--bs-info-bg-subtle); border-color: var(--bs-info-border-subtle); color: var(--bs-info-text-emphasis); }
        .st-telas :is(.st-btn-ver, .st-btn-icone):focus-visible { outline: 0; box-shadow: 0 0 0 .25rem rgba(var(--bs-info-rgb), .35); }
        .st-telas .st-linha-nova { --bs-table-bg: var(--bs-danger-bg-subtle); }
        .st-telas .st-linha-nova > td:first-child { box-shadow: inset 4px 0 0 var(--bs-danger), inset 0 0 0 9999px var(--bs-table-bg-state, var(--bs-table-bg-type, var(--bs-table-accent-bg))); }
        .st-telas .st-resposta-nova { display: inline-flex; align-items: center; gap: .35rem; padding: .35em .7em; font-size: .75rem; box-shadow: 0 0 0 3px rgba(var(--bs-danger-rgb), .18); }
        .st-telas .st-pulso { width: .5rem; height: .5rem; border-radius: 50%; background: #fff; animation: st-pulso 1.4s ease-in-out infinite; }
        @keyframes st-pulso { 50% { opacity: .35; transform: scale(.7); } }
        @media (prefers-reduced-motion: reduce) { .st-telas .st-pulso { animation: none; } }
        .st-telas .st-icone { width: 1em; height: 1em; flex: none; }
        .st-telas .st-limitar { display: -webkit-box; -webkit-line-clamp: 3; -webkit-box-orient: vertical; overflow: hidden; }
        .st-telas .st-pdf { width: 100%; height: 75vh; border: 0; }
        @media (max-width: 575.98px) {
            .st-telas .st-mensagem { max-width: 100%; }
            .st-telas .st-pdf { height: 65vh; }
        }
    </style>
@endonce
