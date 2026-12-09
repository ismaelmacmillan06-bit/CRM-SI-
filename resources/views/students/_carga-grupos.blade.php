{{--
    Detalle desplegable de una carga masiva. Recibe $grupos: lista de
    ['tono', 'titulo', 'total', 'nota', 'filas' => [['fila','nombre','usuario','detalle' => [...]]]]
--}}
@once
<style>
    .cg-grupo { border-top:1px solid var(--border); }
    .cg-grupo > summary { display:flex; align-items:center; gap:10px; padding:10px 16px; list-style:none; cursor:pointer; font-size:13px; }
    .cg-grupo > summary::-webkit-details-marker { display:none; }
    .cg-grupo > summary:hover { background:var(--surface2); }
    .cg-punto { flex:none; width:9px; height:9px; border-radius:50%; background:#9ca3af; }
    .cg-nuevo .cg-punto { background:#059669; }
    .cg-cambio .cg-punto { background:#d97706; }
    .cg-repetido .cg-punto { background:var(--accent); }
    .cg-titulo { flex:1; min-width:0; }
    .cg-titulo b { font-weight:600; }
    .cg-titulo small { display:block; font-size:11.5px; color:var(--text-muted); }
    .cg-flecha { flex:none; color:var(--text-muted); font-size:12px; transition:transform .15s; }
    .cg-grupo[open] .cg-flecha { transform:rotate(180deg); color:var(--accent); }
    .cg-lista { max-height:290px; overflow-y:auto; overscroll-behavior:contain; scrollbar-width:thin; background:#fff; border-top:1px solid var(--border); }
    .cg-fila { display:grid; grid-template-columns:62px minmax(0,1.1fr) minmax(0,1.1fr) minmax(0,1.6fr); gap:4px 12px; align-items:start; padding:8px 16px; font-size:12.5px; }
    .cg-fila + .cg-fila { border-top:1px dashed var(--border); }
    .cg-fila > span { min-width:0; overflow-wrap:anywhere; }
    .cg-num { color:var(--text-muted); white-space:nowrap; }
    .cg-usuario { font-family:ui-monospace,Consolas,monospace; font-size:12px; }
    .cg-detalle { color:var(--text-muted); }
    .cg-mas { padding:8px 16px; font-size:12px; color:var(--text-muted); border-top:1px dashed var(--border); }
    @media (max-width:700px) {
        .cg-fila { grid-template-columns:minmax(0,1fr) auto; padding:9px 14px; }
        .cg-fila .cg-num { grid-column:2; grid-row:1; }
        .cg-fila .cg-nombre { grid-column:1; grid-row:1; font-weight:600; }
        .cg-fila .cg-usuario, .cg-fila .cg-detalle { grid-column:1 / -1; }
        .cg-grupo > summary { padding:10px 14px; }
    }
</style>
@endonce

@foreach($grupos as $g)
    @continue($g['total'] === 0)
    <details class="cg-grupo cg-{{ $g['tono'] }}">
        <summary>
            <span class="cg-punto" aria-hidden="true"></span>
            <span class="cg-titulo"><b>{{ $g['total'] }} {{ $g['titulo'] }}</b>
                @if(!empty($g['nota']))<small>{{ $g['nota'] }}</small>@endif
            </span>
            <span class="cg-flecha" aria-hidden="true">▾</span>
        </summary>
        <div class="cg-lista">
            @foreach($g['filas'] as $f)
                <div class="cg-fila">
                    <span class="cg-num">Fila {{ $f['fila'] }}</span>
                    <span class="cg-nombre">{{ $f['nombre'] }}</span>
                    <span class="cg-usuario">{{ $f['usuario'] }}</span>
                    <span class="cg-detalle">
                        @foreach($f['detalle'] as $linea)<div>{{ $linea }}</div>@endforeach
                    </span>
                </div>
            @endforeach
            @if($g['total'] > count($g['filas']))
                <div class="cg-mas">Se muestran los primeros {{ count($g['filas']) }} de {{ $g['total'] }}.</div>
            @endif
        </div>
    </details>
@endforeach
