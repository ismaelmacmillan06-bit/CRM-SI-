{{-- Alumnos Docentes en celular (es donde más se usa). En escritorio no cambia nada. --}}
<style>
    .sg-limpiar { position:absolute; top:50%; right:6px; transform:translateY(-50%); width:32px; height:32px; border:0; border-radius:50%; background:none; color:var(--text-muted); font-size:13px; cursor:pointer; }
    .sg-limpiar:hover { background:var(--surface2); color:var(--text); }
    .sg-limpiar[hidden] { display:none; }
    #input-usuario { padding-right:42px; }
    .ad-solo-movil { display:none; }
    .ad-subir { display:none; }

    @media (max-width:900px) { /* celulares, también acostados, y tabletas en vertical */
        .ad-solo-movil { display:inline; }
        .ad-solo-escritorio { display:none; }
        /* La barra superior ya dice dónde estás: la búsqueda queda arriba */
        .ad-encabezado { display:none !important; }

        /* ── Búsqueda ── */
        .ad-buscador { scroll-margin-top:8px; margin-bottom:14px !important; }
        .ad-buscador .card-body { padding:12px !important; }
        #form-buscar-usuario { position:relative; gap:8px !important; }
        .ad-buscador .sg-caja { position:static; flex:1 1 0; }
        .sg-entrada { position:relative; }
        #input-usuario { height:48px; font-size:16px; padding-left:12px; } /* 16px evita que el iPhone haga zoom */
        .sg-limpiar { width:38px; height:38px; right:4px; }
        #btn-buscar-usuario { height:48px; padding:0 16px; font-size:14px; }
        #buscar-status { flex-basis:100%; }
        #buscar-status:empty { display:none; }
        .ad-buscador .sg-lista { top:54px; width:100%; min-width:0; -webkit-overflow-scrolling:touch; }
        .sg-op { padding:11px 12px; }
        .sg-nombre { font-size:14.5px; }
        .sg-dato { white-space:nowrap !important; }
        /* El correo solo ocupa espacio si fue lo que coincidió */
        .sg-correo:not(.coincide) { display:none; }
        .sg-todos { position:sticky; bottom:0; padding:14px 12px; border-top:1px solid var(--border); font-size:13.5px; }

        /* Botón para volver a buscar sin subir toda la página */
        .ad-subir { position:fixed; right:14px; bottom:calc(16px + env(safe-area-inset-bottom)); z-index:90; align-items:center; gap:8px; height:46px; padding:0 18px; border:0; border-radius:999px; background:var(--accent); color:#fff; font:600 13.5px 'Inter',sans-serif; box-shadow:0 8px 22px rgba(24,19,17,.28); cursor:pointer; }
        .ad-subir.visible { display:inline-flex; }

        /* La campana flotante no debe tapar la búsqueda ni los resultados */
        body:has(#input-usuario:focus) .sic-bell-btn.is-floating,
        body:has(.ru-overlay.abierto) .sic-bell-btn.is-floating { display:none !important; }

        /* ── Alumnos por nivel: una tarjeta por colegio ── */
        .ad-colegios { margin-bottom:64px; }
        .ad-colegios .card-header { align-items:stretch; flex-direction:column; }
        .ad-controles { display:grid !important; grid-template-columns:minmax(0,1fr); gap:8px !important; width:100%; }
        .ad-controles #filtro-colegio { grid-column:1 / -1; width:100% !important; height:44px; font-size:16px !important; }
        .ad-controles .ad-orden select { max-width:none !important; height:42px; font-size:16px; }
        .ad-controles .ad-orden label { display:none; }
        .ad-controles .ad-orden select { flex:1; }
        .ad-controles .ad-cuantos { display:none; } /* el total encabeza la lista */
        .ad-controles .ad-descargar { display:flex; grid-column:1 / -1; justify-content:center; min-height:42px; }

        /* Filtros en su propio bloque; debajo, un rótulo y cada colegio en su tarjeta */
        .card.ad-colegios { background:none; border:0; box-shadow:none; overflow:visible; }
        .ad-colegios .card-header { background:var(--surface); border:1px solid var(--border); border-radius:12px; }
        .ad-lista { overflow:visible !important; }
        .ad-lista::before { content:attr(data-rotulo); display:flex; margin:22px 2px 10px; padding-left:10px; border-left:4px solid var(--accent); font:600 15px/1.2 'Bricolage Grotesque',sans-serif; color:var(--text); }
        .tabla-niveles, .tabla-niveles tbody, .tabla-niveles tfoot { display:block; width:100%; }
        .tabla-niveles thead { display:none; }
        .tabla-niveles tr { display:flex; flex-wrap:wrap; align-items:center; gap:6px; margin-bottom:10px; padding:14px; background:#fff; border:1px solid var(--border); border-radius:12px; box-shadow:0 1px 3px rgba(24,19,17,.05); }
        .tabla-niveles tr:has([aria-expanded="true"]) { margin-bottom:0; border-radius:12px 12px 0 0; border-bottom-style:dashed; }
        .tabla-niveles tr::after { content:''; order:2; flex-basis:100%; } /* corta: nombre y total arriba, niveles abajo */
        .tabla-niveles tr > td { display:block; order:3; padding:4px 10px !important; min-width:0 !important; border:0; border-radius:20px; background:var(--surface2); font-size:12px !important; color:var(--text) !important; }
        .tabla-niveles tr:hover > td { background:var(--surface2); }
        .tabla-niveles tr > td::before { content:attr(data-label) ' '; color:var(--text-muted); }
        .tabla-niveles tr > td.ad-cero { display:none; }
        .tabla-niveles tr > td.ad-nombre { order:0; flex:1 1 0; padding:0 !important; background:none; font-size:14.5px !important; line-height:1.3; overflow-wrap:anywhere; }
        .tabla-niveles tr > td.ad-total { order:1; flex:none; align-self:flex-start; background:none; padding:0 !important; text-align:right !important; }
        .tabla-niveles tr > td.ad-total strong { font:700 20px 'Bricolage Grotesque',sans-serif; }
        .tabla-niveles tr > td.ad-total::before { content:none; }
        .tabla-niveles tr > td.ad-total::after { content:'alumnos'; display:block; font-size:10.5px; color:var(--text-muted); }
        .tabla-niveles tr > td.ad-nombre::before { content:none; }
        .tabla-niveles tr > td.ad-clases { order:5; flex-basis:100%; padding:4px 0 0 !important; background:none; }
        .tabla-niveles tr > td.ad-clases::before { content:none; }
        .tabla-niveles .ad-clases .btn { width:100%; justify-content:center; height:40px; font-size:12.5px; }
        .tabla-niveles tfoot tr { margin:18px 0 0; border-color:#cfc9bd; box-shadow:none; }
        .tabla-niveles tfoot tr > td { background:#fff; }
        .tabla-niveles tfoot tr > td.ad-nombre, .tabla-niveles tfoot tr > td.ad-total { background:none; }
        .tabla-niveles tr.ad-vacio > td { order:0; flex-basis:100%; background:none; }

        .tabla-niveles tr.fila-clases { display:block; padding:0; border-top:0; border-radius:0 0 12px 12px; overflow:hidden; }
        .tabla-niveles tr.fila-clases::after { content:none; }
        .tabla-niveles tr.fila-clases > td { display:block; padding:0 !important; border-radius:0; background:#fff; }
        .tabla-niveles tr.fila-clases > td::before { content:none; }
        .detalle-clases { position:static; width:100% !important; padding:14px 12px 12px; }
        .detalle-clases .cl-rejilla { grid-template-columns:repeat(auto-fill,minmax(min(100%,138px),1fr)); gap:8px; }
        .detalle-clases .cl-clase { padding:9px 10px; }
        .detalle-clases .cl-clase-cabeza { flex-wrap:wrap; gap:0 8px; }
        .detalle-clases > div:last-child .btn { flex:1 1 100%; justify-content:center; height:40px; }

        /* ── Resultados: casi pantalla completa y botones para el dedo ── */
        .ru-modal { max-height:94vh !important; max-height:94dvh !important; }
        .ru-head h3 { font-size:16px; white-space:nowrap; }
        .ru-head .ru-count { min-width:0; white-space:nowrap; overflow:hidden; text-overflow:ellipsis; font-size:11.5px; }
        .ru-close { width:44px; height:44px; margin-right:-8px; }
        .ru-body { overscroll-behavior:contain; }
        .ru-barra { flex-direction:column; align-items:stretch; gap:4px; }
        .ru-chips { width:100%; }
        .ru-chip { min-height:36px; }
        .ru-abrir { align-self:flex-end; padding:8px 2px; }
        .ru-resumen { align-items:flex-start !important; }
        .ru-flecha { align-self:center; font-size:16px; }
        .ru-extra { white-space:normal; overflow-wrap:anywhere; }
        .ru-extra .ru-donde { display:block; }
        .ru-extra .ru-sep { display:none; }
        .ru-card { scroll-margin-top:4px; }
        .ru-rows { padding:0 10px 12px; }
        .ru-row { display:grid; grid-template-columns:minmax(0,1fr) auto auto; gap:2px 8px; padding:8px 8px 8px 12px; min-height:56px; }
        .ru-row .ru-label { grid-column:1; width:auto; }
        .ru-row .ru-val { grid-column:1; font-size:14.5px; }
        .ru-row .ru-icon { grid-column:3; grid-row:1 / span 2; align-self:center; display:inline-flex; align-items:center; justify-content:center; width:42px; height:42px; border:1px solid var(--border); border-radius:10px; background:#fff; }
        .ru-row .ru-icon svg { width:18px; height:18px; }
        .ru-row .ru-icon:first-of-type:not(:last-of-type) { grid-column:2; } /* ojo a la izquierda de copiar */
        /* En una lista plegable el colegio ya se ve en el encabezado */
        .ru-plegable .ru-fila-colegio { display:none; }
        .ru-clases { padding:0 12px 12px; }
        .ru-foot { padding:10px; }
        .ru-foot .cred-btns { display:grid; grid-template-columns:1fr 1fr; gap:8px; }
        .ru-foot .cred-btn { min-height:46px; white-space:normal; line-height:1.25; text-align:center; font-size:12.5px; }
        .ru-foot .cred-btn.wa { grid-column:1 / -1; font-size:13.5px; }
        .ru-foot > .btn { min-height:44px; display:inline-flex; align-items:center; justify-content:center; }
        .ru-mas .btn { width:100%; justify-content:center; min-height:44px; }
    }
</style>
