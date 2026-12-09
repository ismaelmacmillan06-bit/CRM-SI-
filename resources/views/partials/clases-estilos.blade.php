{{-- Estilos compartidos para mostrar niveles, materias, grados y grupos (misma línea visual del SIC) --}}
@once
<style>
    /* Lista Nivel · Materia · Grado · Grupo */
    .cl-lista { width:100%; min-width:0; }
    .cl-fila { display:grid; grid-template-columns:104px minmax(0,1fr) minmax(48px,.55fr) minmax(64px,.8fr); gap:8px; align-items:center; padding:5px 0; font-size:13px; }
    .cl-fila + .cl-fila, .cl-titulos + .cl-filas { border-top:1px dashed var(--border); }
    .cl-fila > span { min-width:0; overflow-wrap:anywhere; }
    .cl-fila.cl-titulos { padding:0; font-size:11px; font-weight:600; text-transform:uppercase; letter-spacing:.8px; color:var(--text-muted); }
    .cl-rep { visibility:hidden; }
    /* Los grados de una misma materia van pegados; cada nivel se separa con una raya firme */
    .cl-fila + .cl-fila.cl-sigue { border-top:0; padding-top:0; }
    .cl-fila + .cl-fila.cl-nivel { border-top:1px solid #cfc9bd; margin-top:4px; padding-top:9px; }
    .cl-gruposl { display:flex; flex-wrap:wrap; gap:4px; }

    .cl-fila.cl-oculta { display:none; }
    .cl-abierta .cl-fila.cl-oculta { display:grid; }
    /* Abierta, la lista se desplaza por dentro: la fila nunca crece sin límite */
    .cl-abierta .cl-filas { max-height:290px; overflow-y:auto; scrollbar-width:thin; padding-right:6px; border-bottom:1px solid var(--border); }
    .cl-mas { border:0; background:none; padding:6px 0 0; cursor:pointer; color:var(--accent); font:500 12px 'Inter',sans-serif; }

    .cl-chip { display:inline-flex; align-items:center; gap:5px; padding:3px 10px; border-radius:20px; font-size:11.5px; font-weight:500; background:var(--surface2); border:1px solid var(--border); white-space:nowrap; }

    /* Clases formadas */
    .cl-seccion { margin-bottom:18px; }
    .cl-seccion-titulo { display:flex; align-items:center; gap:8px; margin:0 0 10px; font:600 14px 'Bricolage Grotesque',sans-serif; color:var(--text); flex-wrap:wrap; }
    .cl-seccion-titulo small { font:400 12px 'Inter',sans-serif; color:var(--text-muted); }
    .cl-rejilla { display:grid; grid-template-columns:repeat(auto-fill,minmax(min(100%,210px),1fr)); gap:10px; }
    .cl-clase { display:block; background:var(--surface); border:1px solid var(--border); border-radius:10px; padding:10px 12px; color:var(--text); text-decoration:none; min-width:0; }
    a.cl-clase:hover { background:var(--surface2); color:var(--text); }
    .cl-clase.activa { border-color:var(--accent); box-shadow:inset 0 0 0 1px var(--accent); }
    .cl-clase-cabeza { display:flex; align-items:baseline; justify-content:space-between; gap:8px; }
    .cl-clase-cabeza b { font:600 16px 'Bricolage Grotesque',sans-serif; overflow-wrap:anywhere; }
    .cl-clase-cabeza span { font-size:12px; color:var(--text-muted); white-space:nowrap; }
    .cl-clase ul { list-style:none; margin:8px 0 0; padding:8px 0 0; border-top:1px solid var(--border); display:grid; gap:4px; }
    .cl-clase li { font-size:12px; line-height:1.35; overflow-wrap:anywhere; }
    .cl-clase li em { display:block; font-style:normal; font-size:11px; color:var(--text-muted); }

    @media (max-width:520px) {
        .cl-fila { grid-template-columns:84px minmax(0,1fr) minmax(42px,.6fr) minmax(52px,.7fr); gap:6px; font-size:12.5px; }
        .cl-fila.cl-titulos { font-size:10px; letter-spacing:0; }
        .cl-fila .badge { padding:3px 7px; }
    }
</style>
<script>
    // "Ver todas las clases" de un docente con muchas (también en contenido cargado después)
    document.addEventListener('click', e => {
        const boton = e.target.closest('.cl-mas');
        if (!boton) return;
        const abierta = boton.closest('.cl-lista').classList.toggle('cl-abierta');
        boton.textContent = abierta ? 'Ver menos ▴' : boton.dataset.texto;
        boton.setAttribute('aria-expanded', abierta);
    });
</script>
@endonce
