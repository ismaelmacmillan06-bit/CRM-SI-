{{-- Docentes en tabla: Docente (con correo, área y puestos) · Nivel · Materia · Grado · Grupo · Usuario · Contraseña. Recibe $fichas y $school --}}
@include('partials.clases-estilos')
@include('partials.copiar-al-clic')
<style>
    /* Misma línea que la tabla de Alumnos: encabezado claro, filas blancas, resaltado al pasar.
       Tres formas según el ancho disponible: tabla (ancha), bloques de 4 columnas (media) y bloques apilados (celular). */
    .dt-contenedor { container-type:inline-size; }
    .dt-scroll { overflow:auto; max-height:80vh; scrollbar-width:thin; }
    .dt-tabla { width:100%; min-width:1124px; table-layout:fixed; border-collapse:separate; border-spacing:0; }
    .dt-tabla th { position:sticky; top:0; z-index:3; padding:12px 12px; text-align:left; white-space:nowrap; background:var(--surface2); color:var(--text-muted); border-bottom:1px solid var(--border); font:600 11px 'Inter',sans-serif; text-transform:uppercase; letter-spacing:.8px; }
    .dt-tabla td { padding:8px 12px; min-width:0; background:#fff; font-size:14px; overflow-wrap:anywhere; vertical-align:middle; border-bottom:1px solid var(--border); }
    .dt-tabla th:first-child, .dt-tabla td.dt-d-nombre { padding-left:16px; }
    /* Cerrados, todos los docentes miden lo mismo; abiertos, cada renglón de clase mide 54px.
       --v lo calcula el script: cuántos renglones se ven en ese momento. */
    .dt-clase td, .dt-s td { height:calc(108px / var(--v, 1)); }
    .dt-abierto .dt-clase td, .dt-filtrando .dt-clase td { height:54px; }
    .dt-abierto .dt-d { vertical-align:top; padding-top:14px; }
    .dt-mas { display:block; margin-top:6px; padding:0; border:0; background:none; color:var(--accent); font:500 12px 'Inter',sans-serif; cursor:pointer; }
    .dt-mas:hover { text-decoration:underline; }
    .dt-filtrando .dt-mas { display:none; }
    .dt-item .dt-d { border-bottom:1px solid #cfc9bd; }
    .dt-item tr:last-child td { border-bottom:1px solid #cfc9bd; }
    .dt-item:hover td { background:var(--surface2); }
    .dt-item .dt-d-nombre { position:sticky; left:0; z-index:2; border-right:1px solid var(--border); }
    .dt-tabla th:first-child { left:0; z-index:4; }
    .dt-nom { display:block; font:600 15px/1.3 'Bricolage Grotesque',sans-serif; color:var(--text); }
    .dt-correo { display:block; margin-top:1px; color:var(--text-muted); font-size:12.5px; overflow:hidden; text-overflow:ellipsis; white-space:nowrap; }
    .dt-etiquetas { display:flex; flex-wrap:wrap; gap:4px; margin-top:6px; }
    .dt-etiquetas .badge { font-size:10.5px; padding:2px 8px; }
    .dt-tabla .dt-n .badge, .dt-tabla .dt-gr .badge { white-space:nowrap; }
    .dt-niveles { display:flex; flex-wrap:wrap; gap:6px; }
    .dt-clase td.dt-rep > * { visibility:hidden; }
    .dt-grupos { display:flex; flex-wrap:wrap; align-items:center; gap:4px; }
    .dt-grupos .badge { padding:3px 9px; }
    .dt-sin { color:var(--text-muted); }
    .dt-n .dt-sin { white-space:nowrap; }
    .dt-s td { padding-top:4px; padding-bottom:4px; }
    .dt-s td.dt-m { color:var(--text-muted); white-space:nowrap; overflow:hidden; text-overflow:ellipsis; }

    /* Usuario y contraseña: el chip que copia al clic está en partials.copiar-al-clic */
    .dt-valor { display:flex; align-items:center; gap:4px; min-width:0; }
    .dt-valor .dc-ojo { flex:0 0 32px; height:32px; }
    .dt-vacio-cred { color:var(--text-muted); }

    .dt-acc { white-space:nowrap; }
    .dt-acc .btn { width:34px; min-height:34px; padding:0; justify-content:center; font-size:15px; }
    .dt-acc .btn + .btn { margin-left:4px; }
    .dt-tabla [hidden] { display:none !important; }

    /* Ancho medio (tableta, laptop con menú): cada docente es un bloque de 4 columnas, sin barra horizontal */
    @container (max-width:1123px) {
        .dt-scroll { overflow:visible; max-height:none; }
        .dt-tabla { display:block; min-width:0; }
        .dt-tabla colgroup, .dt-tabla thead { display:none; }
        .dt-tabla tbody.dt-item { display:grid; grid-template-columns:repeat(4,minmax(0,1fr)); position:relative; padding:6px 0; border-bottom:1px solid #cfc9bd; }
        .dt-tabla tbody.dt-item:hover { background:var(--surface2); }
        .dt-tabla tr { display:contents; }
        .dt-tabla td { display:block; padding:0; border:0 !important; height:auto !important; background:none; }
        .dt-item:hover td { background:none; }
        .dt-tabla td.dt-d-nombre { grid-column:1 / 4; grid-row:1; padding:8px 8px 4px 16px; position:static; z-index:auto; }
        .dt-tabla td.dt-acc { grid-column:4; grid-row:1; justify-self:end; padding:10px 16px 0 0; }
        .dt-tabla td.dt-u { grid-column:1 / 3; grid-row:2; padding:4px 6px 10px 16px; }
        .dt-tabla td.dt-c { grid-column:3 / 5; grid-row:2; padding:4px 16px 10px 6px; }
        .sic-copia { min-height:38px; }
        .dt-valor .dc-ojo { flex-basis:36px; height:36px; }

        .dt-tabla td.dt-n { grid-column:1; padding:10px 8px 10px 16px; border-top:1px dashed var(--border) !important; }
        .dt-tabla td.dt-m { grid-column:2; padding:10px 8px; font-weight:600; border-top:1px dashed var(--border) !important; }
        .dt-tabla td.dt-g { grid-column:3; padding:10px 8px; border-top:1px dashed var(--border) !important; }
        .dt-tabla td.dt-gr { grid-column:4; padding:10px 16px 10px 8px; border-top:1px dashed var(--border) !important; }
        .dt-tabla td.dt-g::before { content:'Grado '; font-size:11.5px; font-weight:400; color:var(--text-muted); }
        .dt-tabla .dt-gr .dt-grupos::before { content:'Grupo'; font-size:11.5px; color:var(--text-muted); margin-right:2px; }
        .dt-tabla .dt-s td.dt-m { font-weight:500; }
        .dt-tabla .dt-puesto td.dt-n, .dt-tabla .dt-vacia td { grid-column:1 / -1; padding:10px 16px; }
        .dt-tabla .dt-puesto td.dt-m, .dt-tabla .dt-puesto td.dt-g, .dt-tabla .dt-puesto td.dt-gr { display:none; }
        .dt-tabla .dt-vacia td { border-top:1px dashed var(--border) !important; }
    }

    /* Celular: bloque apilado; usuario y contraseña a todo el ancho para leerlos completos */
    @container (max-width:640px) {
        .dt-tabla tbody.dt-item { grid-template-columns:repeat(2,minmax(0,1fr)); }
        .dt-tabla td.dt-d-nombre { grid-column:1 / -1; padding:10px 100px 4px 14px; }
        .dt-nom { font-size:14.5px; }
        .dt-tabla td.dt-acc { position:absolute; top:8px; right:10px; padding:0; }
        .dt-acc .btn { width:38px; min-height:38px; }
        .dt-tabla td.dt-u { grid-column:1 / -1; grid-row:2; padding:6px 14px 0; }
        .dt-tabla td.dt-c { grid-column:1 / -1; grid-row:3; padding:6px 14px 12px; }
        .sic-copia { min-height:42px; }
        .sic-copia code { font-size:13px; }
        .sic-copia-ico { color:var(--accent); }
        .dt-valor .dc-ojo { flex-basis:42px; height:42px; }

        .dt-tabla td.dt-n { grid-column:1; padding:9px 6px 0 14px; }
        .dt-tabla td.dt-m { grid-column:2; padding:9px 14px 0 6px; }
        .dt-tabla td.dt-g { grid-column:1; padding:5px 6px 9px 14px; border-top:0 !important; }
        .dt-tabla td.dt-gr { grid-column:2; padding:5px 14px 9px 6px; border-top:0 !important; }
        .dt-tabla .dt-gr .dt-grupos::before { content:none; }
        .dt-tabla .dt-sigue td.dt-g, .dt-tabla .dt-sigue td.dt-gr { border-top:1px dashed var(--border) !important; padding-top:9px; }
        .dt-tabla td.dt-rep { display:none; }
        .dt-tabla .dt-puesto td.dt-n { padding:9px 14px; }
        .dt-tabla .dt-vacia td { padding:10px 14px; }
    }
</style>

<div class="dt-contenedor">
<div class="dt-scroll">
<table class="table dt-tabla">
    <colgroup>
        <col style="width:220px"><col style="width:108px"><col style="width:132px"><col style="width:92px">
        <col style="width:120px"><col style="width:200px"><col style="width:168px"><col style="width:84px">
    </colgroup>
    <thead>
        <tr><th>Docente</th><th>Nivel</th><th>Materia</th><th>Grado</th><th>Grupo</th><th>Usuario MEE</th><th>Contraseña</th><th>Acciones</th></tr>
    </thead>
    @foreach($fichas as $f)
    @php
        $t = $f['teacher'];
        $renglones = \App\Helpers\Clases::renglones($f['grupos']);
        // Sin clases: un renglón por puesto (dirección y coordinación), o uno vacío
        $filas = $renglones ?: ($f['puestos'] ?: [null]);

        // Con más de 2 renglones, cerrado se ve un resumen por nivel (materias, grados y grupos)
        $resumen = [];
        if (count($renglones) > 2) {
            foreach ($renglones as $x) {
                $n = $x['nivel'];
                if ($x['materia'] !== '') { $resumen[$n]['materias'][$x['materia']] = true; }
                foreach (preg_split('/,\s*/', $x['grado']) as $g) { if ($g !== '') { $resumen[$n]['grados'][$g] = true; } }
                foreach ($x['grupos'] as $g) { $resumen[$n]['grupos'][$g] = true; }
                $resumen[$n]['nivel'] = $n;
            }
        }
        $lista = [];
        foreach ($resumen as $x) { $lista[] = ['tipo' => 's', 'x' => $x]; }
        foreach ($filas as $x) { $lista[] = ['tipo' => $renglones ? 'd' : ($x === null ? 'v' : 'p'), 'x' => $x]; }
        $visiblesAlCargar = $resumen ? count($resumen) : count($filas);

        $area = in_array($t->subject, ['ECA', 'ELT', 'ambos'], true) ? $t->subject : null;
        $areaClase = $area === 'ELT' ? 'badge-success' : ($area === 'ECA' ? 'badge-info' : 'badge-warning');
    @endphp
    <tbody class="dt-item" style="--v:{{ min($visiblesAlCargar, 4) }}" data-filtro="{{ json_encode($f['filtro']) }}" data-cred="{{ json_encode($f['cred']) }}">
        @foreach($lista as $fila)
            @php
                $tipo = $fila['tipo'];
                $r = $fila['x'];
                $primero = $loop->first;
                $oculta = $resumen && $tipo !== 's';
            @endphp
            @if($tipo === 's')
                @php
                    $mats = array_keys($r['materias'] ?? []);
                    $grados = array_keys($r['grados'] ?? []);
                    usort($grados, 'strnatcasecmp');
                    // 1°, 2°, 3°, 4°, 5°, 6° se resume como "1° a 6°"
                    $textoGrados = implode(', ', $grados);
                    if (count($grados) > 3 && collect($grados)->every(fn ($g) => preg_match('/^\d+°?$/u', $g))) {
                        $nums = array_map('intval', $grados);
                        if ($nums === range(min($nums), max($nums))) { $textoGrados = min($nums) . '° a ' . max($nums) . '°'; }
                    }
                    $grupos = array_keys($r['grupos'] ?? []);
                @endphp
                <tr class="dt-s">
            @else
                <tr class="dt-clase {{ $tipo === 'p' ? 'dt-puesto' : '' }} {{ $tipo === 'v' ? 'dt-vacia' : '' }} {{ $tipo === 'd' && $r['repiteMateria'] ? 'dt-sigue' : '' }}" @if($oculta) hidden @endif
                    @if($tipo === 'd') data-nivel="{{ $r['nivel'] }}" data-materia="{{ $r['materia'] }}" data-etq="{{ implode('|', $r['etiquetas']) }}"
                    @elseif($tipo === 'p') data-niveles="{{ implode('|', $r['niveles']) }}" @endif>
            @endif
                @if($primero)
                    <td class="dt-d dt-d-nombre" rowspan="{{ $visiblesAlCargar }}">
                        <span class="dt-nom">{{ $f['nombre'] }}</span>
                        <span class="dt-correo" title="{{ $t->email }}">{{ $t->email ?: 'Sin correo' }}</span>
                        <span class="dt-etiquetas">
                            @if($area)<span class="badge {{ $areaClase }}" title="Área">{{ $area === 'ambos' ? 'Ambos' : $area }}</span>@endif
                            @foreach($t->roles as $tr)
                                <span class="badge {{ \App\Models\Teacher::ROLE_BADGES[$tr->role] ?? 'badge-gray' }}">{{ $tr->etiqueta() }}</span>
                            @endforeach
                        </span>
                        @if($resumen)<button type="button" class="dt-mas" data-mas="{{ count($renglones) }}" aria-expanded="false">Ver las {{ count($renglones) }} clases ▾</button>@endif
                    </td>
                @endif

                @if($tipo === 's')
                    <td class="dt-n"><span class="badge badge-info">{{ $r['nivel'] }}</span></td>
                    <td class="dt-m" title="{{ implode(', ', $mats) }}">{{ count($mats) > 2 ? count($mats) . ' materias' : (implode(', ', $mats) ?: '—') }}</td>
                    <td class="dt-g"><strong title="{{ implode(', ', $grados) }}">{{ $grados ? $textoGrados : '—' }}</strong></td>
                    <td class="dt-gr"><span class="dt-grupos" title="{{ implode(', ', $grupos) }}">@forelse(count($grupos) > 4 ? [] : $grupos as $grupo)<span class="badge badge-gray">{{ $grupo }}</span>@empty<span class="dt-sin">{{ $grupos ? count($grupos) . ' grupos' : '—' }}</span>@endforelse</span></td>
                @elseif($tipo === 'd')
                    <td class="dt-n {{ $r['repiteNivel'] ? 'dt-rep' : '' }}"><span class="badge badge-info">{{ $r['nivel'] }}</span></td>
                    <td class="dt-m {{ $r['repiteMateria'] ? 'dt-rep' : '' }}">{{ $r['materia'] !== '' ? $r['materia'] : '—' }}</td>
                    <td class="dt-g"><strong>{{ $r['grado'] !== '' ? $r['grado'] : '—' }}</strong></td>
                    <td class="dt-gr"><span class="dt-grupos">@forelse($r['grupos'] as $grupo)<span class="badge badge-gray">{{ $grupo }}</span>@empty<span class="dt-sin">—</span>@endforelse</span></td>
                @elseif($tipo === 'p')
                    <td class="dt-n"><span class="dt-niveles">@forelse($r['niveles'] as $n)<span class="badge badge-info">{{ $n }}</span>@empty<span class="dt-sin">{{ in_array($r['rol'], \App\Models\Teacher::ROLES_CON_NIVEL, true) ? 'Sin nivel indicado' : 'Todo el colegio' }}</span>@endforelse</span></td>
                    <td class="dt-m">—</td>
                    <td class="dt-g">—</td>
                    <td class="dt-gr">—</td>
                @else
                    <td class="dt-n dt-sin" colspan="4">Sin clases asignadas.</td>
                @endif

                @if($primero)
                    <td class="dt-d dt-u" rowspan="{{ $visiblesAlCargar }}">
                        <div class="dt-valor">
                            @if($f['cred']['usuario'])
                                <div class="sic-copia" role="button" tabindex="0" data-copiar="{{ $f['cred']['usuario'] }}" data-que="Usuario" title="Clic para copiar el usuario" aria-label="Copiar usuario {{ $f['cred']['usuario'] }}">
                                    <span class="sic-copia-valor">{{ $f['cred']['usuario'] }}</span>
                                    <span class="sic-copia-ico"><svg class="ico-copiar" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="9" y="9" width="12" height="12" rx="2"/><path d="M5 15H4a1 1 0 0 1-1-1V4a1 1 0 0 1 1-1h10a1 1 0 0 1 1 1v1"/></svg><svg class="ico-listo" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 6 9 17l-5-5"/></svg><span class="sic-copia-txt"></span></span>
                                </div>
                            @else
                                <span class="dt-vacio-cred">—</span>
                            @endif
                        </div>
                    </td>
                    <td class="dt-d dt-c" rowspan="{{ $visiblesAlCargar }}">
                        <div class="dt-valor">
                            @if($t->mee_password)
                                <div class="sic-copia" role="button" tabindex="0" data-copiar="{{ $t->mee_password }}" data-que="Contraseña" title="Clic para copiar la contraseña" aria-label="Copiar contraseña">
                                    <code class="sic-copia-valor dc-pass dc-oculta" data-valor="{{ $t->mee_password }}">••••••••</code>
                                    <span class="sic-copia-ico"><svg class="ico-copiar" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="9" y="9" width="12" height="12" rx="2"/><path d="M5 15H4a1 1 0 0 1-1-1V4a1 1 0 0 1 1-1h10a1 1 0 0 1 1 1v1"/></svg><svg class="ico-listo" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 6 9 17l-5-5"/></svg><span class="sic-copia-txt"></span></span>
                                </div>
                                <button type="button" class="dc-icono dc-ojo" aria-pressed="false" aria-label="Mostrar contraseña" title="Mostrar contraseña">
                                    <svg class="ojo-si" width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7-10-7-10-7z"/><circle cx="12" cy="12" r="3"/></svg>
                                    <svg class="ojo-no" width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M10.7 5.1A10.4 10.4 0 0 1 12 5c6.5 0 10 7 10 7a17 17 0 0 1-2.2 3.2M6.6 6.6C3.6 8.5 2 12 2 12s3.5 7 10 7a10 10 0 0 0 5.4-1.6M2 2l20 20M9.9 9.9a3 3 0 0 0 4.2 4.2"/></svg>
                                </button>
                            @else
                                <span class="dt-vacio-cred">—</span>
                            @endif
                        </div>
                    </td>
                    <td class="dt-d dt-acc" rowspan="{{ $visiblesAlCargar }}">
                        <button type="button" class="btn btn-secondary btn-sm" data-cred-accion="menu" title="Compartir accesos" aria-label="Compartir accesos">📤</button>@puedeGestionar($school)<a href="{{ route('teachers.edit', $t) }}" class="btn btn-secondary btn-sm" title="Editar docente" aria-label="Editar docente">✏️</a>@endpuedeGestionar
                    </td>
                @endif
            </tr>
        @endforeach
    </tbody>
    @endforeach
</table>
</div>
</div>
