@extends('layouts.app')

@section('title', 'Seguimiento · ' . $nombre)

@section('content')
@php
    $tieneAcciones = $tieneAcciones ?? (($totalAcciones ?? 0) > 0);
    $esPanelConActividad = in_array($slug, ['frances', 'red-roo-reads', 'equipamiento'], true);
    $tieneFormatos = in_array('formatos', $categoriasRecursos ?? [], true);
    $tieneManuales = in_array('manuales', $categoriasRecursos ?? [], true);
@endphp
<div style="margin-bottom:24px">
    <h1 style="font-family:'Bricolage Grotesque',sans-serif; font-size:24px; font-weight:700; margin:0">
        {{ $icono }} Seguimiento {{ $nombre }}
    </h1>
</div>

@unless($servicioLigado)
<div style="background:#fef3c7; border:1px solid #fde68a; color:#92400e; padding:12px 16px;
            border-radius:8px; margin-bottom:20px; font-size:13.5px">
    ⚠️ Ningún servicio está ligado a {{ $nombre }}.
    @role('admin')
        Elígelo en el campo <strong>Gestor de plataformas</strong> de
        <a href="{{ route('configuracion.servicios.index') }}" style="color:#92400e; text-decoration:underline">Configuración → Servicios</a>.
    @else
        Pide a un administrador que lo configure.
    @endrole
</div>
@endunless

{{-- Cards --}}
<div style="display:flex; gap:12px; flex-wrap:wrap; margin-bottom:20px">
    <div @if($esPanelConActividad) data-seg-card-vista="tabla" role="button" tabindex="0" title="Ver tabla de colegios" @endif
         style="background:#f8fafc; border:1.5px solid #e2e8f0; border-radius:12px; padding:14px 20px;
                display:flex; align-items:center; gap:12px; min-width:200px; flex:1; max-width:280px; {{ $esPanelConActividad ? 'cursor:pointer; transition:box-shadow .15s, transform .15s;' : '' }}">
        <span style="font-size:26px; line-height:1">🏫</span>
        <div>
            <div style="font-size:22px; font-weight:800; color:#0d1117; line-height:1">{{ $filas->count() }}</div>
            <div style="font-size:12px; font-weight:600; color:#64748b; margin-top:2px">Colegios</div>
        </div>
    </div>
    @if($tieneAcciones)
    <div style="background:#f0fdf4; border:1.5px solid #bbf7d0; border-radius:12px; padding:14px 20px;
                display:flex; align-items:center; gap:12px; min-width:200px; flex:1; max-width:280px">
        <span style="font-size:26px; line-height:1">✅</span>
        <div>
            <div style="font-size:22px; font-weight:800; color:#16a34a; line-height:1">{{ $completos }}</div>
            <div style="font-size:12px; font-weight:600; color:#16a34a; opacity:.85; margin-top:2px">Implementación completa</div>
        </div>
    </div>
    @endif
    {{-- Tickets y sesiones registrados con el producto (Tickets/Sesiones → Producto) --}}
    <div @if($esPanelConActividad) data-seg-card-vista="tickets" role="button" tabindex="0" @endif
         title="{{ $esPanelConActividad ? 'Ver tickets con producto ' . $nombre : 'Tickets de estos colegios con el producto ' . $nombre }}"
         style="background:#f5f3ff; border:1.5px solid #ddd6fe; border-radius:12px; padding:14px 20px;
                display:flex; align-items:center; gap:12px; min-width:200px; flex:1; max-width:280px; {{ $esPanelConActividad ? 'cursor:pointer; transition:box-shadow .15s, transform .15s;' : '' }}">
        <span style="font-size:26px; line-height:1">🎫</span>
        <div>
            <div style="font-size:22px; font-weight:800; color:#7c3aed; line-height:1">{{ $tickets['total'] }}</div>
            <div style="font-size:12px; font-weight:600; color:#7c3aed; opacity:.85; margin-top:2px">Tickets {{ $nombre }}</div>
            <div style="font-size:11.5px; color:var(--text-muted); margin-top:2px">{{ $tickets['abiertos'] }} abiertos · {{ $tickets['cerrados'] }} cerrados</div>
        </div>
    </div>
    <div @if($esPanelConActividad) data-seg-card-vista="sesiones" role="button" tabindex="0" @endif
         title="{{ $esPanelConActividad ? 'Ver sesiones con producto ' . $nombre : 'Sesiones de estos colegios con el producto ' . $nombre }}"
         style="background:#ecfeff; border:1.5px solid #a5f3fc; border-radius:12px; padding:14px 20px;
                display:flex; align-items:center; gap:12px; min-width:200px; flex:1; max-width:280px; {{ $esPanelConActividad ? 'cursor:pointer; transition:box-shadow .15s, transform .15s;' : '' }}">
        <span style="font-size:26px; line-height:1">📅</span>
        <div>
            <div style="font-size:22px; font-weight:800; color:#0891b2; line-height:1">{{ $sesiones['total'] }}</div>
            <div style="font-size:12px; font-weight:600; color:#0891b2; opacity:.85; margin-top:2px">Sesiones {{ $nombre }}</div>
            <div style="font-size:11.5px; color:var(--text-muted); margin-top:2px">{{ $sesiones['realizadas'] }} realizadas · {{ $sesiones['pendientes'] }} pendientes</div>
        </div>
    </div>
</div>

{{-- Una card chica por acción de arranque (sale del catálogo: si agregan o editan acciones, se actualiza sola) --}}
@if($tieneAcciones && ($porAccion ?? collect())->isNotEmpty())
<style>
    .acc-panel { background:var(--surface); border:1.5px solid var(--border); border-radius:12px; margin-bottom:20px; }
    .acc-panel > summary { list-style:none; cursor:pointer; padding:12px 16px; display:flex; align-items:center; gap:10px; flex-wrap:wrap; user-select:none; }
    .acc-panel > summary::-webkit-details-marker { display:none; }
    .acc-panel > summary:hover { background:var(--surface2); border-radius:12px; }
    .acc-panel-flecha { margin-left:auto; font-size:12px; color:var(--text-muted); transition:transform .2s; }
    .acc-panel[open] .acc-panel-flecha { transform:rotate(180deg); }
    .acc-panel-chip { font-size:11.5px; font-weight:600; padding:2px 9px; border-radius:99px; background:rgba(240,138,36,.14); color:#c2610c; }
    .acc-cards { display:grid; grid-template-columns:repeat(auto-fill, minmax(180px, 1fr)); gap:10px; padding:4px 16px 16px; }
    .acc-card { background:var(--surface); border:1.5px solid var(--border); border-radius:10px; padding:10px 12px;
                display:flex; flex-direction:column; gap:6px; min-width:0; }
    .acc-card.con-colegios { border-color:rgba(240,138,36,.45); background:rgba(240,138,36,.06); }
    .acc-card-top { display:flex; align-items:center; justify-content:space-between; gap:8px; }
    .acc-card-num { font-size:10.5px; font-weight:700; color:var(--text-muted); letter-spacing:.04em; }
    .acc-card-total { font-size:20px; font-weight:800; line-height:1; color:var(--text-muted); }
    .acc-card.con-colegios .acc-card-total { color:#c2610c; }
    .acc-card-etiqueta { font-size:12px; font-weight:600; color:var(--text); line-height:1.3;
                         display:-webkit-box; -webkit-line-clamp:2; -webkit-box-orient:vertical; overflow:hidden; }
    .acc-card-ojo { border:1px solid var(--border); background:var(--surface2); border-radius:7px; cursor:pointer;
                    width:30px; height:26px; display:inline-flex; align-items:center; justify-content:center; font-size:14px; flex-shrink:0; }
    .acc-card-ojo:hover { background:#f08a24; border-color:#f08a24; }
    .acc-card-ojo:disabled { opacity:.4; cursor:default; background:var(--surface2); border-color:var(--border); }
    #acc-modal { display:none; position:fixed; inset:0; z-index:9000; background:rgba(0,0,0,.5);
                 align-items:center; justify-content:center; padding:16px; }
    #acc-modal .acc-modal-caja { background:var(--surface); border-radius:14px; width:100%; max-width:620px; max-height:85vh;
                                 display:flex; flex-direction:column; box-shadow:0 20px 60px rgba(0,0,0,.3); }
    .acc-modal-head { padding:16px 20px; border-bottom:1px solid var(--border); display:flex; justify-content:space-between; gap:12px; align-items:flex-start; }
    .acc-modal-body { padding:8px 20px 16px; overflow-y:auto; }
    .acc-fila { display:flex; align-items:center; justify-content:space-between; gap:12px; padding:10px 0; border-bottom:1px solid var(--border); }
    .acc-fila:last-child { border-bottom:none; }
</style>
@php $enProceso = $porAccion->sum(fn ($a) => $a['filas']->count()); @endphp
<details class="acc-panel" id="acc-panel">
    <summary>
        <span style="font-size:18px">🚀</span>
        <span style="font-weight:700; font-size:14px">Colegios por acción de arranque</span>
        <span class="acc-panel-chip">{{ $porAccion->count() }} acciones</span>
        <span class="acc-panel-chip">{{ $enProceso }} {{ $enProceso === 1 ? 'colegio' : 'colegios' }} en proceso</span>
        <span class="acc-panel-flecha" aria-hidden="true">▼</span>
    </summary>
<div class="acc-cards">
    @foreach($porAccion as $i => $acc)
        @php $n = $acc['filas']->count(); @endphp
        <div class="acc-card {{ $n ? 'con-colegios' : '' }}" title="{{ $acc['etiqueta'] }}">
            <div class="acc-card-top">
                <span class="acc-card-num">ACCIÓN {{ $i + 1 }}</span>
                <button type="button" class="acc-card-ojo" data-acc-ver="{{ $acc['clave'] }}" @disabled(!$n)
                        title="Ver colegios en esta acción" aria-label="Ver colegios en {{ $acc['etiqueta'] }}">👁</button>
            </div>
            <div style="display:flex; align-items:baseline; gap:8px">
                <span class="acc-card-total">{{ $n }}</span>
                <span style="font-size:11px; color:var(--text-muted)">{{ $n === 1 ? 'colegio' : 'colegios' }}</span>
            </div>
            <div class="acc-card-etiqueta">{{ $acc['etiqueta'] }}</div>
        </div>
    @endforeach
</div>
</details>

{{-- Detalle por acción --}}
@foreach($porAccion as $i => $acc)
    @continue($acc['filas']->isEmpty())
    <template id="acc-detalle-{{ $acc['clave'] }}">
        <div data-titulo="Acción {{ $i + 1 }}: {{ $acc['etiqueta'] }}"></div>
        @foreach($acc['filas'] as $f)
            <div class="acc-fila">
                <div style="min-width:0">
                    <div style="font-weight:700; font-size:14px">{{ $f['colegio']->name }}</div>
                    <div style="font-size:12px; color:var(--text-muted)">
                        {{ $f['colegio']->state ?? $f['colegio']->city ?? '—' }} · 👤 {{ $f['consultor'] ?? 'Sin asignar' }}
                        · {{ $f['hechas'] }}/{{ $f['total'] }} ({{ $f['pct'] }}%)
                    </div>
                    @if(!empty($f['niveles']) && $f['siguiente'])
                        <div style="font-size:12px; color:#c2610c; margin-top:2px">{{ $f['siguiente'] }}</div>
                    @endif
                </div>
                <a href="{{ route('seguimiento.colegio', [$slug, $f['colegio']]) }}"
                   class="btn btn-sm {{ $f['gestionable'] ? 'btn-primary' : 'btn-secondary' }}"
                   style="white-space:nowrap;{{ $f['gestionable'] ? ' background:#1f9d55; border-color:#1f9d55; color:#fff; font-weight:600;' : '' }}">
                    {{ $f['gestionable'] ? 'Gestionar' : 'Ver' }} →
                </a>
            </div>
        @endforeach
    </template>
@endforeach

<div id="acc-modal" role="dialog" aria-modal="true" aria-labelledby="acc-modal-titulo">
    <div class="acc-modal-caja">
        <div class="acc-modal-head">
            <div>
                <div style="font-size:11px; font-weight:700; color:var(--text-muted); letter-spacing:.04em">COLEGIOS EN ESTA ACCIÓN · {{ mb_strtoupper($nombre) }}</div>
                <div id="acc-modal-titulo" style="font-family:'Bricolage Grotesque',sans-serif; font-size:17px; font-weight:700; margin-top:4px"></div>
            </div>
            <button type="button" class="btn btn-secondary btn-sm" data-acc-cerrar aria-label="Cerrar">✕</button>
        </div>
        <div class="acc-modal-body" id="acc-modal-body"></div>
    </div>
</div>
<script>
(function () {
    // Recordar si el panel quedó abierto o cerrado
    var panel = document.getElementById('acc-panel');
    var clave = 'sic-acc-panel-{{ $slug }}';
    try { if (localStorage.getItem(clave) === '1') panel.open = true; } catch (e) {}
    panel.addEventListener('toggle', function () { try { localStorage.setItem(clave, panel.open ? '1' : '0'); } catch (e) {} });

    var modal = document.getElementById('acc-modal');
    var body  = document.getElementById('acc-modal-body');
    var titulo = document.getElementById('acc-modal-titulo');
    function cerrar() { modal.style.display = 'none'; body.innerHTML = ''; }
    document.querySelectorAll('[data-acc-ver]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var tpl = document.getElementById('acc-detalle-' + btn.getAttribute('data-acc-ver'));
            if (!tpl) return;
            var frag = tpl.content.cloneNode(true);
            var cab = frag.querySelector('[data-titulo]');
            titulo.textContent = cab ? cab.getAttribute('data-titulo') : '';
            if (cab) cab.remove();
            body.innerHTML = '';
            body.appendChild(frag);
            modal.style.display = 'flex';
        });
    });
    modal.addEventListener('click', function (e) { if (e.target === modal || e.target.closest('[data-acc-cerrar]')) cerrar(); });
    document.addEventListener('keydown', function (e) { if (e.key === 'Escape' && modal.style.display === 'flex') cerrar(); });
})();
</script>
@endif

@if($slug === 'global-educa' || $esPanelConActividad)
<style>
    .ge-vistas { display:inline-flex; background:var(--surface2); border-radius:10px; padding:4px; gap:4px; margin-bottom:16px; flex-wrap:wrap; }
    .ge-vista-btn { border:none; background:none; font:inherit; font-size:13.5px; font-weight:600; color:var(--text-muted);
                    padding:7px 16px; border-radius:7px; cursor:pointer; display:inline-flex; align-items:center; gap:7px; }
    .ge-vista-btn.activa { background:#fff; color:var(--text); box-shadow:0 1px 3px rgba(0,0,0,.1); }
    .ge-tab-count { font-size:11px; font-weight:700; padding:1px 7px; border-radius:99px; background:rgba(24,19,17,.08); color:var(--text-muted); }
    .ge-vista-btn.activa .ge-tab-count { background:var(--accent); color:#fff; }
    [data-seg-card-vista]:hover { box-shadow:0 4px 14px rgba(0,0,0,.07); transform:translateY(-1px); }
</style>
@endif

@if($slug === 'global-educa')
<div class="ge-vistas" role="tablist">
    <button type="button" class="ge-vista-btn activa" data-ge-vista="tabla" role="tab">📋 Tabla</button>
    <button type="button" class="ge-vista-btn" data-ge-vista="formatos" role="tab">
        📄 Formatos <span class="ge-tab-count">{{ ($formatos ?? collect())->count() }}</span>
        @if(!empty($sectionNovedades['highlight_tabs']['formatos']))<span class="nav-dot" style="margin-left:2px"></span>@endif
    </button>
    <button type="button" class="ge-vista-btn" data-ge-vista="manuales" role="tab">
        📘 Manuales <span class="ge-tab-count">{{ ($manuales ?? collect())->count() }}</span>
        @if(!empty($sectionNovedades['highlight_tabs']['manuales']))<span class="nav-dot" style="margin-left:2px"></span>@endif
    </button>
</div>
@elseif($esPanelConActividad)
<div class="ge-vistas" role="tablist">
    <button type="button" class="ge-vista-btn activa" data-seg-vista="tabla" role="tab">📋 Tabla</button>
    <button type="button" class="ge-vista-btn" data-seg-vista="tickets" role="tab">
        🎫 Tickets <span class="ge-tab-count">{{ ($ticketsLista ?? collect())->count() }}</span>
    </button>
    <button type="button" class="ge-vista-btn" data-seg-vista="sesiones" role="tab">
        📅 Sesiones <span class="ge-tab-count">{{ ($sesionesLista ?? collect())->count() }}</span>
    </button>
    @if($tieneFormatos)
    <button type="button" class="ge-vista-btn" data-seg-vista="formatos" role="tab">
        📄 Formatos <span class="ge-tab-count">{{ ($formatos ?? collect())->count() }}</span>
        @if(!empty($sectionNovedades['highlight_tabs']['formatos']))<span class="nav-dot" style="margin-left:2px"></span>@endif
    </button>
    @endif
    @if($tieneManuales)
    <button type="button" class="ge-vista-btn" data-seg-vista="manuales" role="tab">
        📘 Manuales <span class="ge-tab-count">{{ ($manuales ?? collect())->count() }}</span>
        @if(!empty($sectionNovedades['highlight_tabs']['manuales']))<span class="nav-dot" style="margin-left:2px"></span>@endif
    </button>
    @endif
</div>
@endif

<div id="ge-vista-tabla">
@unless($tieneAcciones)
<div style="background:#eff6ff; border:1px solid #bfdbfe; color:#1e40af; padding:12px 16px;
            border-radius:10px; margin-bottom:14px; font-size:13.5px; display:flex; align-items:center; justify-content:space-between; gap:12px; flex-wrap:wrap">
    <span>
        ℹ️ Las acciones de arranque de <strong>{{ $nombre }}</strong> aún no están disponibles. Por ahora puedes consultar los colegios, tickets, sesiones, formatos y manuales.
    </span>
    @if($puedeConfigurar)
        <button type="button" class="btn btn-primary btn-sm" onclick="window.abrirCatalogoSeguimiento('{{ $slug }}')">
            ⚙️ Configurar acciones de arranque
        </button>
    @endif
</div>
@endunless
<div class="card">
    <div class="card-header" style="gap:12px; flex-wrap:wrap">
        <span class="card-title">🏫 Colegios con {{ $nombre }}</span>
        <div style="display:flex; gap:8px; flex-wrap:wrap; flex:1; justify-content:flex-end">
            @php
                $conAlcance = auth()->user()->hasRole('consultor_digital')
                    && in_array($slug, \App\Helpers\AccesoColegios::plataformasResponsable(auth()->user()), true);
            @endphp
            @if($conAlcance && $filas->isNotEmpty())
                <select id="seg-alcance" class="form-control" style="max-width:190px" aria-label="Qué colegios mostrar">
                    <option value="mios">🏫 Mis colegios</option>
                    <option value="todos">🌐 Todos (responsable)</option>
                </select>
            @endif
            @if($filas->isNotEmpty())
                <input type="search" id="buscador-colegios" class="form-control" autocomplete="off"
                       placeholder="🔍 Buscar colegio..." style="flex:1 1 200px; max-width:260px">
            @endif
            @if($puedeConfigurar)
        <button type="button" class="btn btn-secondary btn-sm" onclick="window.abrirCatalogoSeguimiento()" style="display:inline-flex; align-items:center; gap:7px;">
            ⚙️ Personalizar acciones
            <span data-btn-seg-count="{{ $slug }}" style="font-size:11px; font-weight:700; padding:1px 7px; border-radius:999px; background:rgba(24,19,17,.08); color:var(--text);">{{ $totalAcciones ?? 0 }}</span>
        </button>
    @endif
    <a href="{{ route('seguimiento.excel', $slug) }}" class="btn btn-generar-reporte" onclick="generarReporteExcel(event, this.href)">📊 Generar Reporte</a>
    @include('partials.generar-reporte')
        </div>
    </div>
    <style>
        .seg-acciones { display:inline-flex; align-items:center; gap:6px; flex-wrap:nowrap; justify-content:flex-end; }
        .seg-icono { position:relative; display:inline-flex; align-items:center; justify-content:center; width:34px; height:34px; flex:none;
                     border:1px solid var(--border); border-radius:9px; background:var(--surface); font-size:15px; line-height:1;
                     text-decoration:none; cursor:pointer; transition:background .15s, border-color .15s, transform .15s; }
        .seg-icono:hover { background:var(--surface2); border-color:#cfc9bd; transform:translateY(-1px); }
        .seg-icono:focus-visible { outline:2px solid var(--accent); outline-offset:2px; }
        /* Nombre del atajo al pasar el mouse o con teclado */
        .seg-icono::after { content:attr(data-tip); position:absolute; bottom:calc(100% + 7px); left:50%; transform:translate(-50%, 4px);
                            padding:4px 8px; border-radius:6px; background:#1c1917; color:#fff; font:500 11.5px 'Inter',sans-serif;
                            white-space:nowrap; opacity:0; pointer-events:none; transition:opacity .15s, transform .15s; z-index:5; }
        .seg-icono:hover::after, .seg-icono:focus-visible::after { opacity:1; transform:translate(-50%, 0); }
    </style>
    <div style="overflow-x:auto">
    <table class="table">
        <thead>
            <tr>
                <th>Colegio</th>
                <th>Consultor digital</th>
                <th>Niveles</th>
                @if($tieneAcciones)
                    <th style="min-width:180px">Avance</th>
                    <th>Siguiente acción</th>
                @endif
                <th></th>
            </tr>
        </thead>
        <tbody id="tabla-colegios">
            @forelse($filas as $fila)
            <tr data-nombre="{{ mb_strtolower($fila['colegio']->name . ' ' . $fila['colegio']->nexus_id) }}" data-mio="{{ $fila['esMio'] ? 1 : 0 }}">
                <td>
                    <strong>{{ $fila['colegio']->name }}</strong>
                    @if($conAlcance && $fila['esMio'])<span class="badge badge-success" style="font-size:10.5px">🏫 Mío</span>@endif
                    <div style="font-size:12px; color:var(--text-muted)">{{ $fila['colegio']->state ?? $fila['colegio']->city ?? '—' }}</div>
                </td>
                <td style="font-size:13px">{{ $fila['consultor'] ?? 'Sin asignar' }}</td>
                <td>
                    <div style="display:flex; flex-wrap:wrap; gap:4px; min-width:190px; max-width:250px">
                        @if(!empty($fila['niveles']))
                            @forelse($fila['niveles'] as $nr)
                                <span class="badge {{ $nr['completo'] ? 'badge-success' : 'badge-info' }}">
                                    {{ $nr['nivel']->name }} {{ $nr['hechas'] }}/{{ $nr['total'] }}
                                </span>
                            @empty
                                <span style="color:var(--text-muted)">Sin niveles</span>
                            @endforelse
                        @else
                            @forelse($fila['colegio']->levels as $nivel)
                                <span class="badge badge-info">{{ $nivel->name }}</span>
                            @empty
                                <span style="color:var(--text-muted)">—</span>
                            @endforelse
                        @endif
                    </div>
                </td>
                @if($tieneAcciones)
                <td>
                    <div style="display:flex; justify-content:space-between; font-size:12px; color:var(--text-muted); margin-bottom:4px">
                        <span>{{ $fila['hechas'] }}/{{ $fila['total'] ?? $totalAcciones }}</span>
                        <span>{{ $fila['pct'] }}%</span>
                    </div>
                    <div style="background:var(--surface2); border-radius:20px; height:7px; overflow:hidden">
                        <div style="height:100%; width:{{ $fila['pct'] }}%; border-radius:20px;
                                    background:{{ $fila['completo'] ? 'var(--success)' : 'var(--accent)' }}"></div>
                    </div>
                </td>
                <td style="font-size:13px">
                    {{-- Siguiente acción resaltada: naranja mientras falta, verde al 100% --}}
                    @if($fila['completo'])
                        <span style="display:inline-block; padding:5px 10px; border-radius:8px; font-weight:600;
                                     background:rgba(34,160,90,.14); color:#1b8a4c; border:1px solid rgba(34,160,90,.35)">
                            ✓ Implementación completa
                        </span>
                    @elseif($fila['siguiente'])
                        <span style="display:inline-block; padding:5px 10px; border-radius:8px; font-weight:600;
                                     background:rgba(245,130,32,.14); color:#c2610c; border:1px solid rgba(245,130,32,.4)">
                            {{ $fila['siguiente'] }}
                        </span>
                    @endif
                </td>
                @endif
                <td style="text-align:right">
                    {{-- Atajos solo con ícono (el nombre sale al pasar el mouse) + la acción principal con texto --}}
                    <div class="seg-acciones">
                        @if($slug === 'global-educa')
                        @php $resFormato = $resumenFormato[$fila['colegio']->id] ?? []; @endphp
                        <a href="{{ route('schools.formato-entrega', $fila['colegio']) }}"
                           class="seg-icono"
                           aria-label="Formato entrega de {{ $fila['colegio']->name }}" data-tip="Formato de entrega"
                           data-formato-entrega
                           data-school-name="{{ $fila['colegio']->name }}"
                           data-modal-title="Formato de entrega Global Educa"
                           data-modal-badge="🌐 Exclusivo para colegios Global Educa"
                           data-logo-url="{{ asset('images/logo-global-educa.png') }}"
                           data-accesos-url="{{ route('schools.formato-entrega.accesos', $fila['colegio']) }}"
                           data-student-review-count="{{ $resFormato['studentReviewCount'] ?? 0 }}"
                           data-student-class-count="{{ $resFormato['studentClassCount'] ?? 0 }}"
                           data-teacher-review-count="{{ $resFormato['teacherReviewCount'] ?? 0 }}"
                           data-teacher-class-count="{{ $resFormato['teacherClassCount'] ?? 0 }}"
                           data-student-count="{{ $resFormato['studentCount'] ?? 0 }}"
                           data-teacher-count="{{ $resFormato['teacherCount'] ?? 0 }}"
                           >
                            🌐
                        </a>
                        @elseif($slug === 'frances')
                        @php $resFormato = $resumenFormato[$fila['colegio']->id] ?? []; @endphp
                        <a href="{{ route('schools.formato-entrega', ['school' => $fila['colegio'], 'plataforma' => 'frances']) }}"
                           class="seg-icono"
                           aria-label="Formato entrega de {{ $fila['colegio']->name }}" data-tip="Formato de entrega"
                           data-formato-entrega
                           data-school-name="{{ $fila['colegio']->name }}"
                           data-modal-title="Formato de entrega Espace Virtuel"
                           data-modal-badge="🗼 Exclusivo para colegios con Francés"
                           data-logo-url="{{ asset('images/logo-espace-virtuel.png') }}"
                           data-accesos-url="{{ route('schools.formato-entrega.accesos', ['school' => $fila['colegio'], 'plataforma' => 'frances']) }}"
                           data-pdf-suffix=" Espace Virtuel"
                           data-sin-genero="1"
                           data-student-review-count="{{ $resFormato['studentReviewCount'] ?? 0 }}"
                           data-student-class-count="{{ $resFormato['studentClassCount'] ?? 0 }}"
                           data-teacher-review-count="{{ $resFormato['teacherReviewCount'] ?? 0 }}"
                           data-teacher-class-count="{{ $resFormato['teacherClassCount'] ?? 0 }}"
                           data-student-count="{{ $resFormato['studentCount'] ?? 0 }}"
                           data-teacher-count="{{ $resFormato['teacherCount'] ?? 0 }}"
                           >
                            🗼
                        </a>
                        @endif
                        <a href="{{ route('schools.tickets.index', ['school' => $fila['colegio'], 'producto' => $nombre]) }}" class="seg-icono"
                           aria-label="Tickets de {{ $fila['colegio']->name }}" data-tip="Tickets">🎫</a>
                        <a href="{{ route('schools.visits.index', ['school' => $fila['colegio'], 'producto' => $nombre]) }}" class="seg-icono"
                           aria-label="Sesiones de {{ $fila['colegio']->name }}" data-tip="Sesiones">📅</a>
                        @if($tieneAcciones)
                            <a href="{{ route('seguimiento.colegio', [$slug, $fila['colegio']]) }}" class="btn {{ $fila['gestionable'] ? 'btn-primary' : 'btn-secondary' }} btn-sm"
                               style="white-space:nowrap;{{ $fila['gestionable'] ? ' background:#1f9d55; border-color:#1f9d55; color:#fff; font-weight:600;' : '' }}">{{ $fila['gestionable'] ? 'Gestionar' : 'Ver' }} →</a>
                        @else
                            <a href="{{ route('schools.show', $fila['colegio']) }}" class="btn btn-secondary btn-sm"
                               style="white-space:nowrap">Ver colegio →</a>
                        @endif
                    </div>
                </td>
            </tr>
            @empty
            <tr>
                <td colspan="{{ $tieneAcciones ? 6 : 4 }}" style="text-align:center; color:var(--text-muted); padding:40px">
                    No hay colegios con {{ $nombre }}. Márcalo en <strong>Servicios adicionales</strong> al editar un colegio.
                </td>
            </tr>
            @endforelse
        </tbody>
    </table>
    </div>
</div>
</div>

@if($slug === 'global-educa')
<div id="ge-vista-formatos" style="display:none">
    @include('seguimiento.partials._recursos_section', [
        'recursos' => $formatos ?? collect(),
        'categoria' => 'formatos',
        'iconoCategoria' => '📄',
        'nombre' => $nombre,
    ])
</div>

<div id="ge-vista-manuales" style="display:none">
    @include('seguimiento.partials._recursos_section', [
        'recursos' => $manuales ?? collect(),
        'categoria' => 'manuales',
        'iconoCategoria' => '📘',
        'nombre' => $nombre,
    ])
</div>
@endif

@if($slug === 'global-educa')
@include('seguimiento.partials._recursos_modals', ['slug' => $slug, 'categoriaDefault' => 'formatos'])
<script>
(function () {
    const validas = ['tabla', 'formatos', 'manuales'];
    function cambiarGeVista(v) {
        if (!validas.includes(v)) v = 'tabla';
        document.getElementById('ge-vista-tabla').style.display = v === 'tabla' ? '' : 'none';
        document.getElementById('ge-vista-formatos').style.display = v === 'formatos' ? '' : 'none';
        document.getElementById('ge-vista-manuales').style.display = v === 'manuales' ? '' : 'none';
        document.querySelectorAll('.ge-vista-btn').forEach(b => b.classList.toggle('activa', b.dataset.geVista === v));
    }
    document.querySelectorAll('.ge-vista-btn').forEach(b => b.addEventListener('click', () => cambiarGeVista(b.dataset.geVista)));

    const tabFlash = @json(session('tab'));
    const tieneErrorRecurso = @json($errors->has('titulo') || $errors->has('archivo') || $errors->has('audiencia'));
    const oldCat = @json(old('categoria', 'formatos'));
    if (tabFlash && validas.includes(tabFlash)) {
        cambiarGeVista(tabFlash);
    } else if (tieneErrorRecurso && validas.includes(oldCat)) {
        cambiarGeVista(oldCat);
    }
})();
</script>
@include('partials.formato-entrega-modal', ['schoolName' => ''])
<script src="{{ asset('js/accesos-pdf.js') }}" defer></script>
<script src="{{ asset('js/formato-entrega.js') }}" defer
    data-logo-url="{{ asset('images/logo-global-educa.png') }}"></script>
@elseif($esPanelConActividad)
<div id="seg-vista-tickets" style="display:none">
    <div class="card">
        <div class="card-header" style="gap:12px; flex-wrap:wrap">
            <span class="card-title">🎫 Tickets con producto {{ $nombre }}</span>
            <div style="display:flex; gap:8px; flex-wrap:wrap; flex:1; justify-content:flex-end; align-items:center">
                @if(($ticketsLista ?? collect())->isNotEmpty())
                    <input type="search" id="buscador-tickets-seg" class="form-control" autocomplete="off"
                           placeholder="🔍 Buscar colegio, título o consultor..." style="flex:1 1 200px; max-width:260px">
                    <select id="filtro-status-tickets-seg" class="form-control" style="width:auto; font-size:13px">
                        <option value="">Todos los estatus</option>
                        <option value="open">Abierto</option>
                        <option value="in_progress">En progreso</option>
                        <option value="closed">Cerrado</option>
                    </select>
                @endif
                <span style="font-size:13px; color:var(--text-muted); white-space:nowrap">
                    <span id="contador-tickets-seg">{{ ($ticketsLista ?? collect())->count() }}</span> registrados
                </span>
            </div>
        </div>
        <div style="overflow-x:auto">
            <table class="table">
                <thead>
                    <tr>
                        <th>Colegio</th>
                        <th>Título</th>
                        <th>Medio</th>
                        <th>Productos</th>
                        <th>Prioridad</th>
                        <th>Status</th>
                        <th>Consultor</th>
                        <th>Fechas</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody id="tabla-tickets-seg">
                    @forelse($ticketsLista ?? collect() as $ticket)
                    @php
                        $ticketTexto = mb_strtolower(($ticket->school->name ?? '') . ' ' . $ticket->title . ' ' . ($ticket->description ?? '') . ' ' . ($ticket->consultant->user->name ?? ''));
                    @endphp
                    <tr class="fila-ticket-seg" data-texto="{{ $ticketTexto }}" data-status="{{ $ticket->status }}">
                        <td>
                            <strong>{{ $ticket->school->name ?? '—' }}</strong>
                            @if($ticket->school?->nexus_id)
                                <div style="font-size:12px; color:var(--text-muted)">{{ $ticket->school->nexus_id }}</div>
                            @endif
                        </td>
                        <td>
                            <strong>{{ $ticket->title }}</strong>
                            @if($ticket->description)
                                <div style="font-size:12px; color:var(--text-muted)">{{ Str::limit($ticket->description, 70) }}</div>
                            @endif
                        </td>
                        <td>
                            @if($ticket->medium === 'salesforce')
                                <span class="badge badge-info">Sales Force</span>
                            @elseif($ticket->medium === 'whaticket')
                                <span class="badge badge-warning">Whaticket</span>
                            @else
                                <span class="badge badge-success">WhatsApp</span>
                            @endif
                        </td>
                        <td>
                            @include('partials.producto-chips', ['productos' => $ticket->productos, 'compacto' => true, 'contenedor' => 'max-width:200px'])
                        </td>
                        <td>
                            @if($ticket->priority === 'high')
                                <span class="badge badge-danger">🔴 Alta</span>
                            @elseif($ticket->priority === 'medium')
                                <span class="badge badge-warning">🟡 Media</span>
                            @else
                                <span class="badge badge-gray">🟢 Baja</span>
                            @endif
                        </td>
                        <td>
                            @if($ticket->status === 'open')
                                <span class="badge badge-danger">Abierto</span>
                            @elseif($ticket->status === 'in_progress')
                                <span class="badge badge-warning">En progreso</span>
                            @else
                                <span class="badge badge-success">Cerrado</span>
                            @endif
                        </td>
                        <td style="font-size:13px">{{ $ticket->consultant->user->name ?? '—' }}</td>
                        <td style="font-size:12px; color:var(--text-muted); white-space:nowrap">
                            <div>Creado: {{ $ticket->created_at?->format('d/m/Y') ?? '—' }}</div>
                            <div>Resuelto: {{ $ticket->resolved_at ? \Carbon\Carbon::parse($ticket->resolved_at)->format('d/m/Y') : '—' }}</div>
                        </td>
                        <td style="text-align:right">
                            <a href="{{ route('tickets.show', $ticket) }}" class="btn btn-secondary btn-sm" style="white-space:nowrap">Ver →</a>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="9" style="text-align:center; color:var(--text-muted); padding:40px">
                            No hay tickets con producto {{ $nombre }} en estos colegios.
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

<div id="seg-vista-sesiones" style="display:none">
    <div class="card">
        <div class="card-header" style="gap:12px; flex-wrap:wrap">
            <span class="card-title">📅 Sesiones con producto {{ $nombre }}</span>
            <div style="display:flex; gap:8px; flex-wrap:wrap; flex:1; justify-content:flex-end; align-items:center">
                @if(($sesionesLista ?? collect())->isNotEmpty())
                    <input type="search" id="buscador-sesiones-seg" class="form-control" autocomplete="off"
                           placeholder="🔍 Buscar colegio, consultor o motivo..." style="flex:1 1 200px; max-width:260px">
                    <select id="filtro-status-sesiones-seg" class="form-control" style="width:auto; font-size:13px">
                        <option value="">Todos los estatus</option>
                        <option value="pendiente">Pendiente</option>
                        <option value="en_curso">En curso</option>
                        <option value="terminada">Terminada</option>
                    </select>
                @endif
                <span style="font-size:13px; color:var(--text-muted); white-space:nowrap">
                    <span id="contador-sesiones-seg">{{ ($sesionesLista ?? collect())->count() }}</span> registradas
                </span>
            </div>
        </div>
        <div style="overflow-x:auto">
            <table class="table">
                <thead>
                    <tr>
                        <th>Colegio</th>
                        <th>Consultor</th>
                        <th>Sesión</th>
                        <th>Productos</th>
                        <th>Prioridad / Status</th>
                        <th>Fechas</th>
                        <th>Motivo / Resumen</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody id="tabla-sesiones-seg">
                    @forelse($sesionesLista ?? collect() as $visit)
                    @php
                        [$pBg, $pFg] = \App\Models\Visit::PRIORIDAD_COLORES[$visit->prioridad] ?? ['#f3f4f6', '#374151'];
                        $fmt = fn($d) => $d ? \Carbon\Carbon::parse($d)->format('d/m/Y') : '—';
                        $sesionTexto = mb_strtolower(($visit->school->name ?? '') . ' ' . ($visit->consultant->user->name ?? '') . ' ' . ($visit->motivo ?? '') . ' ' . ($visit->summary ?? ''));
                    @endphp
                    <tr class="fila-sesion-seg" data-texto="{{ $sesionTexto }}" data-status="{{ $visit->status }}">
                        <td>
                            <strong>{{ $visit->school->name ?? '—' }}</strong>
                            @if($visit->school?->nexus_id)
                                <div style="font-size:12px; color:var(--text-muted)">{{ $visit->school->nexus_id }}</div>
                            @endif
                        </td>
                        <td style="font-size:13px">{{ $visit->consultant->user->name ?? '—' }}</td>
                        <td>
                            <div style="font-size:13px; font-weight:600">{{ \App\Models\Visit::TIPOS[$visit->tipo] ?? '—' }}</div>
                            <div style="font-size:12px; color:var(--text-muted); margin-top:2px">{{ \App\Models\Visit::MODALIDADES[$visit->modalidad] ?? '—' }}</div>
                        </td>
                        <td>
                            @include('partials.producto-chips', ['productos' => $visit->productos, 'compacto' => true, 'contenedor' => 'max-width:200px'])
                        </td>
                        <td>
                            <div style="display:flex; flex-direction:column; align-items:flex-start; gap:5px">
                                <span class="badge" style="background:{{ $pBg }}; color:{{ $pFg }}">
                                    {{ \App\Models\Visit::PRIORIDADES[$visit->prioridad] ?? '—' }}
                                </span>
                                @if($visit->status === 'terminada')
                                    <span class="badge badge-success">✅ Terminada</span>
                                @elseif($visit->status === 'en_curso')
                                    <span class="badge badge-warning">🔄 En curso</span>
                                @else
                                    <span class="badge badge-gray">⏳ Pendiente</span>
                                @endif
                            </div>
                        </td>
                        <td style="font-size:12px; color:var(--text-muted); white-space:nowrap">
                            <div>Prog: {{ $visit->tipo === 'emergencia' ? 'Sin programar' : $fmt($visit->scheduled_date) }}</div>
                            <div>Real: {{ $fmt($visit->visit_date) }}</div>
                            <div>Próx: {{ $fmt($visit->next_visit_date) }}</div>
                        </td>
                        <td style="font-size:12.5px; color:var(--text-muted); max-width:260px">
                            @if($visit->motivo)
                                <div style="color:var(--text); font-weight:600">{{ Str::limit($visit->motivo, 60) }}</div>
                            @endif
                            @if($visit->summary)
                                <div>{{ Str::limit($visit->summary, 70) }}</div>
                            @elseif(!$visit->motivo)
                                —
                            @endif
                        </td>
                        <td style="text-align:right">
                            @if(auth()->user()?->hasAnyRole(['admin', 'consultor_digital']))
                                <a href="{{ route('visits.edit', $visit) }}" class="btn btn-secondary btn-sm" style="white-space:nowrap">Editar →</a>
                            @elseif($visit->school)
                                <a href="{{ route('schools.visits.index', ['school' => $visit->school, 'producto' => $nombre]) }}" class="btn btn-secondary btn-sm" style="white-space:nowrap">Ver sesiones →</a>
                            @endif
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="8" style="text-align:center; color:var(--text-muted); padding:40px">
                            No hay sesiones con producto {{ $nombre }} en estos colegios.
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

@if($tieneFormatos)
<div id="seg-vista-formatos" style="display:none">
    @include('seguimiento.partials._recursos_section', [
        'recursos' => $formatos ?? collect(),
        'categoria' => 'formatos',
        'iconoCategoria' => '📄',
        'nombre' => $nombre,
    ])
</div>
@endif

@if($tieneManuales)
<div id="seg-vista-manuales" style="display:none">
    @include('seguimiento.partials._recursos_section', [
        'recursos' => $manuales ?? collect(),
        'categoria' => 'manuales',
        'iconoCategoria' => '📘',
        'nombre' => $nombre,
    ])
</div>
@endif

@if($tieneFormatos || $tieneManuales)
@include('seguimiento.partials._recursos_modals', ['slug' => $slug, 'categoriaDefault' => 'formatos'])
@endif

@if($slug === 'frances')
@include('partials.formato-entrega-modal', [
    'schoolName' => '',
    'modalTitle' => 'Formato de entrega Espace Virtuel',
    'modalBadge' => '🗼 Exclusivo para colegios con Francés',
])
<script src="{{ asset('js/accesos-pdf.js') }}" defer></script>
<script src="{{ asset('js/formato-entrega.js') }}" defer
    data-logo-url="{{ asset('images/logo-espace-virtuel.png') }}"></script>
@endif

<script>
(function () {
    const validas = ['tabla', 'tickets', 'sesiones'];
    if (document.getElementById('seg-vista-formatos')) validas.push('formatos');
    if (document.getElementById('seg-vista-manuales')) validas.push('manuales');

    function cambiarSegVista(v) {
        if (!validas.includes(v)) v = 'tabla';
        document.getElementById('ge-vista-tabla').style.display = v === 'tabla' ? '' : 'none';
        document.getElementById('seg-vista-tickets').style.display = v === 'tickets' ? '' : 'none';
        document.getElementById('seg-vista-sesiones').style.display = v === 'sesiones' ? '' : 'none';
        const elFmt = document.getElementById('seg-vista-formatos');
        if (elFmt) elFmt.style.display = v === 'formatos' ? '' : 'none';
        const elMan = document.getElementById('seg-vista-manuales');
        if (elMan) elMan.style.display = v === 'manuales' ? '' : 'none';
        document.querySelectorAll('[data-seg-vista]').forEach(b => b.classList.toggle('activa', b.dataset.segVista === v));
    }

    document.querySelectorAll('[data-seg-vista]').forEach(b => b.addEventListener('click', () => cambiarSegVista(b.dataset.segVista)));
    document.querySelectorAll('[data-seg-card-vista]').forEach(c => {
        c.addEventListener('click', () => cambiarSegVista(c.dataset.segCardVista));
        c.addEventListener('keydown', (e) => {
            if (e.key === 'Enter' || e.key === ' ') {
                e.preventDefault();
                cambiarSegVista(c.dataset.segCardVista);
            }
        });
    });

    const tabFlash = @json(session('tab'));
    const tieneErrorRecurso = @json($errors->has('titulo') || $errors->has('archivo') || $errors->has('audiencia'));
    const oldCat = @json(old('categoria', 'formatos'));
    if (tabFlash && validas.includes(tabFlash)) {
        cambiarSegVista(tabFlash);
    } else if (tieneErrorRecurso && validas.includes(oldCat)) {
        cambiarSegVista(oldCat);
    }

    function wireFilter(inputId, selectId, rowSelector, counterId) {
        const input = document.getElementById(inputId);
        const select = document.getElementById(selectId);
        const counter = document.getElementById(counterId);
        const rows = document.querySelectorAll(rowSelector);
        if (!rows.length) return;
        const apply = () => {
            const q = (input?.value || '').toLowerCase().trim();
            const st = select?.value || '';
            let visible = 0;
            rows.forEach(row => {
                const matchText = !q || (row.dataset.texto || '').includes(q);
                const matchStatus = !st || row.dataset.status === st;
                const show = matchText && matchStatus;
                row.style.display = show ? '' : 'none';
                if (show) visible++;
            });
            if (counter) counter.textContent = visible;
        };
        input?.addEventListener('input', apply);
        select?.addEventListener('change', apply);
    }

    wireFilter('buscador-tickets-seg', 'filtro-status-tickets-seg', '.fila-ticket-seg', 'contador-tickets-seg');
    wireFilter('buscador-sesiones-seg', 'filtro-status-sesiones-seg', '.fila-sesion-seg', 'contador-sesiones-seg');
})();
</script>
@endif

<script>
(function () {
    const buscador = document.getElementById('buscador-colegios');
    // Responsable de la plataforma: "Mis colegios" (por defecto, se recuerda) o todos
    const alcance = document.getElementById('seg-alcance');
    const clave = 'sic-seg-alcance-{{ $slug }}';
    if (alcance) {
        try { const g = localStorage.getItem(clave); if (g === 'todos' || g === 'mios') alcance.value = g; } catch (e) {}
    }
    function aplicar() {
        const texto = (buscador?.value || '').toLowerCase().trim();
        const soloMios = alcance?.value === 'mios';
        document.querySelectorAll('#tabla-colegios tr[data-nombre]').forEach(function (fila) {
            const ok = fila.dataset.nombre.includes(texto) && (!soloMios || fila.dataset.mio === '1');
            fila.style.display = ok ? '' : 'none';
        });
    }
    buscador?.addEventListener('input', aplicar);
    alcance?.addEventListener('change', function () {
        try { localStorage.setItem(clave, alcance.value); } catch (e) {}
        aplicar();
    });
    if (alcance) aplicar();
})();
</script>

@if($puedeConfigurar)
    @include('seguimiento.partials._catalogo_acciones_modal')
@endif
@endsection
