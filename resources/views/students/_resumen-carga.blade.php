{{-- Resultado de la última carga masiva: una línea con los totales y el detalle desplegable. Recibe $carga --}}
@php
    $totales = collect($carga['grupos'])->where('total', '>', 0);
@endphp
<style>
    .rc { margin-bottom:16px; overflow:hidden; }
    .rc-cabeza { display:flex; align-items:center; gap:10px; padding:10px 16px; }
    .rc-datos { flex:1; min-width:0; display:flex; flex-wrap:wrap; align-items:center; gap:6px 10px; }
    .rc-titulo { font-size:13px; font-weight:600; }
    .rc-chip { display:inline-block; padding:2px 10px; border-radius:20px; background:var(--surface2); color:var(--text-muted); font-size:12px; font-weight:500; white-space:nowrap; }
    .rc-chip.nuevo { background:#ecfdf5; color:#047857; }
    .rc-chip.cambio { background:#fffbeb; color:#92400e; }
    .rc-chip.repetido { background:#fff1f0; color:#b31810; }
    .rc-boton { flex:none; border:0; background:none; padding:4px 2px; color:var(--accent); font:500 12.5px 'Inter',sans-serif; cursor:pointer; white-space:nowrap; }
    .rc-cerrar { flex:none; border:0; background:none; width:28px; height:28px; border-radius:7px; color:var(--text-muted); cursor:pointer; }
    .rc-cerrar:hover { background:var(--surface2); color:var(--text); }
    #rc-detalle[hidden] { display:none; }
    @media (max-width:700px) {
        .rc-cabeza { flex-wrap:wrap; padding:10px 14px; }
        .rc-datos { flex-basis:calc(100% - 40px); }
        .rc-cerrar { align-self:flex-start; }
        .rc-boton { order:3; }
    }
</style>
<div class="card rc" id="resumen-carga" role="status">
    <div class="rc-cabeza">
        <div class="rc-datos">
            <span class="rc-titulo">📊 Carga terminada</span>
            @foreach($carga['grupos'] as $g)
                @continue($g['total'] === 0 && !in_array($g['tono'], ['nuevo', 'cambio', 'igual'], true))
                <span class="rc-chip {{ $g['total'] > 0 ? $g['tono'] : '' }}">{{ $g['total'] }} {{ $g['corto'] }}</span>
            @endforeach
        </div>
        @if($totales->isNotEmpty())
            <button type="button" class="rc-boton" id="rc-ver" aria-expanded="false" aria-controls="rc-detalle">Ver detalle ▾</button>
        @endif
        <button type="button" class="rc-cerrar" id="rc-cerrar" aria-label="Cerrar">✕</button>
    </div>
    <div id="rc-detalle" hidden>
        @include('students._carga-grupos', ['grupos' => $carga['grupos']])
    </div>
</div>
<script>
    document.getElementById('rc-ver')?.addEventListener('click', e => {
        const detalle = document.getElementById('rc-detalle');
        detalle.hidden = !detalle.hidden;
        e.currentTarget.setAttribute('aria-expanded', String(!detalle.hidden));
        e.currentTarget.textContent = detalle.hidden ? 'Ver detalle ▾' : 'Ocultar ▴';
    });
    document.getElementById('rc-cerrar').addEventListener('click', () => document.getElementById('resumen-carga').remove());
</script>
