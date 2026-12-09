@extends('layouts.app')

@section('title', 'Alumnos — ' . $school->name)

@section('content')
@if($school->status === 'inactivo')
<div style="background:#fef3c7; border:1px solid #fde68a; color:#92400e; padding:12px 16px;
            border-radius:8px; margin-bottom:16px; font-size:13.5px">
    ⚠️ Este colegio está <strong>inactivo</strong> — actívalo en
    <a href="{{ route('schools.edit', $school) }}" style="color:#92400e; text-decoration:underline">Editar colegio</a>
    para poder agregar alumnos aquí.
</div>
@endif
<div style="display:flex; gap:10px; margin-bottom:24px; align-items:center; flex-wrap:wrap">
    <a href="{{ route('schools.show', $school) }}" class="btn btn-secondary btn-sm">← Regresar</a>
    @puedeGestionar($school)
    @if($school->status !== 'inactivo')
    <a href="{{ route('schools.students.create', $school) }}" class="btn btn-primary">+ Nuevo Alumno</a>
    <button onclick="document.getElementById('modal-excel').style.display='flex'"
            class="btn btn-secondary">📊 Carga masiva Excel/CSV</button>
    <button onclick="document.getElementById('modal-pdf').style.display='flex'"
            class="btn btn-secondary">📄 Carga masiva PDF</button>
    @endif
    @puedeEliminar($school)
    <form method="POST" action="{{ route('schools.students.destroy-all', $school) }}"
          id="form-borrar-todos-alumnos">
        @csrf @method('DELETE')
        <button type="button" class="btn btn-danger"
                onclick="confirmarEliminar('Borrar todos los alumnos', '¿Estás seguro? Esto eliminará TODOS los alumnos de este colegio.', 'form-borrar-todos-alumnos')">
            🗑️ Borrar todos
        </button>
    </form>
    @endpuedeEliminar
    @endpuedeGestionar
    <button type="button"
            id="btn-descargar-por-clase"
            onclick="abrirModalDescargarClases()"
            class="btn btn-secondary"
            @if($clasesDisponibles->isEmpty()) disabled title="No hay alumnos registrados para descargar" @endif>
        📥 Descargar por clase
    </button>
</div>

{{-- Modal Excel --}}
<div id="modal-excel" style="display:none; position:fixed; inset:0; background:rgba(0,0,0,0.5);
     z-index:999; align-items:center; justify-content:center;">
    <div style="background:#fff; border-radius:12px; padding:32px; width:560px; max-width:95%; max-height:90vh; overflow-y:auto; position:relative">
        <button onclick="document.getElementById('modal-excel').style.display='none'"
                style="position:absolute; top:16px; right:16px; background:none; border:none; font-size:20px; cursor:pointer; color:#888">✕</button>

        <h3 style="font-family:'Bricolage Grotesque',sans-serif; margin:0 0 6px">📊 Carga masiva desde Excel/CSV</h3>
        <p style="margin:0 0 20px; font-size:14px; color:var(--text-muted)">
            Puedes subir directamente el mismo <strong>CSV</strong> que usas para dar de alta alumnos en Macmillan
            (columnas <strong>Nombre (s) · Apellidos · Usuario · Password · … · Nivel · Grado · Grupo</strong>),
            o la plantilla clásica de Excel: <strong>Nombre Completo · Usuario · Contraseña</strong>
            (+ opcionalmente <strong>Clase</strong> en columna D). La herramienta detecta el formato automáticamente
            leyendo los encabezados.
        </p>

        <form method="POST" action="{{ route('schools.students.import-excel', $school) }}"
              enctype="multipart/form-data">
            @csrf

            <div class="form-group">
                <label class="form-label">Archivo Excel (.xlsx / .xls) o CSV (.csv) *</label>
                <input type="file" name="excel_file" class="form-control" accept=".xlsx,.xls,.csv" required>
                @error('excel_file')
                    <p style="color:#e74c3c; font-size:12px; margin:4px 0 0">{{ $message }}</p>
                @enderror
            </div>

            <div class="grid-2">
                <div class="form-group">
                    <label class="form-label">Nivel</label>
                    <select name="level" class="form-control">
                        <option value="">-- Selecciona --</option>
                        @forelse($nivelesDelColegio as $nivel)
                            <option value="{{ $nivel }}">{{ $nivel }}</option>
                        @empty
                            <option value="Maternal">Maternal</option>
                            <option value="Preescolar">Preescolar</option>
                            <option value="Primaria">Primaria</option>
                            <option value="Secundaria">Secundaria</option>
                            <option value="Bachillerato">Bachillerato</option>
                            <option value="Universidad">Universidad</option>
                        @endforelse
                    </select>
                </div>
                <div class="form-group">
                    <label class="form-label">Grado <span style="font-size:11px; color:var(--text-muted)">(se aplica a todos si col. D está vacía)</span></label>
                    <input type="text" name="grade" class="form-control" placeholder="Ej: 1°A, 2°B">
                </div>
            </div>

            <div style="background:#f0f9ff; border:1px solid #bae6fd; border-radius:8px; padding:12px; margin-bottom:20px; font-size:13px; color:#0369a1">
                💡 Si el archivo trae Nivel/Grado/Grupo (o Clase) por alumno, esos valores se usan por fila y sobreescriben los campos de arriba.
            <br>Antes de cargar te mostraremos cuántos alumnos son nuevos y cuántos ya existen y se actualizarían (por ejemplo, si cambió su contraseña), para que decidas qué hacer.
            </div>

            <div style="display:flex; gap:10px; justify-content:flex-end">
                <button type="button" onclick="document.getElementById('modal-excel').style.display='none'"
                        class="btn btn-secondary">Cancelar</button>
                <button type="submit" class="btn btn-primary">📤 Importar alumnos</button>
            </div>
        </form>
    </div>
</div>

{{-- Modal PDF --}}
<div id="modal-pdf" style="display:none; position:fixed; inset:0; background:rgba(0,0,0,0.5);
     z-index:999; align-items:center; justify-content:center;">
    <div style="background:#fff; border-radius:12px; padding:32px; width:500px; max-width:90%">
        <h3 style="font-family:'Bricolage Grotesque',sans-serif; margin-bottom:20px">📄 Carga masiva desde PDF</h3>
        <form method="POST" action="{{ route('schools.students.upload-pdf', $school) }}"
              enctype="multipart/form-data">
            @csrf
            <div class="form-group">
                <label class="form-label">Archivo PDF de MEE *</label>
                <input type="file" name="pdf_file" class="form-control" accept=".pdf" required>
                <small style="color:var(--text-muted)">Sube el PDF generado por MEE con usuarios y contraseñas</small>
            </div>
            <div class="grid-2">
                <div class="form-group">
                    <label class="form-label">Nivel</label>
                    <select name="level" class="form-control">
                        <option value="">-- Selecciona --</option>
                        @forelse($nivelesDelColegio as $nivel)
                            <option value="{{ $nivel }}">{{ $nivel }}</option>
                        @empty
                            {{-- Fallback si el colegio no tiene niveles configurados aún --}}
                            <option value="Maternal">Maternal</option>
                            <option value="Preescolar">Preescolar</option>
                            <option value="Primaria">Primaria</option>
                            <option value="Secundaria">Secundaria</option>
                            <option value="Bachillerato">Bachillerato</option>
                            <option value="Universidad">Universidad</option>
                        @endforelse
                    </select>
                </div>
                <div class="form-group">
                    <label class="form-label">Grado</label>
                    <input type="text" name="grade" class="form-control" placeholder="Ej: 1°A, 2°B">
                </div>
            </div>
            <div style="display:flex; gap:10px; justify-content:flex-end; margin-top:10px">
                <button type="button" onclick="document.getElementById('modal-pdf').style.display='none'"
                        class="btn btn-secondary">Cancelar</button>
                <button type="submit" class="btn btn-primary">📤 Cargar PDF</button>
            </div>
        </form>
    </div>
</div>

{{-- Modal: Descargar alumnos por clase (estilo Global Educa) --}}
<div id="modal-descargar-clases" class="formato-modal-overlay" aria-hidden="true">
    <section class="formato-modal-panel" role="dialog" aria-modal="true" aria-labelledby="descargar-clases-titulo">
        <header class="formato-modal-header">
            <div>
                <span class="formato-modal-kicker">{{ $school->name }}</span>
                <h2 id="descargar-clases-titulo">Descargar alumnos por clase</h2>
                <span class="formato-modal-badge">
                    📚 {{ $clasesDisponibles->count() }} {{ $clasesDisponibles->count() === 1 ? 'clase detectada' : 'clases detectadas' }}
                </span>
            </div>
            <button type="button" class="btn btn-secondary btn-sm" onclick="cerrarModalDescargarClases()" aria-label="Cerrar">✕</button>
        </header>

        <form method="POST" action="{{ route('schools.students.export-by-class', $school) }}" id="form-descargar-clases">
            @csrf
            <input type="hidden" name="modo" id="descargar-clases-modo" value="hojas">

            <div class="formato-modal-scroll">
                <div class="formato-tabs" role="tablist" aria-label="Formato de Excel">
                <button type="button" class="formato-tab is-active" role="tab" aria-selected="true"
                        data-clase-modo="hojas" onclick="cambiarModoClases('hojas', this)">
                    <span aria-hidden="true">📊</span> Excel por hojas
                </button>
                <button type="button" class="formato-tab" role="tab" aria-selected="false"
                        data-clase-modo="unica" onclick="cambiarModoClases('unica', this)">
                    <span aria-hidden="true">📋</span> Excel unificado
                </button>
            </div>
            <p id="descargar-clases-modo-desc" style="margin:-14px 0 16px; font-size:12px; color:var(--text-muted)">
                Genera un archivo Excel con una hoja independiente por cada clase seleccionada.
            </p>

            @if($clasesDisponibles->isEmpty())
                <div class="formato-aviso">
                    <strong>Sin clases disponibles</strong>
                    <p>Este colegio aún no tiene alumnos registrados.</p>
                </div>
            @else
                <div class="clases-toolbar">
                    <div class="clases-search-wrap">
                        <input type="search" id="filtro-clases" class="form-control"
                               placeholder="🔍 Filtrar clase (ej. Primaria, 1°A, azul)..."
                               autocomplete="off" oninput="filtrarClasesModal()">
                    </div>
                    <div class="clases-actions-bar">
                        <div style="display:flex; gap:6px; flex-wrap:wrap">
                            <button type="button" class="btn btn-secondary btn-sm" onclick="seleccionarTodasClases(true)">
                                Seleccionar todas
                            </button>
                            <button type="button" class="btn btn-secondary btn-sm" onclick="seleccionarTodasClases(false)">
                                Limpiar
                            </button>
                        </div>
                        <span id="clases-contador" style="font-size:12px; font-weight:600; color:var(--text-muted)">
                            0 seleccionadas · 0 alumnos
                        </span>
                    </div>
                </div>

                @php
                    $clasesPorNivel = $clasesDisponibles->groupBy('level');
                    $nivelIconos = [
                        'Maternal'     => '🍼',
                        'Preescolar'   => '🎨',
                        'Primaria'     => '📚',
                        'Secundaria'   => '🔬',
                        'Bachillerato' => '🎓',
                        'Preparatoria' => '🎓',
                        'Universidad'  => '🏛️',
                        'Licenciatura' => '🏛️',
                    ];
                @endphp

                <div id="clases-grid" class="niveles-acordeon" role="group" aria-label="Clases disponibles por nivel">
                    @foreach($clasesPorNivel as $nivelNombre => $clasesDelNivel)
                        @php
                            $nivelTotalAlumnos = $clasesDelNivel->sum('total');
                            $nivelIcono = $nivelIconos[$nivelNombre] ?? '📋';
                        @endphp
                        <details class="nivel-grupo" @if($loop->first) open @endif>
                            <summary class="nivel-grupo-header">
                                <div class="nivel-grupo-titulo">
                                    <span class="nivel-chevron" aria-hidden="true">▸</span>
                                    <span>{{ $nivelIcono }}</span>
                                    <strong>{{ $nivelNombre }}</strong>
                                    <span class="nivel-grupo-meta">
                                        {{ $clasesDelNivel->count() }} {{ $clasesDelNivel->count() === 1 ? 'clase' : 'clases' }}
                                        · {{ $nivelTotalAlumnos }} {{ $nivelTotalAlumnos === 1 ? 'alumno' : 'alumnos' }}
                                    </span>
                                </div>
                                <div class="nivel-grupo-acciones" onclick="event.preventDefault(); event.stopPropagation();">
                                    <span class="nivel-sel-badge" hidden></span>
                                    <button type="button" class="nivel-toggle-btn" onclick="alternarNivelClases(this)">
                                        Seleccionar nivel
                                    </button>
                                </div>
                            </summary>
                            <div class="clases-grid">
                                @foreach($clasesDelNivel as $clase)
                                    <label class="formato-opcion clase-card"
                                           data-clase-label="{{ mb_strtolower($clase['label']) }}"
                                           data-clase-total="{{ $clase['total'] }}">
                                        <input type="checkbox"
                                               name="clases[]"
                                               value="{{ $clase['key'] }}"
                                               onchange="actualizarContadorClases()">
                                        <span>
                                            <strong>{{ $clase['label'] }}</strong>
                                            <small>{{ $clase['total'] }} {{ $clase['total'] === 1 ? 'alumno' : 'alumnos' }}</small>
                                        </span>
                                    </label>
                                @endforeach
                            </div>
                        </details>
                    @endforeach
                </div>

                <div id="clases-sin-resultados" style="display:none; text-align:center; padding:24px 12px; color:var(--text-muted); font-size:13px">
                    No hay clases que coincidan con tu búsqueda.
                </div>
            @endif
            </div>

            <footer class="formato-modal-actions">
                <button type="button" class="btn btn-secondary btn-sm" onclick="cerrarModalDescargarClases()">Cancelar</button>
                <button type="submit" id="btn-submit-descargar-clases" class="btn btn-primary btn-sm" disabled>
                    📥 Descargar alumnos
                </button>
            </footer>
        </form>
    </section>
</div>

<style>
    .formato-modal-overlay {
        position:fixed; inset:0; z-index:1200; display:none; align-items:center; justify-content:center;
        padding:14px; background:rgba(24,19,17,.58); backdrop-filter:blur(3px);
    }
    .formato-modal-overlay.is-open { display:flex; }
    .formato-modal-panel {
        position:relative; width:min(640px, 100%); max-height:calc(100vh - 28px); overflow:hidden;
        display:flex; flex-direction:column;
        border:1px solid var(--border); border-radius:12px; background:var(--surface);
        color:var(--text); box-shadow:0 22px 64px rgba(24,19,17,.28);
    }
    .formato-modal-panel::before { content:""; position:absolute; inset:0 0 auto; height:4px; background:var(--accent); z-index:3; }
    .formato-modal-header {
        display:flex; align-items:flex-start; justify-content:space-between; gap:16px;
        padding:22px 24px 14px; border-bottom:1px solid var(--border); flex-shrink:0;
    }
    .formato-modal-kicker { display:block; margin-bottom:3px; color:var(--text-muted); font-size:12px; }
    .formato-modal-badge {
        display:inline-block; margin-top:6px; padding:3px 10px; border-radius:999px; font-size:11.5px;
        font-weight:600; background:#dcfce7; color:#16a34a;
    }
    .formato-modal-header h2 { margin:0; font-family:'Bricolage Grotesque',sans-serif; font-size:20px; }
    .formato-tabs {
        display:grid; grid-template-columns:1fr 1fr; gap:4px; padding:4px; margin-bottom:18px;
        border:1px solid var(--border); border-radius:10px; background:var(--surface2);
    }
    .formato-tab {
        display:flex; align-items:center; justify-content:center; gap:8px; padding:9px 12px;
        border:0; border-radius:7px; background:transparent; color:var(--text-muted);
        font:600 13px 'Inter',sans-serif; cursor:pointer; transition:background .15s, color .15s, box-shadow .15s;
    }
    .formato-tab:hover { color:var(--text); }
    .formato-tab.is-active { background:var(--surface); color:var(--accent); box-shadow:0 1px 4px rgba(24,19,17,.14); }
    .formato-opcion {
        display:flex; align-items:center; gap:10px; padding:10px 12px; border:1px solid var(--border);
        border-radius:8px; background:#fff; cursor:pointer; transition:border-color .15s, background .15s;
    }
    .formato-opcion:hover, .formato-opcion.is-selected { border-color:var(--accent); background:#fff8f6; }
    .formato-opcion input[type="checkbox"] {
        -webkit-appearance:none; appearance:none;
        position:relative; width:18px; height:18px; margin:0; flex:0 0 auto;
        border:1.5px solid #cfc9be; border-radius:5px; background:var(--surface);
        cursor:pointer; transition:border-color .15s, background .15s, box-shadow .15s;
    }
    .formato-opcion:hover input[type="checkbox"] { border-color:var(--accent); }
    .formato-opcion input[type="checkbox"]:focus-visible {
        outline:none; box-shadow:0 0 0 3px rgba(226,35,26,.18);
    }
    .formato-opcion input[type="checkbox"]:checked {
        border-color:var(--accent); background:var(--accent);
        box-shadow:0 1px 3px rgba(226,35,26,.28);
    }
    .formato-opcion input[type="checkbox"]:checked::after {
        content:""; position:absolute; left:5px; top:1.5px;
        width:5px; height:9px;
        border:solid #fff; border-width:0 2px 2px 0;
        transform:rotate(42deg);
    }
    .formato-opcion span { display:grid; gap:2px; min-width:0; }
    .formato-opcion strong { font-size:13.5px; white-space:nowrap; overflow:hidden; text-overflow:ellipsis; }
    .formato-opcion small { color:var(--text-muted); font-size:12px; }
    .formato-aviso {
        padding:16px; border:1px solid var(--border); border-left:4px solid var(--accent);
        border-radius:8px; background:var(--surface2);
    }
    .formato-aviso strong { display:block; margin-bottom:4px; font-size:14px; }
    .formato-aviso p { margin:0; color:var(--text-muted); font-size:13px; }
    .formato-modal-actions {
        display:flex; justify-content:flex-end; gap:8px; flex-shrink:0;
        background:var(--surface); padding:12px 24px 18px; border-top:1px solid var(--border);
    }
    #form-descargar-clases { display:flex; flex-direction:column; flex:1; min-height:0; }
    .formato-modal-scroll {
        flex:1; min-height:0; overflow-y:auto; padding:16px 18px 16px 24px;
        scrollbar-width:thin; scrollbar-color:#d6d1c8 transparent;
    }
    .formato-modal-scroll::-webkit-scrollbar { width:6px; }
    .formato-modal-scroll::-webkit-scrollbar-track { background:transparent; margin:8px 0; }
    .formato-modal-scroll::-webkit-scrollbar-thumb { background:#d6d1c8; border-radius:999px; }
    .formato-modal-scroll::-webkit-scrollbar-thumb:hover { background:#b8b1a6; }
    .formato-modal-scroll::-webkit-scrollbar-button { display:none; height:0; width:0; }
    .clases-toolbar { display:flex; flex-direction:column; gap:8px; margin-bottom:10px; }
    .clases-actions-bar { display:flex; align-items:center; justify-content:space-between; gap:10px; flex-wrap:wrap; }
    .niveles-acordeon {
        display:flex; flex-direction:column; gap:8px;
    }
    .nivel-grupo {
        border:1px solid var(--border); border-radius:10px; background:#fff; overflow:hidden; flex-shrink:0;
    }
    .nivel-grupo-header {
        list-style:none; display:flex; align-items:center; justify-content:space-between; gap:10px;
        padding:10px 14px; background:var(--surface2); cursor:pointer; user-select:none;
        transition:background .15s;
    }
    .nivel-grupo-header::-webkit-details-marker { display:none; }
    .nivel-grupo-header:hover { background:#ebe6dc; }
    .nivel-grupo-titulo { display:flex; align-items:center; gap:8px; min-width:0; flex-wrap:wrap; }
    .nivel-grupo-titulo strong { font-size:13.5px; color:var(--text); }
    .nivel-grupo-meta { font-size:11.5px; color:var(--text-muted); }
    .nivel-chevron {
        display:inline-block; font-size:12px; color:var(--text-muted); transition:transform .15s;
    }
    .nivel-grupo[open] .nivel-chevron { transform:rotate(90deg); color:var(--accent); }
    .nivel-grupo-acciones { display:flex; align-items:center; gap:6px; flex-shrink:0; }
    .nivel-sel-badge {
        padding:2px 8px; border-radius:999px; font-size:11px; font-weight:600;
        background:#fee2e2; color:var(--accent);
    }
    .nivel-toggle-btn {
        padding:4px 9px; border:1px solid var(--border); border-radius:6px; background:#fff;
        color:var(--text-muted); font-size:11.5px; font-weight:600; cursor:pointer; transition:all .15s;
    }
    .nivel-toggle-btn:hover { border-color:var(--accent); color:var(--accent); }
    .clases-grid {
        display:grid; grid-template-columns:repeat(auto-fill, minmax(210px, 1fr)); gap:8px;
        padding:12px; border-top:1px solid var(--border);
    }
    #btn-submit-descargar-clases:disabled { opacity:.55; cursor:not-allowed; }
</style>

@if(session('error'))
    <div class="alert alert-danger">❌ {{ session('error') }}</div>
@endif

@if(session('carga_alumnos'))
    @include('students._resumen-carga', ['carga' => session('carga_alumnos')])
@endif
{{-- Resumen y clases formadas --}}
@include('partials.clases-estilos')
@include('partials.compartir-credenciales')
@include('partials.copiar-al-clic')
<style>
    .cf-nivel + .cf-nivel { border-top:1px solid var(--border); }
    .cf-resumen { display:flex; align-items:center; gap:12px; padding:10px 20px; cursor:pointer; list-style:none; }
    .cf-resumen::-webkit-details-marker { display:none; }
    .cf-resumen:hover { background:var(--surface2); }
    .cf-flecha { color:var(--text-muted); font-size:12px; transition:transform .15s; }
    .cf-nivel[open] > .cf-resumen .cf-flecha { transform:rotate(90deg); color:var(--accent); }
    .cf-nombre { flex:1; min-width:0; display:flex; flex-wrap:wrap; align-items:baseline; gap:2px 10px; font:600 14px 'Bricolage Grotesque',sans-serif; color:var(--text); }
    .cf-nombre small { font:400 12px 'Inter',sans-serif; color:var(--text-muted); }
    .cf-cuerpo { padding:2px 20px 12px; }
    .cf-chips { display:flex; flex-wrap:wrap; gap:8px; max-height:200px; overflow-y:auto; overscroll-behavior:contain; scrollbar-width:thin; }
    .cf-fila { display:flex; align-items:center; gap:6px; max-width:100%; padding:4px 5px 4px 10px; border:1px solid var(--border); border-radius:10px; background:var(--surface); }
    .cf-grupo { min-width:0; display:flex; flex-wrap:wrap; gap:4px; }
    .cf-grado { flex:none; font-size:12px; font-weight:700; color:var(--text-muted); white-space:nowrap; }
    .cf-info { display:flex; flex-wrap:wrap; align-items:baseline; gap:4px 18px; margin-top:8px; padding:8px 12px; border-left:3px solid var(--accent); border-radius:6px; background:var(--surface2); font-size:12.5px; color:var(--text); }
    .cf-info[hidden] { display:none; }
    .cf-info em { margin-right:5px; font-style:normal; color:var(--text-muted); }
    .cf-chip { max-width:100%; }
    .cf-chip b { overflow:hidden; text-overflow:ellipsis; }
    .cf-chip[hidden], .cf-fila[hidden], .cf-nivel[hidden] { display:none; }
    #cf-buscar { width:auto; flex:1 1 220px; max-width:300px; }
    #cf-nada { margin:0; padding:16px 20px; font-size:13px; color:var(--text-muted); }
    #cf-nada[hidden] { display:none; }
    .cf-chip { display:inline-flex; align-items:center; gap:6px; padding:3px 4px 3px 10px; border:1px solid var(--border); border-radius:20px; background:#fff; color:var(--text); font-size:12.5px; text-decoration:none; white-space:nowrap; transition:all .15s; }
    .cf-chip:hover { border-color:var(--accent); color:var(--accent); }
    .cf-chip i { min-width:22px; padding:1px 6px; border-radius:20px; background:var(--surface2); color:var(--text-muted); font-style:normal; font-size:11px; text-align:center; }
    .cf-chip.activa { background:var(--accent); border-color:var(--accent); color:#fff; }
    .cf-chip.activa i { background:rgba(255,255,255,.25); color:#fff; }

    .al-filtros { display:flex; flex-wrap:wrap; gap:10px; align-items:center; }
    .al-filtros > .form-control { width:auto; flex:1 1 170px; max-width:230px; }
    .al-filtros > .al-buscar { flex:2 1 260px; max-width:420px; }
    .al-mostrar { display:flex; align-items:center; gap:8px; margin-left:auto; font-size:13px; color:var(--text-muted); white-space:nowrap; }
    .al-mostrar select { width:auto; padding:6px 10px; }
    #f-limpiar[hidden] { display:none; }
    #lista-alumnos.cargando { opacity:.55; transition:opacity .15s; }

    @media (max-width:700px) {
        .cf-resumen { padding:11px 14px; }
        .cf-cuerpo { padding:2px 14px 12px; }
        #cf-buscar { flex:1 1 100%; max-width:none; }
        .al-filtros > .form-control, .al-filtros > .al-buscar { flex:1 1 100%; max-width:none; }
        .al-mostrar { margin-left:0; }
    }
</style>
@if($totalAlumnos > 0)
{{-- Clases formadas: una línea por nivel; el detalle con docentes se despliega --}}
<div class="card" id="clases-formadas" style="margin-bottom:20px">
    <div class="card-header" style="gap:8px; flex-wrap:wrap">
        <span class="card-title">🏫 Clases formadas ({{ $clasesDisponibles->count() }})</span>
        <span style="font-size:12px; color:var(--text-muted)">Abre un nivel y toca un grupo para filtrar y ver sus docentes</span>
        @if($clasesDisponibles->count() > 20)
            <input type="search" id="cf-buscar" class="form-control" autocomplete="off" placeholder="🔍 Buscar clase o salón (ej. 3B, Oruga)" aria-label="Buscar clase o salón">
        @endif
    </div>
    <p id="cf-nada" hidden>No hay clases con ese nombre.</p>
    @foreach($nivelesFormados as $nivel => $clasesDelNivelFormadas)
        @php $estilo = \App\Helpers\Clases::estiloNivel($nivel); @endphp
        @php
            // Un bloque por grado; los salones con nombre van aparte
            $filas = $clasesDelNivelFormadas
                ->groupBy(function ($c) {
                    $grado = \App\Helpers\Clases::gradoYGrupo($c['grade'])[0];

                    return $grado !== '' ? \App\Helpers\Clases::etiquetaGrado($grado) : 'Otros';
                })
                ->sortBy(fn ($lista, $titulo) => $titulo === 'Otros' ? 999 : (int) $titulo);
            $conActiva = $claseActiva && $clasesDelNivelFormadas->contains('key', $claseActiva['key']);
        @endphp
        <details class="cf-nivel" @if($conActiva) open @endif>
            <summary class="cf-resumen">
                <span class="cf-flecha" aria-hidden="true">▸</span>
                <span class="cf-nombre">{{ $estilo['icono'] }} {{ $nivel }}
                    <small>{{ $clasesDelNivelFormadas->count() }} {{ $clasesDelNivelFormadas->count() === 1 ? 'clase' : 'clases' }} · {{ $clasesDelNivelFormadas->sum('total') }} alumnos</small>
                </span>
            </summary>
            <div class="cf-cuerpo">
                <div class="cf-chips">
                    @foreach($filas as $titulo => $lista)
                        <div class="cf-fila">
                            <span class="cf-grado">{{ $titulo }}</span>
                            <span class="cf-grupo">
                                @foreach($lista as $clase)
                                    @php $activa = $claseActiva && $claseActiva['key'] === $clase['key']; @endphp
                                    <a class="cf-chip {{ $activa ? 'activa' : '' }}" data-clase="{{ $clase['key'] }}" aria-pressed="{{ $activa ? 'true' : 'false' }}"
                                       data-nombre="{{ $clase['grade'] }}"
                                       title="{{ $clase['grade'] }} · {{ $clase['total'] }} {{ $clase['total'] === 1 ? 'alumno' : 'alumnos' }}"
                                       href="{{ route('schools.students.index', [$school, 'clase' => $activa ? null : $clase['key'], 'per_page' => $perPage]) }}">
                                        @php [$g, $letra] = \App\Helpers\Clases::gradoYGrupo($clase['grade']); @endphp
                                        <b>{{ $g !== '' && $letra !== '' ? $letra : $clase['grade'] }}</b><i>{{ $clase['total'] }}</i>
                                    </a>
                                @endforeach
                            </span>
                        </div>
                    @endforeach
                </div>
                @foreach($clasesDelNivelFormadas as $clase)
                    @php $suyos = \App\Helpers\Clases::docentesDeAlumno($docentesPorClase, $clase['level_val'], $clase['grade_val']); @endphp
                    <div class="cf-info" data-detalle="{{ $clase['key'] }}" @if(!$claseActiva || $claseActiva['key'] !== $clase['key']) hidden @endif>
                        <b>{{ $clase['grade'] }} · {{ $clase['total'] }} {{ $clase['total'] === 1 ? 'alumno' : 'alumnos' }}</b>
                        @forelse($suyos as $docente)
                            <span><em>{{ implode(', ', array_unique($docente['materias'])) ?: 'Docente' }}:</em>{{ $docente['nombre'] }}</span>
                        @empty
                            <span><em>Sin docente asignado</em></span>
                        @endforelse
                    </div>
                @endforeach
            </div>
        </details>
    @endforeach
</div>
@endif

{{-- Buscador, filtros y paginación --}}
<div class="card" style="margin-bottom:20px">
    <div class="card-body" style="padding:16px 24px">
        <div class="al-filtros">
            <input type="search" id="buscador" class="form-control al-buscar" value="{{ $q }}" autocomplete="off"
                   placeholder="🔍 Buscar por nombre, apellido o usuario MEE...">
            @if($totalAlumnos > 0)
                <select id="f-nivel" class="form-control" aria-label="Nivel">
                    <option value="">Todos los niveles</option>
                    @foreach($nivelesFormados as $nivel => $lista)
                        <option value="{{ $nivel }}" @selected($nivelActivo === $nivel)>{{ $nivel }} ({{ $lista->sum('total') }})</option>
                    @endforeach
                </select>
                <select id="f-clase" class="form-control" aria-label="Grado y grupo">
                    <option value="">Todos los grados y grupos</option>
                    @foreach($nivelesFormados as $nivel => $lista)
                        <optgroup label="{{ $nivel }}">
                            @foreach($lista as $clase)
                                <option value="{{ $clase['key'] }}" data-nivel="{{ $nivel }}" @selected($claseActiva && $claseActiva['key'] === $clase['key'])>{{ $clase['grade'] }} · {{ $nivel }} ({{ $clase['total'] }})</option>
                            @endforeach
                        </optgroup>
                    @endforeach
                </select>
                <button type="button" id="f-limpiar" class="btn btn-secondary btn-sm" @if($q === '' && $nivelActivo === '') hidden @endif>✕ Limpiar filtros</button>
            @endif
            <form method="GET" class="al-mostrar">
                <input type="hidden" name="q" id="per_page_q" value="{{ $q }}">
                <input type="hidden" name="clase" id="per_page_clase" value="{{ $claseActiva['key'] ?? '' }}">
                <input type="hidden" name="nivel" id="per_page_nivel" value="{{ $claseActiva ? '' : $nivelActivo }}">
                <label for="per_page">Mostrar</label>
                <select name="per_page" id="per_page" class="form-control" onchange="this.form.submit()">
                    @foreach([50, 100, 200] as $opcion)
                        <option value="{{ $opcion }}" @selected($perPage == $opcion)>{{ $opcion }}</option>
                    @endforeach
                </select>
                <span>por página</span>
            </form>
        </div>
    </div>
</div>
<style>
    .al-acciones { display:flex; align-items:center; gap:6px; }
    .al-acciones form { margin:0; }
    .al-acciones .btn { display:inline-flex; gap:0; align-items:center; justify-content:center; min-width:34px; min-height:32px; white-space:nowrap; }
    .al-acciones .al-admin { background:#eff6ff; color:#2563eb; border:1px solid #bfdbfe; }
    .al-texto { display:none; }
    .al-tabla th, .al-tabla td { padding-left:10px; padding-right:10px; }
    .al-contenedor { container-type:inline-size; }
    /* Si la tabla ya no cabe (laptop chica, tableta o teléfono), cada alumno pasa a ser un bloque */
    @container (max-width:930px) {
        .al-tabla thead { display:none; }
        .al-tabla, .al-tabla tbody { display:block; width:100%; }
        .al-tabla tr { display:grid; grid-template-columns:repeat(6, minmax(0, 1fr)); padding:10px 0; border-bottom:1px solid var(--border); }
        .al-tabla td { display:flex; gap:10px; align-items:center; min-width:0; border:0; padding:3px 14px; }
        .al-tabla td { grid-column:span 2; }
        .al-tabla td[data-col="Usuario"], .al-tabla td[data-col="Contraseña"] { grid-column:span 3; }
        .al-tabla td:first-child, .al-tabla td:last-child { grid-column:1 / -1; }
        .al-tabla td[data-col] > div { flex:1; min-width:0; }
        .al-tabla td[data-col]::before { content:attr(data-col); width:76px; flex:none; font-size:10.5px; font-weight:700; text-transform:uppercase; color:var(--text-muted); }
        .al-acciones { flex-wrap:wrap; }
        .al-texto { display:inline; white-space:pre; }
    }
    @container (max-width:560px) {
        .al-tabla tr { grid-template-columns:minmax(0, 1fr); }
        .al-tabla tr td { grid-column:1 / -1; }
        .al-acciones { display:grid; grid-template-columns:1fr 1fr; width:100%; }
        .al-acciones .btn { width:100%; min-height:36px; }
    }
</style>
<div class="card" id="lista-alumnos">
    <div class="card-header">
        <span class="card-title">👨‍🎓 Alumnos — {{ $school->name }}</span>
        <span id="alumnos-resumen" style="font-size:13px; color:var(--text-muted)">
            @php $filtrado = $q !== '' || $nivelActivo !== ''; @endphp
            {{ $students->total() }} {{ $filtrado ? ($students->total() === 1 ? 'resultado' : 'resultados') : 'registrados' }}
            @if($students->lastPage() > 1)
                · página {{ $students->currentPage() }} de {{ $students->lastPage() }}
            @endif
        </span>
    </div>
    <div class="al-contenedor">
    <table class="table al-tabla">
        <thead>
            <tr>
                <th>Nombre</th>
                <th>Nivel</th>
                <th>Grado</th>
                <th>Grupo</th>
                <th>Usuario MEE</th>
                <th>Contraseña MEE</th>
                <th>Acciones</th>
            </tr>
        </thead>
        <tbody id="alumnos-tbody">
            @forelse($students as $student)
            <tr>
                <td><strong>{{ $student->name }} {{ $student->last_name }}</strong></td>
                <td data-col="Nivel">
                    @if($student->level)
                        <span class="badge badge-info">{{ $student->level }}</span>
                    @else
                        <span style="color:var(--text-muted)">—</span>
                    @endif
                </td>
                @php [$grado, $grupo] = \App\Helpers\Clases::gradoYGrupo($student->grade); @endphp
                <td data-col="Grado">{{ $grado !== '' ? \App\Helpers\Clases::etiquetaGrado($grado) : '—' }}</td>
                <td data-col="Grupo">{{ $grupo !== '' ? $grupo : '—' }}</td>
                <td data-col="Usuario">
                    @if($student->mee_username)
                    <div class="sic-copia" role="button" tabindex="0" data-copiar="{{ $student->mee_username }}" data-que="Usuario" title="Clic para copiar el usuario">
                        <span class="sic-copia-valor">{{ $student->mee_username }}</span>
                        <span class="sic-copia-ico"><svg class="ico-copiar" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="9" y="9" width="13" height="13" rx="2"/><path d="M5 15H4a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2h9a2 2 0 0 1 2 2v1"/></svg><svg class="ico-listo" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"/></svg><span class="sic-copia-txt"></span></span>
                    </div>
                    @else
                        <span style="color:var(--text-muted)">—</span>
                    @endif
                </td>
                <td data-col="Contraseña" style="font-size:13px">
                    <div style="display:flex; align-items:center; gap:6px">
                        @if($student->mee_password)
                        <div class="sic-copia" role="button" tabindex="0" data-copiar="{{ $student->mee_password }}" data-que="Contraseña" title="Clic para copiar la contraseña">
                            <span class="sic-copia-valor pwd-dots">••••••••</span>
                            <span class="sic-copia-valor pwd-real" style="display:none">{{ $student->mee_password }}</span>
                            <span class="sic-copia-ico"><svg class="ico-copiar" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="9" y="9" width="13" height="13" rx="2"/><path d="M5 15H4a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2h9a2 2 0 0 1 2 2v1"/></svg><svg class="ico-listo" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"/></svg><span class="sic-copia-txt"></span></span>
                        </div>
                        @else
                            <span class="pwd-dots" style="color:var(--text-muted)">—</span><span class="pwd-real" style="display:none"></span>
                        @endif
                        <button type="button" class="pwd-toggle"
                                style="background:none; border:none; cursor:pointer; padding:2px; line-height:1; color:var(--text-muted)"
                                title="Mostrar / ocultar contraseña">
                            <svg class="icon-eye" xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/>
                            </svg>
                        </button>
                    </div>
                </td>
                <td>
                    <div class="al-acciones">
                    <span data-cred="{{ json_encode(\App\Helpers\Clases::credencialesAlumno($student, $school->name)) }}">
                        <button type="button" class="btn btn-secondary btn-sm" data-cred-accion="menu" title="Compartir accesos" aria-label="Compartir accesos">📤<span class="al-texto"> Compartir</span></button>
                    </span>
                    @puedeGestionar($school)
                        <a href="{{ route('students.edit', $student) }}" class="btn btn-secondary btn-sm" title="Editar" aria-label="Editar">✏️<span class="al-texto"> Editar</span></a>
                        <a href="https://adminservices.macmillaneducacion.com/" target="_blank" rel="noopener"
                           class="btn btn-sm al-admin" title="Admin Servicios" aria-label="Admin Servicios">Admin<span class="al-texto"> Servicios</span></a>
                        @puedeEliminar($school)
                        <form method="POST" action="{{ route('students.destroy', $student) }}"
                              id="form-eliminar-alumno-{{ $student->id }}">
                            @csrf @method('DELETE')
                            <button type="button" class="btn btn-danger btn-sm" title="Eliminar" aria-label="Eliminar"
                                    onclick="confirmarEliminar('Eliminar alumno', '¿Deseas eliminar a {{ addslashes($student->name) }} {{ addslashes($student->last_name) }}? Esta acción no se puede deshacer.', 'form-eliminar-alumno-{{ $student->id }}')">🗑️<span class="al-texto"> Eliminar</span></button>
                        </form>
                        @endpuedeEliminar
                    @endpuedeGestionar
                    </div>
                </td>
            </tr>
            @empty
            <tr>
                <td colspan="7" style="text-align:center; color:var(--text-muted); padding:40px">
                    @if($q !== '')
                        No se encontró ningún alumno con "{{ $q }}" en este colegio.
                    @else
                        No hay alumnos registrados.
                        <a href="{{ route('schools.students.create', $school) }}">Agrega uno</a>,
                        usa la <strong>carga masiva Excel</strong> o la <strong>carga masiva PDF</strong>.
                    @endif
                </td>
            </tr>
            @endforelse
        </tbody>
    </table>
    </div>

    <div id="alumnos-paginador">
    @if($students->lastPage() > 1)
    <div style="display:flex; align-items:center; justify-content:center; gap:10px; padding:16px; border-top:1px solid var(--border, #e5e7eb)">
        @if($students->onFirstPage())
            <span class="btn btn-secondary btn-sm" style="opacity:.5; cursor:default">← Anterior</span>
        @else
            <a href="{{ $students->previousPageUrl() }}" class="btn btn-secondary btn-sm">← Anterior</a>
        @endif

        <span style="font-size:13px; color:var(--text-muted)">
            Página {{ $students->currentPage() }} de {{ $students->lastPage() }}
        </span>

        @if($students->hasMorePages())
            <a href="{{ $students->nextPageUrl() }}" class="btn btn-secondary btn-sm">Siguiente →</a>
        @else
            <span class="btn btn-secondary btn-sm" style="opacity:.5; cursor:default">Siguiente →</span>
        @endif
    </div>
    @endif
    </div>
</div>


<script>
// ===== Buscador y filtros: consultan todos los alumnos del colegio sin recargar la página =====
const buscador = document.getElementById('buscador');
const perPageQ = document.getElementById('per_page_q');
const filtroNivel = document.getElementById('f-nivel');
const filtroClase = document.getElementById('f-clase');
const botonLimpiar = document.getElementById('f-limpiar');
let esperaBusqueda = null;
let peticionBusqueda = null;

function pintarFiltros() {
    const clase = filtroClase?.value || '', nivel = filtroNivel?.value || '';
    document.querySelectorAll('#clases-formadas [data-clase]').forEach(el => {
        const activa = el.dataset.clase === clase;
        el.classList.toggle('activa', activa);
        if (el.hasAttribute('aria-pressed')) el.setAttribute('aria-pressed', activa);
    });
    document.querySelectorAll('#clases-formadas .cf-info').forEach(el => {
        el.hidden = el.dataset.detalle !== clase;
        if (!el.hidden) el.closest('.cf-nivel').open = true;
    });
    document.getElementById('per_page_clase').value = clase;
    document.getElementById('per_page_nivel').value = clase ? '' : nivel;
    perPageQ.value = buscador.value.trim();
    if (botonLimpiar) botonLimpiar.hidden = !(clase || nivel || buscador.value.trim());
}

async function buscarAlumnos() {
    pintarFiltros();
    const url = new URL(window.location.href);
    url.hash = '';
    url.searchParams.delete('page');
    const valores = { q: buscador.value.trim(), clase: filtroClase?.value || '', nivel: filtroClase?.value ? '' : filtroNivel?.value || '' };
    Object.entries(valores).forEach(([k, v]) => v ? url.searchParams.set(k, v) : url.searchParams.delete(k));

    peticionBusqueda?.abort();
    peticionBusqueda = new AbortController();
    const lista = document.getElementById('lista-alumnos');
    lista.classList.add('cargando');

    try {
        const respuesta = await fetch(url, { credentials: 'same-origin', signal: peticionBusqueda.signal });
        const doc = new DOMParser().parseFromString(await respuesta.text(), 'text/html');
        const partes = ['alumnos-tbody', 'alumnos-resumen', 'alumnos-paginador'];
        if (!respuesta.ok || partes.some(id => !doc.getElementById(id))) throw new Error('respuesta inesperada');

        partes.forEach(id => { document.getElementById(id).innerHTML = doc.getElementById(id).innerHTML; });
        history.replaceState(null, '', url);
        lista.classList.remove('cargando');
    } catch (error) {
        if (error.name !== 'AbortError') window.location.href = url; // ej. la sesión expiró
    }
}

// Buscador de clases formadas: sin acentos ni símbolos ("3b" encuentra "3°B")
const sinSignos = s => s.normalize('NFD').replace(/[\u0300-\u036f]/g, '').toLowerCase().replace(/[°º\s]/g, '');
document.getElementById('cf-buscar')?.addEventListener('input', e => {
    const busca = sinSignos(e.target.value);
    let hay = false;
    document.querySelectorAll('#clases-formadas [data-nombre]').forEach(el => { el.hidden = busca !== '' && !sinSignos(el.dataset.nombre).includes(busca); });
    document.querySelectorAll('#clases-formadas .cf-fila').forEach(f => { f.hidden = !f.querySelector('.cf-chip:not([hidden])'); });
    document.querySelectorAll('#clases-formadas .cf-nivel').forEach(n => { n.hidden = !n.querySelector('.cf-chip:not([hidden])'); hay ||= !n.hidden;
        // Al buscar se abren los niveles con coincidencias; al borrar vuelven como estaban
        if (busca !== '') { n.dataset.antes ??= n.open ? '1' : ''; n.open = !n.hidden; }
        else if (n.dataset.antes !== undefined) { n.open = n.dataset.antes === '1'; delete n.dataset.antes; }
    });
    document.getElementById('cf-nada').hidden = hay;
});

// Tocar un grupo (etiqueta o tarjeta) filtra; tocarlo otra vez quita el filtro
document.getElementById('clases-formadas')?.addEventListener('click', e => {
    const enlace = e.target.closest('[data-clase]');
    if (!enlace || e.ctrlKey || e.metaKey || e.shiftKey) return;
    e.preventDefault();
    const quitar = filtroClase.value === enlace.dataset.clase;
    filtroClase.value = quitar ? '' : enlace.dataset.clase;
    filtroNivel.value = quitar ? '' : filtroClase.selectedOptions[0].dataset.nivel;
    buscarAlumnos();
});

// El nivel acota la lista de grupos; elegir un grupo marca su nivel
function acotarClases() {
    filtroClase?.querySelectorAll('optgroup').forEach(g => {
        g.hidden = g.disabled = Boolean(filtroNivel.value) && g.label !== filtroNivel.value;
    });
}
filtroNivel?.addEventListener('change', () => { filtroClase.value = ''; acotarClases(); buscarAlumnos(); });
filtroClase?.addEventListener('change', () => {
    if (filtroClase.value) filtroNivel.value = filtroClase.selectedOptions[0].dataset.nivel;
    acotarClases();
    buscarAlumnos();
});
document.getElementById('clases-formadas')?.addEventListener('click', () => acotarClases());
botonLimpiar?.addEventListener('click', () => {
    buscador.value = ''; filtroNivel.value = ''; filtroClase.value = '';
    acotarClases();
    buscarAlumnos();
});
acotarClases();

buscador.addEventListener('input', function () {
    clearTimeout(esperaBusqueda);
    esperaBusqueda = setTimeout(buscarAlumnos, 300);
});
buscador.addEventListener('keydown', function (e) {
    if (e.key !== 'Enter') return;
    e.preventDefault();
    clearTimeout(esperaBusqueda);
    buscarAlumnos();
});

buscador.focus();
buscador.setSelectionRange(buscador.value.length, buscador.value.length);

// ===== Mostrar / ocultar contraseñas =====
// Delegado en el tbody porque las filas se reemplazan al buscar
document.getElementById('alumnos-tbody').addEventListener('click', function (e) {
    const btn = e.target.closest('.pwd-toggle');
    if (!btn) return;

    const cont = btn.parentElement;
    const dots = cont.querySelector('.pwd-dots');
    const real = cont.querySelector('.pwd-real');

    const eyeOpen = `<svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>`;
    const eyeOff  = `<svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24"/><line x1="1" y1="1" x2="23" y2="23"/></svg>`;

    if (real.style.display === 'none') {
        real.style.display = '';
        dots.style.display = 'none';
        btn.innerHTML = eyeOff;   // contraseña visible → mostrar ojo tachado
    } else {
        real.style.display = 'none';
        dots.style.display = '';
        btn.innerHTML = eyeOpen;  // contraseña oculta → mostrar ojo normal
    }
});

// ===== Modal: Descargar alumnos por clase =====
const modalClases = document.getElementById('modal-descargar-clases');

function abrirModalDescargarClases() {
    if (!modalClases) return;
    modalClases.classList.add('is-open');
    modalClases.setAttribute('aria-hidden', 'false');
    const filtro = document.getElementById('filtro-clases');
    if (filtro) setTimeout(() => filtro.focus(), 50);
    actualizarContadorClases();
}

function cerrarModalDescargarClases() {
    if (!modalClases) return;
    modalClases.classList.remove('is-open');
    modalClases.setAttribute('aria-hidden', 'true');
}

if (modalClases) {
    modalClases.addEventListener('click', function (e) {
        if (e.target === modalClases) cerrarModalDescargarClases();
    });
    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape' && modalClases.classList.contains('is-open')) {
            cerrarModalDescargarClases();
        }
    });
}

function cambiarModoClases(modo, btn) {
    document.getElementById('descargar-clases-modo').value = modo;
    document.querySelectorAll('[data-clase-modo]').forEach(el => {
        const activo = el === btn;
        el.classList.toggle('is-active', activo);
        el.setAttribute('aria-selected', activo ? 'true' : 'false');
    });
    const desc = document.getElementById('descargar-clases-modo-desc');
    if (desc) {
        desc.textContent = modo === 'unica'
            ? 'Genera un archivo Excel con todos los alumnos seleccionados en una sola hoja.'
            : 'Genera un archivo Excel con una hoja independiente por cada clase seleccionada.';
    }
}

function actualizarContadorClases() {
    const cards = document.querySelectorAll('#clases-grid .clase-card');
    let seleccionadas = 0;
    let totalAlumnos = 0;

    cards.forEach(card => {
        const cb = card.querySelector('input[type="checkbox"]');
        const checked = cb && cb.checked;
        card.classList.toggle('is-selected', Boolean(checked));
        if (checked) {
            seleccionadas++;
            totalAlumnos += parseInt(card.dataset.claseTotal || '0', 10);
        }
    });

    document.querySelectorAll('#clases-grid .nivel-grupo').forEach(grupo => {
        const visibles = Array.from(grupo.querySelectorAll('.clase-card')).filter(c => c.style.display !== 'none');
        const marcadas = visibles.filter(c => c.querySelector('input[type="checkbox"]')?.checked).length;
        const badge = grupo.querySelector('.nivel-sel-badge');
        const btn = grupo.querySelector('.nivel-toggle-btn');
        if (badge) {
            badge.hidden = marcadas === 0;
            badge.textContent = `${marcadas} sel.`;
        }
        if (btn) {
            const todasMarcadas = visibles.length > 0 && marcadas === visibles.length;
            btn.textContent = todasMarcadas ? 'Quitar nivel' : 'Seleccionar nivel';
        }
    });

    const contador = document.getElementById('clases-contador');
    if (contador) {
        const labelClases = seleccionadas === 1 ? 'seleccionada' : 'seleccionadas';
        const labelAlumnos = totalAlumnos === 1 ? 'alumno' : 'alumnos';
        contador.textContent = `${seleccionadas} ${labelClases} · ${totalAlumnos} ${labelAlumnos}`;
    }

    const submitBtn = document.getElementById('btn-submit-descargar-clases');
    if (submitBtn) {
        submitBtn.disabled = seleccionadas === 0;
    }
}

function alternarNivelClases(btn) {
    const grupo = btn.closest('.nivel-grupo');
    if (!grupo) return;
    const visibles = Array.from(grupo.querySelectorAll('.clase-card')).filter(c => c.style.display !== 'none');
    const todasMarcadas = visibles.length > 0 && visibles.every(c => c.querySelector('input[type="checkbox"]')?.checked);
    visibles.forEach(card => {
        const cb = card.querySelector('input[type="checkbox"]');
        if (cb) cb.checked = !todasMarcadas;
    });
    if (!todasMarcadas) grupo.open = true;
    actualizarContadorClases();
}

function seleccionarTodasClases(marcar) {
    document.querySelectorAll('#clases-grid .clase-card').forEach(card => {
        if (card.style.display === 'none') return;
        const cb = card.querySelector('input[type="checkbox"]');
        if (cb) cb.checked = marcar;
    });
    actualizarContadorClases();
}

function filtrarClasesModal() {
    const q = (document.getElementById('filtro-clases')?.value || '').trim().toLowerCase();
    let visibles = 0;

    document.querySelectorAll('#clases-grid .nivel-grupo').forEach(grupo => {
        let visiblesEnNivel = 0;
        grupo.querySelectorAll('.clase-card').forEach(card => {
            const match = !q || (card.dataset.claseLabel || '').includes(q);
            card.style.display = match ? '' : 'none';
            if (match) {
                visibles++;
                visiblesEnNivel++;
            }
        });
        grupo.style.display = visiblesEnNivel > 0 ? '' : 'none';
        if (q && visiblesEnNivel > 0) grupo.open = true;
    });

    const vacio = document.getElementById('clases-sin-resultados');
    if (vacio) vacio.style.display = visibles === 0 ? '' : 'none';
    actualizarContadorClases();
}
</script>
@endsection