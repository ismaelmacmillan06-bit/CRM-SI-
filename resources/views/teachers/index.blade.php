@extends('layouts.app')

@section('title', 'Docentes — ' . $school->name)

@section('content')
@include('partials.clases-estilos')
@if($school->status === 'inactivo')
<div style="background:#fef3c7; border:1px solid #fde68a; color:#92400e; padding:12px 16px;
            border-radius:8px; margin-bottom:16px; font-size:13.5px">
    ⚠️ Este colegio está <strong>inactivo</strong> — actívalo en
    <a href="{{ route('schools.edit', $school) }}" style="color:#92400e; text-decoration:underline">Editar colegio</a>
    para poder agregar docentes aquí.
</div>
@endif
<div style="display:flex; gap:10px; margin-bottom:24px; align-items:center; flex-wrap:wrap">
    <a href="{{ route('schools.show', $school) }}" class="btn btn-secondary btn-sm">← Regresar</a>
    @puedeGestionar($school)
    @if($school->status !== 'inactivo')
    <a href="{{ route('schools.teachers.create', $school) }}" class="btn btn-primary">+ Nuevo Docente</a>
    <button type="button" onclick="document.getElementById('modal-import-teachers').style.display='flex'"
            style="display:inline-flex; align-items:center; gap:6px; padding:9px 18px;
                   background:#f0fdf4; color:#16a34a; border:1px solid #bbf7d0;
                   border-radius:8px; font-size:13px; font-weight:500; cursor:pointer; transition:all 0.2s"
            onmouseover="this.style.background='#16a34a';this.style.color='#fff'"
            onmouseout="this.style.background='#f0fdf4';this.style.color='#16a34a'">
        📥 Importación masiva
    </button>
    @endif
    <a href="{{ route('teachers.template', ['colegio' => $school->id]) }}"
       style="display:inline-flex; align-items:center; gap:6px; padding:9px 18px;
              background:#eff6ff; color:#1d4ed8; border:1px solid #bfdbfe;
              border-radius:8px; font-size:13px; font-weight:500; text-decoration:none; transition:all 0.2s"
       onmouseover="this.style.background='#1d4ed8';this.style.color='#fff'"
       onmouseout="this.style.background='#eff6ff';this.style.color='#1d4ed8'">
        📋 Descargar plantilla
    </a>
    @if($teachers->count() && \App\Helpers\AccesoColegios::puedeEliminar(auth()->user(), $school))
    <form method="POST" action="{{ route('schools.teachers.destroy-all', $school) }}"
          onsubmit="return confirm('¿Eliminar TODOS los {{ $teachers->count() }} docentes de este colegio? Esta acción no se puede deshacer.')">
        @csrf @method('DELETE')
        <button type="submit"
                style="display:inline-flex; align-items:center; gap:6px; padding:9px 18px;
                       background:#fff0f0; color:#dc2626; border:1px solid #fecaca;
                       border-radius:8px; font-size:13px; font-weight:500; cursor:pointer; transition:all 0.2s"
                onmouseover="this.style.background='#dc2626';this.style.color='#fff'"
                onmouseout="this.style.background='#fff0f0';this.style.color='#dc2626'">
            🗑 Borrar todos
        </button>
    </form>
    @endif
    @endpuedeGestionar
</div>

{{-- Modal importación masiva --}}
<div id="modal-import-teachers" style="display:none; position:fixed; inset:0; background:rgba(0,0,0,0.6);
     z-index:999; align-items:center; justify-content:center; padding:20px">
    <div style="background:#fff; border-radius:12px; padding:28px; width:600px; max-width:100%; max-height:92vh; overflow-y:auto">
        <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:20px; gap:10px">
            <h3 style="font-family:'Bricolage Grotesque',sans-serif; font-size:18px; font-weight:600">
                📥 Importación masiva de Docentes
            </h3>
            <button type="button" onclick="document.getElementById('modal-import-teachers').style.display='none'"
                    style="background:none; border:none; font-size:20px; cursor:pointer; color:#666" aria-label="Cerrar">✕</button>
        </div>

        <div style="background:#eff6ff; border:1px solid #bfdbfe; border-radius:8px;
                    padding:12px 16px; font-size:13px; color:#1e40af; margin-bottom:14px; line-height:1.6">
            Usa la <strong>plantilla Excel</strong>: <strong>un renglón por materia</strong>. Para darle otra materia
            al mismo docente, deja nombre y correo vacíos en el renglón de abajo.
            <br><strong>Salones con nombre:</strong> sepáralos con coma (Salón Oruga, Clase Azul).
            <br><strong>Dirección y coordinación:</strong> solo la columna «Rol / puesto» y el nivel, sin materia ni grupos.
            <br>En la plantilla escribe debajo de la franja roja: los ejemplos de arriba no se importan. La plantilla anterior también funciona.
        </div>
        <div style="overflow-x:auto; border:1px solid var(--border); border-radius:8px; margin-bottom:16px">
            <table class="table" style="white-space:nowrap">
                <thead><tr><th>Nombre</th><th>Correo</th><th>Nivel</th><th>Materia</th><th>Grados y grupos</th></tr></thead>
                <tbody style="font-size:12px">
                    <tr><td style="padding:7px 16px; font-size:12px">Laura</td><td style="padding:7px 16px; font-size:12px">laura@…</td><td style="padding:7px 16px; font-size:12px">Secundaria</td><td style="padding:7px 16px; font-size:12px">Español</td><td style="padding:7px 16px; font-size:12px"><strong>1A, 1B, 2A</strong></td></tr>
                    <tr><td style="padding:7px 16px"></td><td style="padding:7px 16px"></td><td style="padding:7px 16px"></td><td style="padding:7px 16px; font-size:12px">Química</td><td style="padding:7px 16px; font-size:12px"><strong>3ABC</strong></td></tr>
                    <tr><td style="padding:7px 16px; font-size:12px">Mario</td><td style="padding:7px 16px; font-size:12px">mario@…</td><td style="padding:7px 16px; font-size:12px">Primaria</td><td style="padding:7px 16px; font-size:12px">Inglés</td><td style="padding:7px 16px; font-size:12px"><strong>5°A 5°B 6°C</strong></td></tr>
                </tbody>
            </table>
        </div>

        <form method="POST" action="{{ route('schools.teachers.import', $school) }}" enctype="multipart/form-data">
            @csrf
            <div class="form-group">
                <label class="form-label">Archivo Excel o CSV</label>
                <input type="file" name="archivo" accept=".xlsx,.xls,.xlsm,.csv" class="form-control" required>
                <small style="color:var(--text-muted)">Verás una vista previa antes de guardar.</small>
            </div>
            <div style="display:flex; gap:10px; justify-content:flex-end; margin-top:8px">
                <button type="button" onclick="document.getElementById('modal-import-teachers').style.display='none'"
                        class="btn btn-secondary">Cancelar</button>
                <button type="submit" class="btn btn-primary">📥 Revisar archivo</button>
            </div>
        </form>
    </div>
</div>

<style>
    .dc-barra { display:flex; flex-wrap:wrap; gap:10px; align-items:center; }
    .dc-barra .form-control { width:auto; flex:1 1 150px; max-width:210px; }
    .dc-barra input.form-control { flex:2 1 240px; max-width:420px; }
    .dc-vistas { display:flex; gap:6px; margin-left:auto; }
    .dc-vacio { display:none; text-align:center; padding:32px; color:var(--text-muted); }

    /* Un bloque por docente, bien separado del siguiente.
       Los cortes dependen del ancho disponible (con o sin menú lateral), no solo de la pantalla. */
    .dc-lista { container-type:inline-size; display:grid; grid-template-columns:minmax(0,1fr); gap:18px; padding:18px; background:var(--surface2); border-radius:0 0 12px 12px; }
    .dc-ficha { min-width:0; background:#fff; border:1px solid #d9d4ca; border-left:5px solid var(--accent); border-radius:10px; overflow:hidden; box-shadow:0 2px 8px rgba(24,19,17,.07); }
    .dc-cabeza { display:flex; align-items:center; gap:14px; padding:14px 18px; background:var(--surface); border-bottom:1px solid var(--border); }
    .dc-inicial { flex:0 0 42px; height:42px; display:flex; align-items:center; justify-content:center; border-radius:50%; background:var(--primary); color:#fff; font:600 14px 'Bricolage Grotesque',sans-serif; }
    .dc-persona { flex:1 1 auto; min-width:0; }
    .dc-persona h3 { margin:0; font:600 16.5px/1.3 'Bricolage Grotesque',sans-serif; color:var(--text); overflow-wrap:anywhere; }
    .dc-correo { font-size:13px; color:var(--text-muted); overflow-wrap:anywhere; }
    .dc-etiquetas { display:flex; flex-wrap:wrap; gap:4px; margin-top:6px; align-items:center; }
    .dc-registro { font-size:11.5px; color:var(--text-muted); margin-left:4px; }
    .dc-acciones { display:flex; flex-wrap:wrap; justify-content:flex-end; gap:6px; flex:0 1 auto; }
    .dc-acciones .btn { justify-content:center; white-space:nowrap; }

    .dc-cuerpo { display:grid; grid-template-columns:minmax(0,1fr) 270px; }
    .dc-clases { min-width:0; padding:12px 18px 14px; }
    .dc-clases .cl-titulos { padding-bottom:6px; }
    .dc-puesto { display:grid; grid-template-columns:minmax(0,1fr) minmax(0,1.4fr); gap:10px; align-items:center; padding:8px 0; font-size:13px; }
    .dc-puesto + .dc-puesto { border-top:1px dashed var(--border); }
    .dc-puesto-titulos { padding:0 0 6px; font-size:11px; font-weight:600; text-transform:uppercase; letter-spacing:.8px; color:var(--text-muted); }
    .dc-acceso { min-width:0; display:flex; flex-direction:column; gap:12px; padding:14px 18px; border-left:1px solid var(--border); background:#fdfcfa; }
    .dc-campo > span { display:block; margin-bottom:4px; font-size:11px; font-weight:600; text-transform:uppercase; letter-spacing:.8px; color:var(--text-muted); }
    .dc-valor { display:flex; align-items:center; gap:6px; min-height:38px; padding:4px 4px 4px 12px; border:1px solid var(--border); border-radius:8px; background:#fff; }
    .dc-valor code { flex:1; min-width:0; font:13.5px/1.35 ui-monospace,Consolas,monospace; color:var(--text); overflow-wrap:anywhere; }
    .dc-valor code.dc-oculta { letter-spacing:2px; color:var(--text-muted); }
    .dc-icono { flex:0 0 32px; height:30px; display:flex; align-items:center; justify-content:center; border:0; border-radius:6px; background:var(--surface2); color:var(--text-muted); cursor:pointer; }
    .dc-icono:hover, .dc-ojo[aria-pressed="true"] { background:var(--primary); color:#fff; }
    .dc-copiar .ico-listo, .dc-copiar.ok .ico-copiar { display:none; }
    .dc-copiar.ok .ico-listo { display:block; }
    .dc-copiar.ok { background:#16a34a; color:#fff; }
    .dc-ojo .ojo-no, .dc-ojo[aria-pressed="true"] .ojo-si { display:none; }
    .dc-ojo[aria-pressed="true"] .ojo-no { display:block; }
    .dc-sin { text-align:center; color:var(--text-muted); padding:40px 16px; background:#fff; border-radius:10px; }

    @container (max-width:900px) {
        .dc-cabeza { flex-wrap:wrap; }
        .dc-acciones { flex:1 1 100%; justify-content:flex-start; }
        .dc-cuerpo { grid-template-columns:minmax(0,1fr); }
        .dc-acceso { order:-1; display:grid; grid-template-columns:repeat(2,minmax(0,1fr)); border-left:0; border-bottom:1px solid var(--border); }
    }
    @container (max-width:560px) {
        .dc-cabeza { padding:12px; gap:10px; align-items:flex-start; }
        .dc-inicial { flex-basis:36px; height:36px; font-size:12.5px; }
        .dc-acciones { display:grid; grid-template-columns:1fr 1fr; }
        .dc-acciones > * , .dc-acciones form .btn { width:100%; }
        .dc-acciones .btn { min-height:38px; }
        .dc-acceso { grid-template-columns:minmax(0,1fr); padding:12px; gap:10px; }
        .dc-clases { padding:10px 12px 12px; }
        .dc-clases .cl-titulos { display:none; }
        /* En angosto cada clase se lee en dos líneas: nivel y materia; abajo grado y grupos alineados */
        .dc-clases .cl-fila:not(.cl-titulos) { grid-template-columns:86px 92px minmax(0,1fr); row-gap:5px; padding:9px 0; }
        .dc-clases .cl-fila:not(.cl-titulos) > span:nth-child(2) { grid-column:2 / -1; font-weight:600; }
        .dc-clases .cl-fila:not(.cl-titulos) > span:nth-child(3) { grid-column:2; }
        .dc-clases .cl-fila:not(.cl-titulos) > span:nth-child(4) { grid-column:3; }
        .dc-clases .cl-fila:not(.cl-titulos) > span:nth-child(3)::before { content:'Grado '; font-size:11.5px; color:var(--text-muted); }
        .dc-clases .cl-fila.cl-sigue:not(.cl-titulos) { padding-top:0; }
        .dc-clases .cl-fila.cl-sigue:not(.cl-titulos) > span:nth-child(-n+2) { display:none; }
        .dc-clases .cl-fila.cl-oculta { display:none; }
        .dc-clases .cl-abierta .cl-fila.cl-oculta { display:grid; }
    }
    @media (max-width:700px) {
        .dc-barra .form-control, .dc-barra input.form-control { flex:1 1 100%; max-width:none; }
        .dc-vistas { width:100%; margin-left:0; }
        .dc-vistas .btn { flex:1; justify-content:center; }
        .dc-lista { padding:10px; gap:14px; }
    }
</style>
<style>
    .dc-paginas nav p { display:none; } /* el "Showing … results" en inglés de Laravel: ya va arriba en español */
    .dc-paginas { display:flex; align-items:center; justify-content:space-between; flex-wrap:wrap; gap:10px; margin-top:16px; font-size:13px; color:var(--text-muted); }
</style>
@include('teachers._compacta')

@if($teachers->isNotEmpty())
<div class="card" style="margin-bottom:20px">
    <div class="card-body" style="padding:16px 24px">
        {{-- Los filtros buscan entre TODOS los docentes del colegio (en el servidor) y la lista va por páginas --}}
        <form class="dc-barra" id="dc-filtros" method="GET" action="{{ route('schools.teachers.index', $school) }}">
            <input type="search" id="f-texto" name="q" value="{{ $filtros['q'] }}" class="form-control" placeholder="🔍 Buscar por nombre, correo o usuario..." autocomplete="off">
            <select id="f-nivel" name="nivel" class="form-control" aria-label="Nivel">
                <option value="">Todos los niveles</option>
                @foreach($niveles as $n)<option @selected($filtros['nivel'] === $n)>{{ $n }}</option>@endforeach
            </select>
            <select id="f-materia" name="materia" class="form-control" aria-label="Materia">
                <option value="">Todas las materias</option>
                @foreach($materias as $m)<option @selected($filtros['materia'] === $m)>{{ $m }}</option>@endforeach
            </select>
            <select id="f-grupo" name="grupo" class="form-control" aria-label="Grado y grupo">
                <option value="">Todos los grados y grupos</option>
                @foreach($grupos as $g)<option @selected($filtros['grupo'] === $g)>{{ $g }}</option>@endforeach
            </select>
            <div class="dc-vistas">
                <button type="button" class="btn btn-primary btn-sm dc-vista" data-vista="docentes" aria-pressed="true">🗂 Tarjetas</button>
                <button type="button" class="btn btn-secondary btn-sm dc-vista" data-vista="tabla" aria-pressed="false">📋 Tabla</button>
            </div>
        </form>
    </div>
</div>
@endif

{{-- Vista: docentes --}}
<div id="vista-docentes">
    <div class="card">
        <div class="card-header" style="flex-wrap:wrap; gap:8px">
            <span class="card-title">👨‍🏫 Docentes — {{ $school->name }}</span>
            <span style="font-size:13px; color:var(--text-muted)">
                {{ $teachers->count() }} registrados @if($totalClases) · {{ $totalClases }} clases con docente @endif @if($sinClases) · {{ $sinClases }} sin clases @endif
            </span>
            @if($teachers->isNotEmpty())
            <label class="dc-switch">
                <input type="checkbox" id="dc-detalle" role="switch">
                <i aria-hidden="true"></i> Ver todo el detalle
            </label>
            @endif
        </div>
        <div class="dc-lista">
            @forelse($fichas as $f)
            @php $t = $f['teacher']; @endphp
            <article class="dc-item dc-ficha dc-compacta" data-filtro="{{ json_encode($f['filtro']) }}" data-cred="{{ json_encode($f['cred']) }}">
                <header class="dc-cabeza">
                    <span class="dc-inicial" aria-hidden="true">{{ mb_strtoupper(mb_substr(trim((string) $t->name), 0, 1) . mb_substr(trim((string) $t->last_name), 0, 1)) }}</span>
                    <div class="dc-persona">
                        <h3>{{ $f['nombre'] }}</h3>
                        <div class="dc-correo">{{ $t->email ?: 'Sin correo' }}</div>
                        <div class="dc-usuario">👤 {{ $f['cred']['usuario'] ?: 'Sin usuario MEE' }}</div>
                        <div class="dc-etiquetas">
                            @foreach($t->roles as $tr)
                                <span class="badge {{ \App\Models\Teacher::ROLE_BADGES[$tr->role] ?? 'badge-gray' }}">{{ $tr->etiqueta() }}</span>
                            @endforeach
                            @if(in_array($t->subject, ['ECA', 'ELT', 'ambos'], true))
                                <span class="badge {{ $t->subject === 'ELT' ? 'badge-success' : ($t->subject === 'ECA' ? 'badge-info' : 'badge-warning') }}">{{ $t->subject === 'ambos' ? 'Ambos' : $t->subject }}</span>
                            @endif
                            <span class="dc-registro">Registro: {{ $t->created_at->format('d/m/Y') }}</span>
                        </div>
                    </div>
                    <div class="dc-acciones">
                        <button type="button" class="btn btn-secondary btn-sm" data-cred-accion="menu" aria-label="Compartir accesos">📤 Compartir accesos</button>
                        @puedeGestionar($school)
                        <a href="{{ route('teachers.edit', $t) }}" class="btn btn-secondary btn-sm">Editar</a>
                        <a href="https://adminservices.macmillaneducacion.com/" target="_blank" rel="noopener"
                           class="btn btn-sm" style="background:#eff6ff; color:#2563eb; border:1px solid #bfdbfe">Admin Servicios</a>
                        @puedeEliminar($school)
                        <form method="POST" action="{{ route('teachers.destroy', $t) }}" id="form-eliminar-docente-{{ $t->id }}">
                            @csrf @method('DELETE')
                            <button type="button" class="btn btn-danger btn-sm" data-nombre="{{ $f['nombre'] }}"
                                    onclick="confirmarEliminar('Eliminar docente', '¿Deseas eliminar a ' + this.dataset.nombre + '? Esta acción no se puede deshacer.', 'form-eliminar-docente-{{ $t->id }}')">Eliminar</button>
                        </form>
                        @endpuedeEliminar
                        @endpuedeGestionar
                    </div>
                </header>
                <div class="dc-cuerpo">
                    @include('teachers._resumen-ficha')
                    <div class="dc-clases">
                        @if($f['clases'] === [] && $f['puestos'])
                            {{-- Dirección y coordinación: puesto y nivel, sin grupos --}}
                            <div class="dc-puesto dc-puesto-titulos"><span>Puesto</span><span>Nivel</span></div>
                            @foreach($f['puestos'] as $p)
                                <div class="dc-puesto">
                                    <strong>{{ $p['puesto'] }}</strong>
                                    <span class="cl-gruposl">
                                        @forelse($p['niveles'] as $n)<span class="badge badge-info">{{ $n }}</span>@empty<span style="color:var(--text-muted)">{{ in_array($p['rol'], \App\Models\Teacher::ROLES_CON_NIVEL, true) ? 'Sin nivel indicado' : 'Todo el colegio' }}</span>@endforelse
                                    </span>
                                </div>
                            @endforeach
                        @else
                            @if($f['grupos'])
                                <div class="cl-fila cl-titulos"><span>Nivel</span><span>Materia</span><span>Grado</span><span>Grupo</span></div>
                            @endif
                            @include('partials.clases-docente', ['grupos' => $f['grupos']])
                        @endif
                    </div>
                    <div class="dc-acceso">
                        <div class="dc-campo">
                            <span>Usuario MEE</span>
                            <div class="dc-valor">
                                <code @if($f['cred']['usuario']) title="{{ $f['cred']['usuario'] }}" @endif>{{ $f['cred']['usuario'] ?: '—' }}</code>
                                @if($f['cred']['usuario'])
                                    <button type="button" class="dc-icono dc-copiar" data-copiar="{{ $f['cred']['usuario'] }}" data-que="Usuario" title="Copiar usuario" aria-label="Copiar usuario"><svg class="ico-copiar" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="9" y="9" width="12" height="12" rx="2"/><path d="M5 15H4a1 1 0 0 1-1-1V4a1 1 0 0 1 1-1h10a1 1 0 0 1 1 1v1"/></svg><svg class="ico-listo" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 6 9 17l-5-5"/></svg></button>
                                @endif
                            </div>
                        </div>
                        <div class="dc-campo">
                            <span>Contraseña</span>
                            <div class="dc-valor">
                                @if($t->mee_password)
                                    <code class="dc-pass dc-oculta" data-valor="{{ $t->mee_password }}">••••••••</code>
                                    <button type="button" class="dc-icono dc-ojo" aria-pressed="false" aria-label="Mostrar contraseña" title="Mostrar contraseña">
                                        <svg class="ojo-si" width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7-10-7-10-7z"/><circle cx="12" cy="12" r="3"/></svg>
                                        <svg class="ojo-no" width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M10.7 5.1A10.4 10.4 0 0 1 12 5c6.5 0 10 7 10 7a17 17 0 0 1-2.2 3.2M6.6 6.6C3.6 8.5 2 12 2 12s3.5 7 10 7a10 10 0 0 0 5.4-1.6M2 2l20 20M9.9 9.9a3 3 0 0 0 4.2 4.2"/></svg>
                                    </button>
                                    <button type="button" class="dc-icono dc-copiar" data-copiar="{{ $t->mee_password }}" data-que="Contraseña" title="Copiar contraseña" aria-label="Copiar contraseña"><svg class="ico-copiar" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="9" y="9" width="12" height="12" rx="2"/><path d="M5 15H4a1 1 0 0 1-1-1V4a1 1 0 0 1 1-1h10a1 1 0 0 1 1 1v1"/></svg><svg class="ico-listo" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 6 9 17l-5-5"/></svg></button>
                                @else
                                    <code>—</code>
                                @endif
                            </div>
                        </div>
                    </div>
                    <button type="button" class="dc-expandir" aria-expanded="false">Ver detalle ▾</button>
                </div>
            </article>
            @empty
            <div class="dc-sin">
                @if($teachers->isNotEmpty())
                Ningún docente coincide con los filtros. <a href="{{ route('schools.teachers.index', $school) }}">Quitar filtros</a>
                @else
                No hay docentes registrados para este colegio.
                @puedeGestionar($school)
                    @if($school->status !== 'inactivo')
                        <a href="{{ route('schools.teachers.create', $school) }}">Registra el primero</a>
                    @endif
                @endpuedeGestionar
                @endif
            </div>
            @endforelse
        </div>
    </div>
</div>

{{-- Vista: tabla con nivel, materia, grado y grupo de cada docente --}}
<div id="vista-tabla" style="display:none">
    <div class="card">
        <div class="card-header" style="flex-wrap:wrap; gap:8px">
            <span class="card-title">📋 Docentes en tabla — {{ $school->name }}</span>
            <span style="font-size:13px; color:var(--text-muted)">
                {{ $teachers->count() }} registrados @if($totalClases) · {{ $totalClases }} clases con docente @endif @if($sinClases) · {{ $sinClases }} sin clases @endif
            </span>
        </div>
        @include('teachers._tabla')
    </div>
</div>

@if($fichas->total() > 0 && ($fichas->hasPages() || $fichas->total() < $teachers->count()))
<div class="dc-paginas">
    <span>Mostrando {{ $fichas->firstItem() }}–{{ $fichas->lastItem() }} de {{ $fichas->total() }} docentes
        @if($fichas->total() < $teachers->count()) (filtrados de {{ $teachers->count() }}) @endif</span>
    {{ $fichas->onEachSide(1)->links() }}
</div>
@endif

<div class="dc-vacio card" id="dc-vacio">Ningún docente coincide con los filtros.</div>

@include('partials.compartir-credenciales')

@if($teachers->isNotEmpty())
<script>
(function () {
    const sinAcentos = s => String(s).normalize('NFD').replace(/[̀-ͯ]/g, '').toLowerCase();
    const f = {
        texto: document.getElementById('f-texto'), nivel: document.getElementById('f-nivel'),
        materia: document.getElementById('f-materia'), grupo: document.getElementById('f-grupo'),
    };
    let vista = 'docentes';

    function filtrar() {
        const terminos = sinAcentos(f.texto.value).split(/\s+/).filter(Boolean);
        const coincide = texto => terminos.every(t => sinAcentos(texto).includes(t));
        const nivel = f.nivel.value, materia = f.materia.value, grupo = f.grupo.value;
        let visibles = 0;

        if (vista === 'tabla') {
            const filtrando = !!(nivel || materia || grupo);
            document.querySelector('#vista-tabla .dt-tabla').classList.toggle('dt-filtrando', filtrando);
            document.querySelectorAll('#vista-tabla .dt-item').forEach(el => {
                const d = JSON.parse(el.dataset.filtro);
                const porClase = !filtrando || d.clases.some(c =>
                    (!nivel || c[0] === nivel) && (!materia || c[1] === materia) && (!grupo || c[2] === grupo));
                const ok = porClase && coincide(d.texto);
                el.hidden = !ok;
                if (!ok) return;
                visibles++;
                // Dentro del docente, solo los renglones que cumplen lo elegido
                el.querySelectorAll('.dt-clase').forEach(fila => {
                    let ver = true;
                    if (fila.classList.contains('dt-puesto')) {
                        ver = !materia && !grupo && (!nivel || fila.dataset.niveles.split('|').includes(nivel));
                    } else {
                        ver = (!nivel || fila.dataset.nivel === nivel) && (!materia || fila.dataset.materia === materia)
                            && (!grupo || fila.dataset.etq.split('|').includes(grupo));
                    }
                    fila.dataset.fuera = ver ? '' : '1';
                });
                acomodar(el);
            });
        } else {
            document.querySelectorAll('#vista-docentes .dc-item').forEach(el => {
                const d = JSON.parse(el.dataset.filtro);
                // Nivel, materia y grupo deben cumplirse en una misma clase
                const porClase = (!nivel && !materia && !grupo) || d.clases.some(c =>
                    (!nivel || c[0] === nivel) && (!materia || c[1] === materia) && (!grupo || c[2] === grupo));
                const ok = porClase && coincide(d.texto);
                el.style.display = ok ? '' : 'none';
                if (ok) visibles++;
            });
        }
        const hayFiltro = terminos.length || nivel || materia || grupo;
        document.getElementById('dc-vacio').style.display = hayFiltro && !visibles ? 'block' : 'none';
    }

    const guardada = () => { try { return localStorage.getItem('sic.docentes.vista'); } catch (e) { return null; } };

    // Tabla: decide qué renglones se ven (resumen por nivel o detalle) y pasa las celdas del docente
    // al primer renglón visible, con el rowspan exacto
    function acomodar(cuerpo) {
        const tabla = cuerpo.closest('.dt-tabla');
        const detalle = !cuerpo.querySelector('.dt-s') || cuerpo.classList.contains('dt-abierto') || tabla.classList.contains('dt-filtrando');
        cuerpo.querySelectorAll('.dt-s').forEach(r => { r.hidden = detalle; });
        cuerpo.querySelectorAll('.dt-clase').forEach(r => { r.hidden = !detalle || r.dataset.fuera === '1'; });
        const visibles = [...cuerpo.querySelectorAll('tr')].filter(r => !r.hidden);
        if (!visibles.length) return;
        const izq = cuerpo.querySelector('.dt-d-nombre');
        const der = [...cuerpo.querySelectorAll('.dt-u, .dt-c, .dt-acc')];
        if (izq.parentElement !== visibles[0]) {
            visibles[0].prepend(izq);
            der.forEach(c => visibles[0].append(c));
        }
        [izq, ...der].forEach(c => c.rowSpan = visibles.length);
        cuerpo.style.setProperty('--v', Math.min(visibles.length, 4));
    }

    function cambiarVista(nueva, recordar) {
        vista = nueva === 'tabla' ? 'tabla' : 'docentes';
        document.querySelectorAll('.dc-vista').forEach(b => {
            b.classList.toggle('btn-primary', b.dataset.vista === vista);
            b.classList.toggle('btn-secondary', b.dataset.vista !== vista);
            b.setAttribute('aria-pressed', b.dataset.vista === vista);
        });
        document.getElementById('vista-docentes').style.display = vista === 'docentes' ? '' : 'none';
        document.getElementById('vista-tabla').style.display = vista === 'tabla' ? '' : 'none';
        if (recordar) { try { localStorage.setItem('sic.docentes.vista', vista); } catch (e) {} }
        filtrar();
    }

    // Copiar usuario o contraseña (la contraseña se copia aunque esté oculta)
    document.addEventListener('click', async e => {
        const boton = e.target.closest('.dc-copiar');
        if (!boton) return;
        const ok = await SicCred.copiar(boton.dataset.copiar);
        SicCred.aviso(ok ? boton.dataset.que + (boton.dataset.que === 'Contraseña' ? ' copiada ✓' : ' copiado ✓') : 'No se pudo copiar.');
        if (!ok) return;
        boton.classList.add('ok');
        setTimeout(() => boton.classList.remove('ok'), 1500);
    });

    // Ojito: la contraseña va oculta hasta que se pida verla
    document.addEventListener('click', e => {
        const boton = e.target.closest('.dc-ojo');
        if (!boton) return;
        const campo = boton.parentElement.querySelector('.dc-pass');
        const ver = boton.getAttribute('aria-pressed') !== 'true';
        campo.textContent = ver ? campo.dataset.valor : '••••••••';
        campo.classList.toggle('dc-oculta', !ver);
        boton.setAttribute('aria-pressed', ver);
        boton.title = ver ? 'Ocultar contraseña' : 'Mostrar contraseña';
        boton.setAttribute('aria-label', boton.title);
    });

    // Compacta o con todo el detalle: cada docente por separado, o todos con el interruptor
    const interruptor = document.getElementById('dc-detalle');
    const fichas = [...document.querySelectorAll('#vista-docentes .dc-item')];
    function abrirFicha(ficha, abierta) {
        ficha.classList.toggle('dc-compacta', !abierta);
        const boton = ficha.querySelector('.dc-expandir');
        boton.textContent = abierta ? 'Ocultar detalle ▴' : 'Ver detalle ▾';
        boton.setAttribute('aria-expanded', abierta);
    }
    // El navegador recuerda la preferencia del interruptor (si no lo permite, queda compacta)
    try { interruptor.checked = localStorage.getItem('sic.docentes.detalle') === '1'; } catch (e) {}
    if (interruptor.checked) fichas.forEach(x => abrirFicha(x, true));
    interruptor.addEventListener('change', () => {
        fichas.forEach(x => abrirFicha(x, interruptor.checked));
        try { localStorage.setItem('sic.docentes.detalle', interruptor.checked ? '1' : '0'); } catch (e) {}
    });
    document.getElementById('vista-docentes').addEventListener('click', e => {
        const boton = e.target.closest('.dc-expandir');
        if (!boton) return;
        const ficha = boton.closest('.dc-item');
        abrirFicha(ficha, ficha.classList.contains('dc-compacta'));
    });

    document.querySelectorAll('.dc-vista').forEach(b => b.addEventListener('click', () => cambiarVista(b.dataset.vista, true)));
    // Tabla: los docentes con varias clases se abren y se cierran uno por uno
    document.getElementById('vista-tabla').addEventListener('click', e => {
        const boton = e.target.closest('.dt-mas');
        if (!boton) return;
        const cuerpo = boton.closest('.dt-item');
        const abierto = cuerpo.classList.toggle('dt-abierto');
        boton.textContent = abierto ? 'Ver menos ▴' : 'Ver las ' + boton.dataset.mas + ' clases ▾';
        boton.setAttribute('aria-expanded', abierto);
        acomodar(cuerpo);
    });
    document.querySelectorAll('#vista-tabla .dt-item').forEach(acomodar);
    Object.values(f).forEach(el => el.addEventListener('input', filtrar));
    // Además, se pide al servidor la lista filtrada (busca entre todos los docentes, no solo en esta página)
    const formFiltros = document.getElementById('dc-filtros');
    let esperaFiltro;
    [f.nivel, f.materia, f.grupo].forEach(el => el.addEventListener('change', () => formFiltros.requestSubmit()));
    f.texto.addEventListener('input', () => { clearTimeout(esperaFiltro); esperaFiltro = setTimeout(() => formFiltros.requestSubmit(), 600); });
    formFiltros.addEventListener('submit', () => {
        // Sin parámetros vacíos en la liga
        formFiltros.querySelectorAll('[name]').forEach(el => { el.disabled = el.value === ''; });
    });
    if (f.texto.value) { f.texto.focus(); f.texto.setSelectionRange(f.texto.value.length, f.texto.value.length); }
    filtrar();
    if (guardada() === 'tabla') cambiarVista('tabla');
})();
</script>
@endif
@endsection
