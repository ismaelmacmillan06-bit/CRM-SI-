@extends('layouts.app')

@section('title', 'Alumnos Docentes')

@section('content')
@include('partials.clases-estilos')
@include('partials.compartir-credenciales')

<div class="ad-encabezado" style="display:flex; align-items:center; gap:12px; margin-bottom:24px; flex-wrap:wrap">
    <div>
        <h2 style="font-family:'Bricolage Grotesque',sans-serif; font-size:22px; font-weight:700; color:var(--text); margin:0">
            🎓 Alumnos Docentes
        </h2>
        <p style="font-size:13px; color:var(--text-muted); margin:4px 0 0">
            Alumnos por nivel en cada colegio, y buscador de usuarios (alumno o docente).
        </p>
    </div>
    <a href="{{ route('alumnos-docentes.exportar') }}" class="btn btn-secondary" style="margin-left:auto">
        ⬇ Descargar Excel
    </a>
</div>

<style>
    .sg-caja { position:relative; flex:1 1 220px; max-width:520px; min-width:0; }
    .sg-caja .form-control { width:100%; }
    .sg-lista { position:absolute; z-index:60; top:calc(100% + 6px); left:0; width:100%; min-width:min(520px, calc(100vw - 64px)); max-height:min(430px, 60vh); overflow-y:auto; overscroll-behavior:contain; background:#fff; border:1px solid var(--border); border-radius:10px; box-shadow:0 14px 34px rgba(24,19,17,.16); }
    .sg-lista[hidden] { display:none; }
    .sg-op { display:grid; grid-template-columns:minmax(0,1fr) auto; gap:2px 10px; width:100%; padding:9px 14px; border:0; border-bottom:1px solid var(--border); background:none; text-align:left; font:inherit; color:var(--text); cursor:pointer; }
    .sg-op.activa, .sg-op:hover { background:var(--surface2); box-shadow:inset 3px 0 0 var(--accent); }
    .sg-nombre { font-weight:600; font-size:13.5px; overflow-wrap:anywhere; }
    .sg-op .badge { justify-self:end; align-self:start; }
    .sg-dato, .sg-colegio { grid-column:1 / -1; font-size:12px; color:var(--text-muted); overflow:hidden; text-overflow:ellipsis; white-space:nowrap; }
    .sg-colegio { color:var(--text); }
    .sg-colegio span { color:var(--text-muted); }
    .sg-op mark { background:rgba(226,35,26,.13); color:inherit; border-radius:3px; }
    .sg-todos { display:block; width:100%; padding:10px 14px; border:0; background:var(--surface); text-align:left; font:500 12.5px 'Inter',sans-serif; color:var(--accent); cursor:pointer; }
    .sg-todos.activa, .sg-todos:hover { background:var(--surface2); }
    .sg-vacio { padding:12px 14px; font-size:13px; color:var(--text-muted); }
    .ru-mas { display:flex; flex-wrap:wrap; justify-content:center; align-items:center; gap:10px; margin-top:12px; font-size:12.5px; color:var(--text-muted); }
    @media (max-width:600px) {
        .sg-caja { flex-basis:100%; max-width:none; }
        .sg-lista { min-width:0; }
        .sg-dato, .sg-colegio { white-space:normal; overflow-wrap:anywhere; }
    }
</style>

{{-- Buscador de usuario --}}
<div class="card ad-buscador" style="margin-bottom:20px; overflow:visible">
    <div class="card-body" style="padding:16px 24px">
        <form id="form-buscar-usuario" style="display:flex; gap:10px; align-items:center; flex-wrap:wrap" onsubmit="return false">
            <div class="sg-caja">
                <div class="sg-entrada">
                    <input type="text" id="input-usuario" class="form-control" autocomplete="off" spellcheck="false"
                           autocapitalize="off" autocorrect="off" enterkeyhint="search"
                           placeholder="🔍 Buscar por nombre, usuario, correo o colegio..."
                           role="combobox" aria-expanded="false" aria-controls="sg-lista" aria-autocomplete="list">
                    <button type="button" id="sg-limpiar" class="sg-limpiar" aria-label="Borrar búsqueda" hidden>✕</button>
                </div>
                <div id="sg-lista" class="sg-lista" role="listbox" aria-label="Sugerencias" hidden></div>
            </div>
            <button type="button" id="btn-buscar-usuario" class="btn btn-primary">Buscar</button>
            <span id="buscar-status" style="font-size:13px; color:var(--text-muted)"></span>
        </form>
    </div>
</div>

{{-- Tabla de alumnos por nivel --}}
<div class="card ad-colegios">
    <div class="card-header" style="flex-wrap:wrap; gap:10px">
        <span class="card-title">📊 Alumnos por nivel — todos los colegios</span>
        <div class="ad-controles" style="display:flex; align-items:center; gap:14px; flex-wrap:wrap">
            <input type="search" id="filtro-colegio" class="form-control" placeholder="Filtrar colegio..." style="width:190px; padding:7px 12px; font-size:13px">
            <div class="ad-orden" style="display:flex; align-items:center; gap:8px">
                <label for="orden-total" style="font-size:13px; color:var(--text-muted); white-space:nowrap">↕ Ordenar por total de alumnos:</label>
                <select id="orden-total" aria-label="Ordenar por total de alumnos" class="form-control" style="max-width:200px" onchange="ordenarFilasAlumnos()">
                    <option value="">Sin ordenar</option>
                    <option value="desc">Mayor a menor</option>
                    <option value="asc">Menor a mayor</option>
                </select>
            </div>
            <span class="ad-cuantos" style="font-size:13px; color:var(--text-muted)">{{ $filas->count() }} colegios</span>
            <a href="{{ route('alumnos-docentes.exportar') }}" class="btn btn-secondary ad-descargar ad-solo-movil">⬇ Descargar Excel</a>
        </div>
    </div>
    <div class="ad-lista" data-rotulo="{{ $filas->count() }} {{ $filas->count() === 1 ? 'colegio' : 'colegios' }}" style="overflow-x:auto">
        <table class="table tabla-niveles">
            <thead>
                <tr>
                    <th>Colegio</th>
                    @foreach($niveles as $nivel)
                        <th style="text-align:center; white-space:nowrap">{{ $nivel }}</th>
                    @endforeach
                    <th style="text-align:center; white-space:nowrap">Otros</th>
                    <th style="text-align:center; white-space:nowrap">Total</th>
                    <th style="text-align:center; white-space:nowrap">Docentes</th>
                    <th style="text-align:center; width:96px">Clases formadas</th>
                </tr>
            </thead>
            <tbody id="tbody-alumnos-nivel">
                @forelse($filas as $fila)
                <tr data-total="{{ $fila['total'] }}" data-nombre="{{ mb_strtolower($fila['school']->name) }}">
                    <td class="ad-nombre"><strong>{{ $fila['school']->name }}</strong></td>
                    @foreach($niveles as $nivel)
                        <td data-label="{{ $nivel }}" class="{{ $fila['niveles'][$nivel] > 0 ? '' : 'ad-cero' }}" style="text-align:center; {{ $fila['niveles'][$nivel] > 0 ? '' : 'color:var(--text-muted)' }}">
                            {{ $fila['niveles'][$nivel] }}
                        </td>
                    @endforeach
                    <td data-label="Otros" class="{{ $fila['otros'] > 0 ? '' : 'ad-cero' }}" style="text-align:center; {{ $fila['otros'] > 0 ? '' : 'color:var(--text-muted)' }}">
                        {{ $fila['otros'] }}
                    </td>
                    <td class="ad-total" style="text-align:center"><strong>{{ $fila['total'] }}</strong></td>
                    <td data-label="Docentes" style="text-align:center; {{ $fila['docentes'] > 0 ? '' : 'color:var(--text-muted)' }}">{{ $fila['docentes'] }}</td>
                    <td class="ad-clases {{ $fila['clases'] > 0 ? '' : 'ad-cero' }}" style="text-align:center; white-space:nowrap">
                        @if($fila['clases'] > 0)
                            <button type="button" class="btn btn-secondary btn-sm ver-clases" aria-expanded="false"
                                    data-url="{{ route('alumnos-docentes.colegio', $fila['school']) }}">{{ $fila['clases'] }} <span class="ad-solo-movil">{{ $fila['clases'] === 1 ? 'clase formada' : 'clases formadas' }}</span> · Ver ▾</button>
                        @else
                            <span style="color:var(--text-muted)">0</span>
                        @endif
                    </td>
                </tr>
                @empty
                <tr class="ad-vacio">
                    <td colspan="{{ count($niveles) + 5 }}" style="text-align:center; color:var(--text-muted); padding:40px">
                        No hay colegios registrados.
                    </td>
                </tr>
                @endforelse
            </tbody>
            @if($filas->isNotEmpty())
            <tfoot>
                <tr style="background:var(--surface2); font-weight:700">
                    <td class="ad-nombre">Total general</td>
                    @foreach($niveles as $nivel)
                        @php $suma = $filas->sum(fn($f) => $f['niveles'][$nivel]); @endphp
                        <td data-label="{{ $nivel }}" class="{{ $suma ? '' : 'ad-cero' }}" style="text-align:center">{{ $suma }}</td>
                    @endforeach
                    <td data-label="Otros" class="{{ $filas->sum('otros') ? '' : 'ad-cero' }}" style="text-align:center">{{ $filas->sum('otros') }}</td>
                    <td class="ad-total" style="text-align:center"><strong>{{ $filas->sum('total') }}</strong></td>
                    <td data-label="Docentes" style="text-align:center">{{ $filas->sum('docentes') }}</td>
                    <td data-label="Clases formadas" style="text-align:center">{{ $filas->sum('clases') }}</td>
                </tr>
            </tfoot>
            @endif
        </table>
    </div>
</div>

<button type="button" class="ad-subir" id="ad-subir">🔍 Buscar usuario</button>

{{-- Modal de resultados de búsqueda --}}
<style>
    .ru-overlay { display:none; position:fixed; inset:0; background:rgba(24,19,17,.55); z-index:999;
                  align-items:center; justify-content:center; padding:20px; }
    .ru-overlay.abierto { display:flex; }
    .ru-modal { background:var(--surface); border-radius:16px; width:640px; max-width:100%; max-height:85vh;
                display:flex; flex-direction:column; box-shadow:0 20px 50px rgba(0,0,0,.25); overflow:hidden; }
    .ru-head { display:flex; align-items:center; gap:10px; padding:18px 22px; border-bottom:1px solid var(--border); }
    .ru-head h3 { font-family:'Bricolage Grotesque',sans-serif; font-size:17px; font-weight:600; margin:0; }
    .ru-head .ru-count { font-size:12px; color:var(--text-muted); background:var(--surface2); border-radius:20px; padding:2px 10px; }
    .ru-close { margin-left:auto; background:none; border:none; width:34px; height:34px; border-radius:8px;
                font-size:18px; cursor:pointer; color:var(--text-muted); }
    .ru-close:hover { background:var(--surface2); color:var(--text); }
    .ru-body { padding:16px 22px 22px; overflow-y:auto; }
    .ru-card { border:1px solid var(--border); border-radius:12px; background:#fff; margin-bottom:12px; overflow:hidden; }
    .ru-card:last-child { margin-bottom:0; }
    .ru-top { display:flex; align-items:flex-start; gap:12px; padding:14px 16px 10px; }
    .ru-avatar { flex:none; width:40px; height:40px; border-radius:50%; display:flex; align-items:center; justify-content:center;
                 font-size:20px; background:#E0ECFF; }
    .ru-avatar.docente { background:#FEF3C7; }
    .ru-name { font-weight:700; font-size:15px; line-height:1.3; color:var(--text); word-break:break-word; }
    .ru-sub { display:flex; flex-wrap:wrap; align-items:center; gap:6px; margin-top:4px; font-size:12px; color:var(--text-muted); }
    .ru-rows { padding:0 16px 12px; display:grid; gap:6px; }
    .ru-row { display:flex; align-items:center; gap:8px; background:var(--surface2); border-radius:8px; padding:7px 10px; min-width:0; }
    .ru-label { flex:none; width:86px; font-size:11px; font-weight:600; text-transform:uppercase; letter-spacing:.4px; color:var(--text-muted); }
    .ru-val { flex:1; min-width:0; font-size:13px; color:var(--text); overflow-wrap:anywhere; }
    .ru-val.mono { font-family:ui-monospace,Consolas,monospace; }
    .ru-icon { flex:none; background:none; border:none; cursor:pointer; padding:4px; border-radius:6px; color:var(--text-muted); line-height:0; }
    .ru-icon:hover { background:#fff; color:var(--text); }
    .ru-icon.ok { color:var(--success); }
    .ru-clases { padding:0 16px 12px; }
    .ru-clases h4 { font-size:11px; font-weight:600; text-transform:uppercase; letter-spacing:.4px; color:var(--text-muted); margin-bottom:8px; }
    .ru-docente { display:grid; grid-template-columns:minmax(0,1fr) minmax(0,1.3fr); gap:8px; padding:5px 0; font-size:13px; }
    .ru-docente + .ru-docente { border-top:1px dashed var(--border); }
    .ru-docente span:first-child { color:var(--text-muted); }
    .ru-foot { border-top:1px solid var(--border); padding:10px 16px; display:flex; flex-wrap:wrap; gap:8px; justify-content:space-between; align-items:center; }
    .ru-barra { display:flex; align-items:flex-start; gap:10px; margin-bottom:12px; }
    .ru-chips { display:flex; flex-wrap:wrap; gap:6px; flex:1; min-width:0; max-height:76px; overflow-y:auto; }
    .ru-solo { flex:1; min-width:0; font-size:13px; color:var(--text-muted); padding-top:5px; }
    .ru-chip { display:inline-flex; align-items:center; gap:7px; max-width:100%; padding:4px 5px 4px 11px; border:1px solid var(--border); border-radius:20px; background:#fff; color:var(--text); font:12px 'Inter',sans-serif; cursor:pointer; text-align:left; }
    .ru-chip i { min-width:22px; padding:1px 6px; border-radius:20px; background:var(--surface2); color:var(--text-muted); font-style:normal; font-size:11px; text-align:center; }
    .ru-chip.activa { background:var(--accent); border-color:var(--accent); color:#fff; }
    .ru-chip.activa i { background:rgba(255,255,255,.25); color:#fff; }
    .ru-abrir { flex:none; border:0; background:none; padding:5px 0; color:var(--accent); font:500 12.5px 'Inter',sans-serif; cursor:pointer; white-space:nowrap; }
    .ru-plegable { margin-bottom:8px; }
    .ru-plegable[hidden] { display:none; }
    .ru-resumen { display:flex; align-items:center; gap:12px; padding:11px 14px; list-style:none; cursor:pointer; }
    .ru-resumen::-webkit-details-marker { display:none; }
    .ru-resumen:hover { background:var(--surface); }
    .ru-datos { flex:1; min-width:0; display:grid; gap:2px; }
    .ru-linea { display:flex; flex-wrap:wrap; align-items:center; gap:4px 7px; }
    .ru-linea .ru-name { font-size:14px; margin-right:2px; }
    .ru-colegio { font-size:12.5px; font-weight:500; color:var(--text); overflow-wrap:anywhere; }
    .ru-extra { font-size:12px; color:var(--text-muted); overflow:hidden; text-overflow:ellipsis; white-space:nowrap; }
    .ru-flecha { flex:none; color:var(--text-muted); transition:transform .15s; }
    .ru-plegable[open] { border-color:var(--accent); }
    .ru-plegable[open] .ru-resumen { background:var(--surface); border-bottom:1px solid var(--border); margin-bottom:12px; }
    .ru-plegable[open] .ru-flecha { transform:rotate(180deg); color:var(--accent); }
    .ru-empty { text-align:center; padding:28px 10px; color:var(--text-muted); font-size:14px; }
    .ru-empty .big { font-size:34px; display:block; margin-bottom:8px; }
    .tabla-niveles th { padding:12px 7px; letter-spacing:.2px; }
    .tabla-niveles td { padding:14px 7px; }
    .tabla-niveles th:first-child, .tabla-niveles td:first-child { padding-left:20px; min-width:150px; }
    .tabla-niveles .fila-clases > td, .tabla-niveles .fila-clases:hover > td { background:#fff; padding:0; }
    /* El detalle ocupa el ancho visible aunque la tabla se desplace */
    .detalle-clases { position:sticky; left:0; padding:16px 20px 4px; }

    @media (max-width: 600px) {
        .ru-overlay { align-items:flex-end; padding:0; }
        .ru-modal { width:100%; max-height:88vh; border-radius:18px 18px 0 0; animation:ruSube .25s ease-out; }
        .ru-head { padding:14px 16px; }
        .ru-body { padding:14px 14px 18px; padding-bottom:calc(18px + env(safe-area-inset-bottom)); }
        .ru-label { width:82px; font-size:10.5px; letter-spacing:.2px; }
        .ru-foot .btn { width:100%; justify-content:center; text-align:center; }
        .ru-foot .cred-btns { width:100%; }
        .ru-foot .cred-btn { flex:1 1 100%; }
        /* En el celular los colegios se deslizan de lado para no quitar espacio a la lista */
        .ru-chips { flex-wrap:nowrap; max-height:none; overflow-x:auto; padding-bottom:4px; }
        .ru-chip { flex:none; max-width:230px; white-space:nowrap; }
        .ru-resumen { gap:9px; padding:10px 11px; }
        .ru-resumen .ru-avatar { width:34px; height:34px; font-size:17px; }
    }
    @keyframes ruSube { from { transform:translateY(40px); opacity:.4; } to { transform:none; opacity:1; } }
</style>
@include('alumnos-docentes._movil')
<div id="modal-resultado-usuario" class="ru-overlay" role="dialog" aria-modal="true" aria-labelledby="ru-titulo">
    <div class="ru-modal">
        <div class="ru-head">
            <h3 id="ru-titulo">🔍 Resultados</h3>
            <span class="ru-count" id="ru-count"></span>
            <button type="button" class="ru-close" onclick="cerrarResultados()" aria-label="Cerrar">✕</button>
        </div>
        <div class="ru-body" id="resultado-usuario-body">
            {{-- Se llena vía JS --}}
        </div>
    </div>
</div>

<script>
const inputUsuario   = document.getElementById('input-usuario');
const btnBuscar      = document.getElementById('btn-buscar-usuario');
const buscarStatus   = document.getElementById('buscar-status');
const modalResultado = document.getElementById('modal-resultado-usuario');
const resultadoBody  = document.getElementById('resultado-usuario-body');

const SCHOOL_URL_BASE = "{{ url('schools') }}";

let ultimaBusqueda = { q: '', limite: 20 };
const esCelular = window.matchMedia('(max-width: 900px)');

async function pedirUsuarios(parametros, signal) {
    const resp = await fetch(`{{ route('alumnos-docentes.buscar') }}?${new URLSearchParams(parametros)}`, {
        headers: { 'Accept': 'application/json' }, signal
    });
    if (!resp.ok) throw new Error(resp.status);
    return { datos: await resp.json(), total: Number(resp.headers.get('X-Total') || 0) };
}

async function buscarUsuario(limite = 20) {
    const q = inputUsuario.value.trim();
    cerrarSugerencias();
    if (q.length < 2) { buscarStatus.textContent = 'Escribe al menos 2 letras.'; return; }

    buscarStatus.textContent = 'Buscando…';
    try {
        const { datos, total } = await pedirUsuarios({ usuario: q, limite });
        buscarStatus.textContent = '';
        ultimaBusqueda = { q, limite };
        if (esCelular.matches) inputUsuario.blur(); // guarda el teclado para ver los resultados
        mostrarResultados(datos, q, total);
    } catch (e) {
        buscarStatus.textContent = 'Error al buscar.';
        console.error(e);
    }
}

// ===== Autocompletado: nombre, usuario o correo y colegio, para distinguir homónimos =====
const listaSg = document.getElementById('sg-lista');
const guardadas = new Map();
let esperaSg = null, peticionSg = null, activaSg = -1;

const sinAcentos = s => [...s].map(c => c.normalize('NFD')[0].toLowerCase()).join('');

function resaltar(texto, terminos) {
    const letras = [...String(texto)];
    const base = sinAcentos(String(texto));
    const marcas = new Array(letras.length).fill(false);
    terminos.forEach(t => {
        for (let i = base.indexOf(t); t && i >= 0; i = base.indexOf(t, i + t.length)) marcas.fill(true, i, i + t.length);
    });
    let html = '';
    letras.forEach((c, i) => {
        if (marcas[i] && !marcas[i - 1]) html += '<mark>';
        html += esc(c);
        if (marcas[i] && !marcas[i + 1]) html += '</mark>';
    });
    return html;
}

function cerrarSugerencias() {
    clearTimeout(esperaSg);
    peticionSg?.abort();
    listaSg.hidden = true;
    activaSg = -1;
    inputUsuario.setAttribute('aria-expanded', 'false');
    inputUsuario.removeAttribute('aria-activedescendant');
}

function pintarSugerencias(lista, q) {
    const terminos = sinAcentos(q).split(/\s+/).filter(Boolean);
    const opciones = lista.map((s, i) => `<button type="button" class="sg-op" role="option" id="sg-${i}" tabindex="-1" data-clave="${esc(s.clave)}" data-nombre="${esc(s.nombre)}">
        <span class="sg-nombre">${resaltar(s.nombre, terminos)}</span>
        <span class="badge ${s.tipo === 'Docente' ? 'badge-warning' : 'badge-info'}">${esc(s.tipo)}</span>
        <span class="sg-dato">👤 ${s.usuario ? resaltar(s.usuario, terminos) : 'Sin usuario MEE'}${correoSugerido(s, terminos)}</span>
        <span class="sg-colegio">🏫 ${resaltar(s.colegio, terminos)}${s.detalle ? ` <span>· ${esc(s.detalle)}</span>` : ''}</span>
    </button>`).join('');
    listaSg.innerHTML = lista.length
        ? opciones + `<button type="button" class="sg-todos" role="option" id="sg-${lista.length}" tabindex="-1">Ver todos los resultados de «${esc(q)}» →</button>`
        : '<div class="sg-vacio">Sin coincidencias. Prueba con otro nombre, usuario, correo o colegio.</div>';
    listaSg.hidden = false;
    activaSg = -1;
    inputUsuario.setAttribute('aria-expanded', 'true');
    ajustarLista();
}

function correoSugerido(s, terminos) {
    if (!s.correo || s.correo === s.usuario) return '';
    const marcado = resaltar(s.correo, terminos);
    return `<span class="sg-correo ${marcado.includes('<mark>') || !s.usuario ? 'coincide' : ''}"> · ✉ ${marcado}</span>`;
}

// En el celular la lista llega justo hasta donde empieza el teclado
function ajustarLista() {
    if (!esCelular.matches || listaSg.hidden) { listaSg.style.maxHeight = ''; return; }
    const vista = window.visualViewport;
    const fondo = vista ? vista.height + vista.offsetTop : window.innerHeight;
    listaSg.style.maxHeight = Math.max(180, fondo - listaSg.getBoundingClientRect().top - 8) + 'px';
}
window.visualViewport?.addEventListener('resize', ajustarLista);

const limpiar = document.getElementById('sg-limpiar');
const subir = document.getElementById('ad-subir');
const buscador = document.querySelector('.ad-buscador');
inputUsuario.addEventListener('input', () => { limpiar.hidden = !inputUsuario.value; });
limpiar.addEventListener('click', () => {
    inputUsuario.value = '';
    limpiar.hidden = true;
    buscarStatus.textContent = '';
    cerrarSugerencias();
    inputUsuario.focus();
});
inputUsuario.addEventListener('focus', () => {
    if (esCelular.matches) setTimeout(() => { buscador.scrollIntoView({ block: 'start', behavior: 'smooth' }); setTimeout(ajustarLista, 350); }, 250);
});
new IntersectionObserver(([e]) => subir.classList.toggle('visible', !e.isIntersecting)).observe(buscador);
subir.addEventListener('click', () => { inputUsuario.focus({ preventScroll: true }); inputUsuario.select(); buscador.scrollIntoView({ block: 'start' }); });

function sugerir() {
    clearTimeout(esperaSg);
    peticionSg?.abort();
    buscarStatus.textContent = '';
    const q = inputUsuario.value.trim();
    if (q.length < 2) { cerrarSugerencias(); return; }
    if (guardadas.has(q)) { pintarSugerencias(guardadas.get(q), q); return; }

    // Espera a que se deje de teclear y cancela la consulta anterior
    esperaSg = setTimeout(async () => {
        peticionSg = new AbortController();
        try {
            const { datos } = await pedirUsuarios({ usuario: q, sugerir: 1 }, peticionSg.signal);
            guardadas.set(q, datos);
            if (inputUsuario.value.trim() === q && document.activeElement === inputUsuario) pintarSugerencias(datos, q);
        } catch (e) {
            if (e.name !== 'AbortError') cerrarSugerencias();
        }
    }, 220);
}

async function elegirSugerencia(opcion) {
    if (!opcion.dataset.clave) { buscarUsuario(); return; }
    const nombre = opcion.dataset.nombre;
    inputUsuario.value = nombre;
    limpiar.hidden = false;
    cerrarSugerencias();
    if (esCelular.matches) inputUsuario.blur();
    buscarStatus.textContent = 'Abriendo…';
    try {
        const { datos } = await pedirUsuarios({ persona: opcion.dataset.clave });
        buscarStatus.textContent = '';
        mostrarResultados(datos, nombre);
    } catch (e) {
        buscarStatus.textContent = 'Error al buscar.';
    }
}

function marcarSugerencia(paso) {
    const opciones = [...listaSg.querySelectorAll('[role=option]')];
    if (!opciones.length) return;
    activaSg = activaSg < 0 && paso < 0 ? opciones.length - 1 : (activaSg + paso + opciones.length) % opciones.length;
    opciones.forEach((o, i) => { o.classList.toggle('activa', i === activaSg); o.setAttribute('aria-selected', i === activaSg); });
    opciones[activaSg].scrollIntoView({ block: 'nearest' });
    inputUsuario.setAttribute('aria-activedescendant', opciones[activaSg].id);
}

inputUsuario.addEventListener('input', sugerir);
inputUsuario.addEventListener('focus', () => { if (inputUsuario.value.trim().length >= 2) sugerir(); });
inputUsuario.addEventListener('blur', () => setTimeout(() => { if (document.activeElement !== inputUsuario) cerrarSugerencias(); }, 150));
listaSg.addEventListener('mousedown', e => e.preventDefault()); // el clic no debe quitar el foco antes de elegir
listaSg.addEventListener('click', e => { const o = e.target.closest('[role=option]'); if (o) elegirSugerencia(o); });

function esc(s) {
    return String(s ?? '').replace(/[&<>"']/g, m => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[m]));
}

const ICONO_COPIAR = '<svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="9" y="9" width="13" height="13" rx="2"/><path d="M5 15H4a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2h9a2 2 0 0 1 2 2v1"/></svg>';
const ICONO_OK     = '<svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"/></svg>';
const ICONO_OJO    = '<svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>';
let resultadosActuales = [];

function clasesDocente(grupos) {
    if (!grupos.length) return '<span style="font-size:13px; color:var(--text-muted)">Sin clases asignadas.</span>';
    const renglones = grupos.flatMap(n => n.materias.flatMap((m, i) => m.filas.map((f, j) =>
        ({ nivel: n.nivel, repiteNivel: i > 0 || j > 0, materia: m.materia, repiteMateria: j > 0, ...f }))));
    // Con muchas clases se muestran las primeras y el resto bajo demanda
    const visibles = renglones.length > 6 ? 5 : renglones.length;
    const filas = renglones.map((r, i) => `<div class="cl-fila ${i >= visibles ? 'cl-oculta' : ''}">
        <span class="${r.repiteNivel ? 'cl-rep' : ''}"><span class="badge badge-info">${esc(r.nivel)}</span></span>
        <span class="${r.repiteMateria ? 'cl-rep' : ''}">${esc(r.materia || '—')}</span>
        <span><strong>${esc(r.grado || '—')}</strong></span>
        <span class="cl-gruposl">${r.grupos.length ? r.grupos.map(x => `<span class="badge badge-gray">${esc(x)}</span>`).join('') : '—'}</span>
    </div>`).join('');
    const texto = `Ver ${renglones.length - visibles} renglones más ▾`;
    const mas = renglones.length > visibles ? `<button type="button" class="cl-mas" aria-expanded="false" data-texto="${texto}">${texto}</button>` : '';
    return `<div class="cl-lista"><div class="cl-fila cl-titulos"><span>Nivel</span><span>Materia</span><span>Grado</span><span>Grupo</span></div><div class="cl-filas">${filas}</div>${mas}</div>`;
}

function docentesDeClase(docentes) {
    if (!docentes.length) return '<span style="font-size:13px; color:var(--text-muted)">Sin docente asignado a esta clase.</span>';
    return docentes.map(d => `<div class="ru-docente"><span>${esc([...new Set(d.materias)].join(', ') || 'Docente')}</span><span>${esc(d.nombre)}</span></div>`).join('');
}

function fila(etiqueta, contenido, extra = '') {
    return `<div class="ru-row ru-fila-${etiqueta === 'Colegio' ? 'colegio' : 'dato'}"><span class="ru-label">${etiqueta}</span>${contenido}${extra}</div>`;
}

// Con varios resultados cada persona queda en una línea desplegable
const claveResultado = r => [r.tipo, r.school_id, r.usuario, r.nombre].join('|');

function resumenResultado(r, etiquetas) {
    const docente = r.tipo === 'Docente';
    const donde = docente
        ? [...new Set([...r.cred.clases.map(n => n.nivel), ...(r.cred.puestos || []).filter(p => !(r.roles || []).includes(p))])].join(', ')
        : [r.nivel, r.grado].filter(Boolean).join(' · ');
    return `<summary class="ru-resumen">
        <span class="ru-avatar ${docente ? 'docente' : ''}">${docente ? '🧑‍🏫' : '🎓'}</span>
        <span class="ru-datos">
            <span class="ru-linea"><span class="ru-name">${esc(r.nombre || '—')}</span>${etiquetas}</span>
            <span class="ru-colegio">🏫 ${esc(r.school_name)}</span>
            <span class="ru-extra">👤 ${esc(r.usuario || 'Sin usuario MEE')}${donde ? `<span class="ru-donde"><span class="ru-sep"> · </span>${esc(donde)}</span>` : ''}</span>
        </span>
        <span class="ru-flecha" aria-hidden="true">▾</span>
    </summary>`;
}

// Cuando hay personas de varios colegios, se puede ver uno a la vez
function barraResultados(resultados) {
    const colegios = new Map();
    resultados.forEach(r => colegios.set(r.school_name, (colegios.get(r.school_name) || 0) + 1));
    const chip = (nombre, texto, n, activa) => `<button type="button" class="ru-chip ${activa ? 'activa' : ''}" data-colegio="${esc(nombre)}" aria-pressed="${activa}">${esc(texto)} <i>${n}</i></button>`;
    return `<div class="ru-barra">
        ${colegios.size > 1 ? `<div class="ru-chips">${chip('', 'Todos', resultados.length, true)}${[...colegios].map(([c, n]) => chip(c, c, n, false)).join('')}</div>` : `<span class="ru-solo">🏫 ${esc(resultados[0].school_name)}</span>`}
        <button type="button" class="ru-abrir">Abrir todos</button>
    </div>`;
}

function mostrarResultados(resultados, query, total = 0) {
    // "Mostrar más" vuelve a pintar: lo que estaba abierto o filtrado se conserva
    const sigue = modalResultado.classList.contains('abierto') && resultadoBody.dataset.query === query;
    const abiertas = new Set(sigue ? [...resultadoBody.querySelectorAll('details.ru-card[open]')].map(d => d.dataset.clave) : []);
    const colegioElegido = sigue ? resultadoBody.querySelector('.ru-chip.activa')?.dataset.colegio : '';
    resultadoBody.dataset.query = query;
    resultadosActuales = resultados;
    const varios = resultados.length > 1;
    const hayMas = total > resultados.length;
    document.getElementById('ru-count').textContent = resultados.length
        ? (hayMas ? `${resultados.length} de ${total} usuarios` :resultados.length + (resultados.length === 1 ? ' usuario' : ' usuarios'))
        : '';

    if (!resultados.length) {
        resultadoBody.innerHTML = `<div class="ru-empty">
            <span class="big">🙈</span>
            No se encontró ningún alumno o docente con<br>"<strong>${esc(query)}</strong>".
        </div>`;
    } else {
        resultadoBody.innerHTML = resultados.map((r, i) => {
            const docente = r.tipo === 'Docente';
            const copiar = campo => `<button type="button" class="ru-icon" onclick="copiarDato(this, ${i}, '${campo}')" title="Copiar">${ICONO_COPIAR}</button>`;
            const niveles = [...new Set(r.cred.clases.map(n => n.nivel))].join(', ');
            const etiquetas = `<span class="badge ${docente ? 'badge-warning' : 'badge-info'}">${esc(r.tipo)}</span>
                ${docente ? r.roles.filter(x => x !== 'Docente').map(x => `<span class="badge badge-gray">${esc(x)}</span>`).join('') : ''}
                ${r.area ? `<span class="badge badge-success">${esc(r.area)}</span>` : ''}`;
            const clave = claveResultado(r);
            const cabeza = varios ? resumenResultado(r, etiquetas) : `<div class="ru-top">
                    <div class="ru-avatar ${docente ? 'docente' : ''}">${docente ? '🧑‍🏫' : '🎓'}</div>
                    <div style="flex:1; min-width:0">
                        <div class="ru-name">${esc(r.nombre || '—')}</div>
                        <div class="ru-sub">${etiquetas}</div>
                    </div>
                </div>`;
            return `
            <${varios ? 'details' : 'div'} class="ru-card ${varios ? 'ru-plegable' : ''}" ${abiertas.has(clave) ? 'open' : ''} data-clave="${esc(clave)}" data-colegio="${esc(r.school_name)}" data-cred="${esc(JSON.stringify(r.cred))}">
                ${cabeza}
                <div class="ru-rows">
                    ${fila('Colegio', `<span class="ru-val">🏫 ${esc(r.school_name)}</span>`)}
                    ${fila('Usuario', `<span class="ru-val mono">${esc(r.usuario || '—')}</span>`, r.usuario ? copiar('usuario') : '')}
                    ${fila('Contraseña',
                        r.contrasena ? `<span class="ru-val mono" id="pwd-val-${i}" data-oculta="1" style="letter-spacing:2px">••••••••</span>` : '<span class="ru-val">—</span>',
                        r.contrasena ? `<button type="button" class="ru-icon" id="pwd-icon-${i}" onclick="togglePwd(${i})" title="Mostrar / ocultar contraseña">${ICONO_OJO}</button>${copiar('contrasena')}` : '')}
                    ${r.correo && r.correo !== r.usuario ? fila('Correo', `<span class="ru-val">${esc(r.correo)}</span>`, copiar('correo')) : ''}
                    ${docente
                        ? (niveles ? fila('Niveles', `<span class="ru-val">${esc(niveles)}</span>`) : '')
                        : fila('Clase', `<span class="ru-val">${esc([r.nivel, r.grado].filter(Boolean).join(' · ') || '—')}</span>`)}
                </div>
                <div class="ru-clases">
                    <h4>${docente ? 'Clases que imparte' : 'Docentes de su clase'}</h4>
                    ${docente ? clasesDocente(r.cred.clases) : docentesDeClase(r.docentes)}
                </div>
                <div class="ru-foot">
                    ${SicCred.botones()}
                    <a href="${SCHOOL_URL_BASE}/${r.school_id}" class="btn btn-primary btn-sm">Ver colegio →</a>
                </div>
            </${varios ? 'details' : 'div'}>`;
        }).join('');
        if (varios) {
            resultadoBody.insertAdjacentHTML('afterbegin', barraResultados(resultados));
            if (colegioElegido) filtrarColegio(colegioElegido);
        }
    }
    if (hayMas) {
        const puede = ultimaBusqueda.limite < 200;
        resultadoBody.insertAdjacentHTML('beforeend', `<div class="ru-mas"><span>Faltan ${total - resultados.length} por mostrar.${puede ? '' : ' Escribe algo más para acotar.'}</span>
            ${puede ? '<button type="button" class="btn btn-secondary btn-sm" onclick="buscarUsuario(ultimaBusqueda.limite + 40)">Mostrar más</button>' : ''}</div>`);
    }
    modalResultado.classList.add('abierto');
    document.body.style.overflow = 'hidden';
    // Así el botón "atrás" del celular cierra los resultados en vez de salir de la pantalla
    if (!history.state?.resultados) history.pushState({ resultados: true }, '');
}

function cerrarResultados() {
    ocultarResultados();
    if (history.state?.resultados) history.back();
}

function ocultarResultados() {
    modalResultado.classList.remove('abierto');
    document.body.style.overflow = '';
}

window.addEventListener('popstate', () => {
    document.getElementById('cred-modal')?.classList.remove('abierto');
    ocultarResultados();
});

const visibles = () => [...resultadoBody.querySelectorAll('details.ru-card')].filter(d => !d.hidden);

function rotularAbrir() {
    const boton = resultadoBody.querySelector('.ru-abrir');
    if (boton) boton.textContent = visibles().every(d => d.open) ? 'Cerrar todos' : 'Abrir todos';
}

function filtrarColegio(nombre) {
    resultadoBody.querySelectorAll('.ru-chip').forEach(c => {
        const activa = c.dataset.colegio === nombre;
        c.classList.toggle('activa', activa);
        c.setAttribute('aria-pressed', activa);
    });
    resultadoBody.querySelectorAll('details.ru-card').forEach(d => { d.hidden = nombre !== '' && d.dataset.colegio !== nombre; });
    rotularAbrir();
}

resultadoBody.addEventListener('click', e => {
    const chip = e.target.closest('.ru-chip');
    if (chip) filtrarColegio(chip.dataset.colegio);
    if (e.target.closest('.ru-abrir')) {
        const abrir = !visibles().every(d => d.open);
        visibles().forEach(d => { d.open = abrir; });
        rotularAbrir();
    }
});
resultadoBody.addEventListener('toggle', rotularAbrir, true);
// Al abrir una persona en el celular, su tarjeta sube para verse completa
resultadoBody.addEventListener('click', e => {
    const resumen = e.target.closest('.ru-resumen');
    if (!resumen || !esCelular.matches || resumen.parentElement.open) return;
    setTimeout(() => resumen.parentElement.scrollIntoView({ block: 'nearest', behavior: 'smooth' }), 60);
});

modalResultado.addEventListener('click', e => { if (e.target === modalResultado) cerrarResultados(); });
document.addEventListener('keydown', e => { if (e.key === 'Escape' && modalResultado.classList.contains('abierto')) cerrarResultados(); });

async function copiarDato(btn, i, campo) {
    const texto = (resultadosActuales[i] || {})[campo] || '';
    if (!texto || !await SicCred.copiar(texto)) return;
    btn.innerHTML = ICONO_OK; btn.classList.add('ok');
    SicCred.aviso({ usuario: 'Usuario copiado ✓', contrasena: 'Contraseña copiada ✓', correo: 'Correo copiado ✓' }[campo]);
    setTimeout(() => { btn.innerHTML = ICONO_COPIAR; btn.classList.remove('ok'); }, 1500);
}

function togglePwd(i) {
    const val  = document.getElementById('pwd-val-' + i);
    const icon = document.getElementById('pwd-icon-' + i);
    const eyeOff = '<svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24"/><line x1="1" y1="1" x2="23" y2="23"/></svg>';

    if (val.dataset.oculta === '1') {
        val.textContent = resultadosActuales[i].contrasena;
        val.style.letterSpacing = '';
        val.dataset.oculta = '0';
        icon.innerHTML = eyeOff;
    } else {
        val.textContent = '••••••••';
        val.style.letterSpacing = '2px';
        val.dataset.oculta = '1';
        icon.innerHTML = ICONO_OJO;
    }
}

btnBuscar.addEventListener('click', () => buscarUsuario());
inputUsuario.addEventListener('keydown', e => {
    if ((e.key === 'ArrowDown' || e.key === 'ArrowUp') && !listaSg.hidden) {
        e.preventDefault();
        marcarSugerencia(e.key === 'ArrowDown' ? 1 : -1);
    } else if (e.key === 'Escape') {
        cerrarSugerencias();
    } else if (e.key === 'Enter') {
        const opcion = !listaSg.hidden && listaSg.querySelectorAll('[role=option]')[activaSg];
        opcion ? elegirSugerencia(opcion) : buscarUsuario();
    }
});

if (esCelular.matches) inputUsuario.placeholder = '🔍 Nombre o usuario';

// Orden por total de alumnos (mayor/menor colegio)
const ordenOriginalFilasAlumnos = Array.from(document.querySelectorAll('#tbody-alumnos-nivel tr[data-total]'));

function ordenarFilasAlumnos() {
    const tbody = document.getElementById('tbody-alumnos-nivel');
    const orden = document.getElementById('orden-total').value;

    let filas = ordenOriginalFilasAlumnos.slice();
    if (orden === 'desc') {
        filas.sort((a, b) => parseFloat(b.dataset.total) - parseFloat(a.dataset.total));
    } else if (orden === 'asc') {
        filas.sort((a, b) => parseFloat(a.dataset.total) - parseFloat(b.dataset.total));
    }
    filas.forEach(fila => {
        tbody.appendChild(fila);
        if (fila.detalle) tbody.appendChild(fila.detalle);
    });
}

document.getElementById('filtro-colegio').addEventListener('input', e => {
    const q = e.target.value.trim().toLowerCase();
    ordenOriginalFilasAlumnos.forEach(f => {
        const ok = f.dataset.nombre.includes(q);
        f.style.display = ok ? '' : 'none';
        if (f.detalle) f.detalle.style.display = ok && f.detalle.dataset.abierta === '1' ? '' : 'none';
    });
});

window.addEventListener('resize', () => document.querySelectorAll('.detalle-clases').forEach(d =>
    d.style.width = d.closest('table').parentElement.clientWidth + 'px'));

// Clases formadas de cada colegio: se cargan al pedirlas
document.querySelectorAll('.ver-clases').forEach(boton => boton.addEventListener('click', async () => {
    const tr = boton.closest('tr');
    if (!tr.detalle) {
        tr.detalle = document.createElement('tr');
        tr.detalle.className = 'fila-clases';
        tr.detalle.innerHTML = `<td colspan="${tr.children.length}"><div class="detalle-clases" style="width:${tr.closest('table').parentElement.clientWidth}px">Cargando clases…</div></td>`;
        tr.after(tr.detalle);
        tr.detalle.dataset.abierta = '1';
        boton.setAttribute('aria-expanded', 'true');
        try {
            const r = await fetch(boton.dataset.url, { credentials: 'same-origin' });
            if (!r.ok || r.redirected) throw new Error(r.status);
            tr.detalle.querySelector('.detalle-clases').innerHTML = await r.text();
        } catch (e) {
            tr.detalle.querySelector('.detalle-clases').textContent = 'No se pudieron cargar las clases.';
        }
        return;
    }
    const abrir = tr.detalle.dataset.abierta !== '1';
    tr.detalle.dataset.abierta = abrir ? '1' : '0';
    tr.detalle.style.display = abrir ? '' : 'none';
    boton.setAttribute('aria-expanded', String(abrir));
}));
</script>
@endsection
