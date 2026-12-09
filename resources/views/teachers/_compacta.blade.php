{{-- Docentes compactos por defecto; se abren uno por uno o todos con el interruptor --}}
<style>
    .dc-switch { display:inline-flex; align-items:center; gap:8px; font-size:13px; color:var(--text); cursor:pointer; user-select:none; }
    .dc-switch input { position:absolute; opacity:0; pointer-events:none; }
    .dc-switch i { flex:none; position:relative; width:38px; height:22px; border-radius:22px; background:#cfc9bd; transition:background .2s; }
    .dc-switch i::after { content:''; position:absolute; top:3px; left:3px; width:16px; height:16px; border-radius:50%; background:#fff; box-shadow:0 1px 3px rgba(0,0,0,.25); transition:transform .2s; }
    .dc-switch input:checked + i { background:var(--accent); }
    .dc-switch input:checked + i::after { transform:translateX(16px); }
    .dc-switch input:focus-visible + i { box-shadow:0 0 0 3px rgba(226,35,26,.25); }

    .dc-resumen, .dc-usuario { display:none; }
    .dc-expandir { grid-column:1 / -1; display:flex; align-items:center; justify-content:center; gap:6px; min-height:34px; border:0; border-top:1px solid var(--border); background:var(--surface); color:var(--accent); font:500 12.5px 'Inter',sans-serif; cursor:pointer; white-space:nowrap; }
    .dc-expandir:hover { background:var(--surface2); }

    /* ── Compacta ── */
    .dc-compacta .dc-cabeza { padding:10px 16px; gap:12px; }
    .dc-compacta .dc-inicial { flex-basis:36px; height:36px; font-size:12.5px; }
    .dc-compacta .dc-persona { flex:1 1 0; display:flex; flex-wrap:wrap; align-content:center; align-items:center; gap:2px 10px; }
    .dc-compacta .dc-acciones { flex:0 0 auto; flex-wrap:nowrap; }
    .dc-compacta .dc-persona h3 { flex-basis:100%; font-size:15px; }
    .dc-compacta .dc-correo { font-size:12px; }
    .dc-compacta .dc-etiquetas { margin-top:0; }
    .dc-compacta .dc-etiquetas .badge { font-size:11px; padding:2px 8px; }
    .dc-compacta .dc-registro { display:none; }
    .dc-compacta .dc-cuerpo { grid-template-columns:minmax(0,1fr) 442px 116px; align-items:stretch; }
    .dc-compacta .dc-clases { display:none; }
    .dc-compacta .dc-resumen { display:flex; flex-wrap:wrap; align-content:center; align-items:center; gap:4px 16px; min-width:0; padding:8px 16px; font-size:12.5px; }
    .dc-resumen > span { display:flex; align-items:center; gap:7px; min-width:0; max-width:100%; }
    .dc-resumen em { min-width:0; font-style:normal; overflow:hidden; text-overflow:ellipsis; white-space:nowrap; }
    .dc-resumen small { font-size:12px; color:var(--text-muted); white-space:nowrap; }
    .dc-palabra { font-style:normal; }
    .dc-compacta .dc-acceso { order:0; display:flex; flex-direction:row; flex-wrap:nowrap; align-items:center; gap:8px; padding:8px 12px; border:0; border-left:1px solid var(--border); }
    .dc-compacta .dc-campo { min-width:0; }
    .dc-compacta .dc-campo:first-child { flex:0 0 250px; width:250px; }
    .dc-compacta .dc-campo:last-child { flex:0 0 160px; width:160px; }
    .dc-compacta .dc-campo > span { display:none; }
    .dc-compacta .dc-valor { width:100%; min-height:34px; padding:2px 3px 2px 10px; }
    .dc-compacta .dc-valor code { font-size:12.5px; overflow:hidden; text-overflow:ellipsis; white-space:nowrap; overflow-wrap:normal; }
    .dc-compacta .dc-icono { flex-basis:30px; height:28px; }
    .dc-compacta .dc-expandir { grid-column:auto; padding:0 12px; border-top:0; border-left:1px solid var(--border); }

    @container (max-width:900px) {
        .dc-compacta .dc-cuerpo { grid-template-columns:minmax(0,1fr); }
        .dc-compacta .dc-persona { flex:1 1 260px; }
        .dc-compacta .dc-acciones { flex:1 1 100%; flex-wrap:wrap; }
        .dc-compacta .dc-resumen { border-bottom:1px solid var(--border); }
        .dc-compacta .dc-acceso { display:grid; grid-template-columns:repeat(2,minmax(0,1fr)); border-left:0; }
        .dc-compacta .dc-campo:first-child,
        .dc-compacta .dc-campo:last-child { flex:1 1 0; width:auto; min-width:0; }
        .dc-compacta .dc-expandir { min-height:38px; border-left:0; border-top:1px solid var(--border); }
    }
    @container (max-width:560px) {
        /* En el celular la tarjeta cerrada ocupa lo mínimo: quién es, qué da y tres botones */
        .dc-lista .dc-compacta .dc-cabeza { flex-wrap:nowrap; align-items:center; padding:9px 10px; gap:9px; }
        .dc-compacta .dc-inicial { flex-basis:32px; height:32px; font-size:11.5px; }
        .dc-compacta .dc-persona { flex:1 1 0; gap:3px 6px; }
        .dc-compacta .dc-persona h3 { font-size:14.5px; line-height:1.25; }
        .dc-compacta .dc-correo { display:none; }
        .dc-compacta .dc-usuario { display:block; flex-basis:100%; font:12px/1.3 ui-monospace,Consolas,monospace; color:var(--text-muted); overflow:hidden; text-overflow:ellipsis; white-space:nowrap; }
        .dc-compacta .dc-etiquetas { max-width:100%; }
        .dc-compacta .dc-etiquetas .badge { font-size:10.5px; padding:1px 7px; }
        .dc-lista .dc-compacta .dc-acciones { display:block; flex:0 0 auto; }
        .dc-compacta .dc-acciones > :not([data-cred-accion]) { display:none; }
        .dc-lista .dc-compacta .dc-acciones [data-cred-accion] { width:40px; min-height:40px; height:40px; padding:0; font-size:0; }
        .dc-compacta .dc-acciones [data-cred-accion]::before { content:'📤'; font-size:17px; }

        .dc-compacta .dc-cuerpo { grid-template-columns:minmax(0,2fr) minmax(0,1fr); }
        .dc-compacta .dc-resumen { grid-column:1 / -1; gap:5px 10px; padding:7px 10px; font-size:12px; }
        .dc-compacta .dc-resumen > span { flex:0 1 auto; flex-wrap:nowrap; max-width:100%; gap:5px; }
        .dc-compacta .dc-resumen > span:not(:only-child) em { display:none; } /* con varios niveles basta contar grupos */
        .dc-compacta .dc-muchos .dc-palabra { display:none; }
        .dc-compacta .dc-resumen .badge { font-size:10.5px; padding:1px 7px; }
        .dc-compacta .dc-resumen small { font-size:11.5px; }

        .dc-lista .dc-compacta .dc-acceso { display:flex; flex-wrap:nowrap; gap:6px; padding:6px 4px 8px 10px; background:var(--surface); border:0; border-top:1px solid var(--border); }
        .dc-compacta .dc-campo { flex:1 1 0; min-width:0; }
        .dc-compacta .dc-campo:last-child .dc-valor { min-width:0; }
        .dc-compacta .dc-valor { gap:0; min-height:38px; padding:0; border:0; background:none; justify-content:center; }
        .dc-compacta .dc-valor:has(.dc-copiar) code, .dc-compacta .dc-ojo { display:none; }
        .dc-compacta .dc-copiar { flex:1 1 auto; gap:6px; height:38px; border:1px solid var(--border); background:#fff; color:var(--text); font:500 12px 'Inter',sans-serif; }
        .dc-compacta .dc-campo:first-child .dc-copiar::after { content:'Usuario'; }
        .dc-compacta .dc-campo:last-child .dc-copiar::after { content:'Clave'; }
        .dc-compacta .dc-copiar.ok { background:#16a34a; border-color:#16a34a; color:#fff; }
        .dc-lista .dc-compacta .dc-expandir { grid-column:auto; min-height:0; padding:6px 10px 8px 4px; border:0; border-top:1px solid var(--border); background:var(--surface); }
        .dc-expandir { min-height:44px; }
    }
    @media (max-width:700px) {
        .dc-switch { min-height:34px; }
        .dc-lista { gap:8px !important; padding:8px !important; }
    }
</style>
