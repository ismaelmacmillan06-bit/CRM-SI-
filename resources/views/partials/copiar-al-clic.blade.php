{{--
    Usuario o contraseña que se copian con un clic. Uso:
    <div class="sic-copia" role="button" tabindex="0" data-copiar="VALOR" data-que="Usuario" title="Clic para copiar el usuario">
        <span class="sic-copia-valor">VALOR</span>
        <span class="sic-copia-ico">[svg .ico-copiar][svg .ico-listo]<span class="sic-copia-txt"></span></span>
    </div>
    Funciona también en filas cargadas por AJAX. Necesita partials.compartir-credenciales (SicCred.copiar / aviso).
--}}
@once
<style>
    .sic-copia { flex:1 1 auto; min-width:0; display:flex; align-items:center; gap:6px; min-height:36px; padding:0 8px 0 11px; border:1px solid var(--border); border-radius:8px; background:#fff; cursor:pointer; transition:border-color .15s, box-shadow .15s, background .15s; }
    .sic-copia-valor { flex:1 1 auto; min-width:0; overflow:hidden; text-overflow:ellipsis; white-space:nowrap; overflow-wrap:normal; font:12.5px/1.35 ui-monospace,Consolas,monospace; color:var(--text); }
    .sic-copia .dc-oculta, .sic-copia .pwd-dots { letter-spacing:1px; color:var(--text-muted); }
    .sic-copia-ico { flex:none; display:inline-flex; align-items:center; gap:4px; color:var(--text-muted); font:500 11.5px 'Inter',sans-serif; transition:color .15s; }
    .sic-copia-ico svg { flex:none; }
    .sic-copia-ico .ico-listo, .sic-copia.ok .ico-copiar { display:none; }
    .sic-copia.ok .ico-listo { display:block; }
    /* La etiqueta flota sobre el chip: así no cambia su ancho ni mueve la tabla al pasar el mouse */
    .sic-copia { position:relative; }
    .sic-copia-ico { position:static; }
    .sic-copia-txt { display:none; position:absolute; right:30px; top:50%; transform:translateY(-50%); padding:2px 6px; border-radius:6px; background:#fffaf9; pointer-events:none; }
    .sic-copia:hover, .sic-copia:focus-visible { border-color:var(--accent); background:#fffaf9; outline:0; }
    .sic-copia:hover .sic-copia-ico, .sic-copia:focus-visible .sic-copia-ico { color:var(--accent); }
    .sic-copia:hover .sic-copia-txt, .sic-copia:focus-visible .sic-copia-txt { display:inline; }
    .sic-copia:hover .sic-copia-txt::after, .sic-copia:focus-visible .sic-copia-txt::after { content:'Copiar'; }
    .sic-copia:active { background:#fdeceb; }
    .sic-copia.ok, .sic-copia.ok:hover { border-color:#16a34a; background:#f0fdf4; }
    .sic-copia.ok .sic-copia-ico { color:#16a34a; }
    .sic-copia.ok .sic-copia-txt { display:inline; background:#f0fdf4; }
    .sic-copia.ok .sic-copia-txt::after, .sic-copia.ok:hover .sic-copia-txt::after { content:'Copiado'; }
    @media (hover:none) { .sic-copia-ico { color:var(--accent); } }
</style>
<script>
    (function () {
        // Un clic en el usuario o la contraseña (aunque esté oculta) copia el valor real
        document.addEventListener('click', async e => {
            const caja = e.target.closest('.sic-copia');
            if (!caja) return;
            const ok = await SicCred.copiar(caja.dataset.copiar);
            SicCred.aviso(ok ? caja.dataset.que + (caja.dataset.que === 'Contraseña' ? ' copiada ✓' : ' copiado ✓') : 'No se pudo copiar.');
            if (!ok) return;
            caja.classList.add('ok');
            setTimeout(() => caja.classList.remove('ok'), 1500);
        });
        document.addEventListener('keydown', e => {
            const caja = e.target.closest && e.target.closest('.sic-copia');
            if (caja && (e.key === 'Enter' || e.key === ' ')) { e.preventDefault(); caja.click(); }
        });
    })();
</script>
@endonce
