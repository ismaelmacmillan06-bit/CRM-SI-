{{-- Tipo de usuario: docente, dirección o coordinación (con su nivel). Recibe $roles y $nivelesRol --}}
@php
    $gruposRol = [
        'Docencia'     => ['docente'],
        'Dirección'    => ['director_general', 'director', 'director_nivel', 'subdirector'],
        'Coordinación' => ['coordinador', 'coord_academico', 'coord_espanol', 'coord_ingles', 'coord_primaria_baja', 'coord_primaria_alta'],
        'Otros'        => ['dueno', 'admin_mee'],
    ];
    $conNivel = \App\Models\Teacher::ROLES_CON_NIVEL;
    $nivelFijo = \App\Models\Teacher::NIVEL_FIJO;
    $nivelesBase = \App\Helpers\Clases::nivelesDeColegio($escuela ?? null);
@endphp
<style>
    .rl-grupo { display:grid; grid-template-columns:104px minmax(0,1fr); gap:10px; padding:9px 0; }
    .rl-grupo + .rl-grupo { border-top:1px dashed var(--border); }
    .rl-grupo-t { padding-top:18px; font-size:11px; font-weight:600; text-transform:uppercase; letter-spacing:.7px; color:var(--text-muted); }
    /* Todas las opciones miden lo mismo: marcar una no mueve a las demás */
    .rl-rejilla { display:grid; grid-template-columns:repeat(auto-fill,minmax(min(100%,190px),1fr)); gap:8px; }
    .rl { display:flex; align-items:center; gap:9px; min-width:0; height:56px; padding:6px 12px; border:1px solid var(--border); border-radius:8px; background:#fff; font-size:13px; line-height:1.2; cursor:pointer; transition:border-color .15s, background .15s; }
    .rl:hover { border-color:#cfc9bd; }
    .rl.on { border-color:var(--accent); background:#fff8f6; }
    .rl input { accent-color:var(--accent); width:16px; height:16px; flex:none; }
    .rl > span { min-width:0; }
    .rl small { display:block; margin-top:2px; font-size:11px; color:var(--text-muted); white-space:nowrap; overflow:hidden; text-overflow:ellipsis; }
    .rl small:empty { display:none; }
    .rl.on small { color:var(--accent); }
    /* Con una línea de nivel debajo, el nombre largo se acorta en lugar de crecer */
    .rl.con-resumen b { display:block; white-space:nowrap; overflow:hidden; text-overflow:ellipsis; }
    .rl b { font-weight:500; }

    .rl-panel { margin-top:6px; border:1px solid var(--border); border-radius:10px; background:#fff; overflow:hidden; }
    .rl-panel[hidden], .rl-fila[hidden] { display:none; }
    .rl-panel-t { padding:9px 14px; border-bottom:1px solid var(--border); background:var(--surface2); font-size:12.5px; font-weight:600; }
    .rl-panel-t small { margin-left:6px; font-weight:400; color:var(--text-muted); }
    .rl-fila { display:flex; flex-wrap:wrap; align-items:center; gap:8px 14px; padding:10px 14px; }
    .rl-fila ~ .rl-fila { border-top:1px dashed var(--border); }
    .rl-fila > strong { flex:0 0 160px; font-size:13px; }
    .rl-niveles { flex:1 1 300px; display:flex; flex-wrap:wrap; gap:6px; }
    .rl-nivel { position:relative; }
    .rl-nivel input { position:absolute; opacity:0; pointer-events:none; }
    .rl-nivel span { display:inline-block; padding:5px 11px; border:1px solid var(--border); border-radius:20px; background:var(--surface); font-size:12px; cursor:pointer; user-select:none; }
    .rl-nivel input:checked + span { background:var(--accent); border-color:var(--accent); color:#fff; }
    .rl-nivel input:focus-visible + span { box-shadow:0 0 0 3px rgba(226,35,26,.2); }

    @media (max-width:700px) {
        .rl-grupo { grid-template-columns:minmax(0,1fr); gap:6px; }
        .rl-grupo-t { padding-top:0; }
        .rl-rejilla { grid-template-columns:repeat(auto-fill,minmax(min(100%,130px),1fr)); }
        .rl { height:60px; gap:7px; padding:5px 8px; font-size:12px; }
        .rl.con-resumen b { white-space:normal; display:-webkit-box; -webkit-line-clamp:2; -webkit-box-orient:vertical; }
        .rl.con-resumen small { margin-top:0; }
        .rl-panel-t small { display:block; margin:0; }
        .rl-fila > strong, .rl-niveles { flex-basis:100%; }
    }
</style>

<div class="form-group">
    <label class="form-label">Tipo de usuario / puesto <small style="color:var(--text-muted); font-weight:400">(puede seleccionar varios)</small></label>
    <p style="font-size:12.5px; color:var(--text-muted); margin-bottom:4px">
        Dirección y coordinación no llevan grados ni grupos: basta el puesto y, cuando aplica, el nivel.
    </p>

    @foreach($gruposRol as $grupo => $claves)
        <div class="rl-grupo">
            <span class="rl-grupo-t">{{ $grupo }}</span>
            <div class="rl-rejilla">
                @foreach($claves as $key)
                    @php
                        $marcado = in_array($key, $roles);
                        $resumen = $nivelFijo[$key] ?? ($marcado && in_array($key, $conNivel) ? (implode(', ', $nivelesRol[$key] ?? []) ?: 'Elige el nivel abajo') : '');
                    @endphp
                    <label class="rl {{ $marcado ? 'on' : '' }} {{ $resumen !== '' ? 'con-resumen' : '' }}" title="{{ \App\Models\Teacher::ROLES[$key] }}">
                        <input type="checkbox" name="roles[]" value="{{ $key }}" class="rl-check" @checked($marcado)>
                        <span>
                            <b>{{ \App\Models\Teacher::ROLES[$key] }}</b>
                            <small data-resumen="{{ $key }}">{{ $resumen }}</small>
                        </span>
                    </label>
                @endforeach
            </div>
        </div>
    @endforeach

    {{-- Los niveles se eligen aquí, un renglón por puesto, sin deformar las opciones --}}
    <div class="rl-panel" id="rl-panel" @if(!array_intersect($roles, $conNivel)) hidden @endif>
        <div class="rl-panel-t">¿De qué nivel? <small>Uno o varios por puesto.</small></div>
        @foreach($conNivel as $key)
            <div class="rl-fila" data-rol="{{ $key }}" @if(!in_array($key, $roles)) hidden @endif>
                <strong>{{ \App\Models\Teacher::ROLES[$key] }}</strong>
                <div class="rl-niveles" role="group" aria-label="Nivel de {{ \App\Models\Teacher::ROLES[$key] }}">
                    @php
                        $nivelesPuesto = collect($nivelesBase)
                            ->merge($nivelesRol[$key] ?? [])
                            ->filter()->unique()
                            ->sortBy(fn ($n) => \App\Helpers\Clases::ordenNivel($n))
                            ->values();
                    @endphp
                    @foreach($nivelesPuesto as $nivel)
                        <label class="rl-nivel">
                            <input type="checkbox" name="niveles[{{ $key }}][]" value="{{ $nivel }}"
                                   @checked(in_array($nivel, $nivelesRol[$key] ?? []))>
                            <span>{{ $nivel }}</span>
                        </label>
                    @endforeach
                </div>
            </div>
        @endforeach
    </div>
    @error('roles')<small style="color:var(--danger)">{{ $message }}</small>@enderror
</div>

<script>
document.addEventListener('DOMContentLoaded', () => {
    const casillas = [...document.querySelectorAll('.rl-check')];
    const panel = document.getElementById('rl-panel');
    const filas = [...panel.querySelectorAll('.rl-fila')];
    const zona = document.getElementById('zona-clases');
    const aviso = document.getElementById('zona-sin-clases');
    // Si ya trae clases, o la persona pidió capturarlas, no se vuelven a esconder
    let forzar = zona?.dataset.conClases === '1';

    function revisar() {
        casillas.forEach(c => c.closest('.rl').classList.toggle('on', c.checked));
        const marcados = casillas.filter(c => c.checked).map(c => c.value);

        filas.forEach(f => {
            f.hidden = !marcados.includes(f.dataset.rol);
            const elegidos = [...f.querySelectorAll('input:checked')].map(i => i.value);
            const resumen = document.querySelector(`[data-resumen="${f.dataset.rol}"]`);
            resumen.textContent = f.hidden ? '' : (elegidos.join(', ') || 'Elige el nivel abajo');
            resumen.closest('.rl').classList.toggle('con-resumen', !f.hidden);
        });
        panel.hidden = filas.every(f => f.hidden);

        if (!zona || !aviso) return;
        const soloPuesto = marcados.length > 0 && !marcados.includes('docente');
        zona.hidden = soloPuesto && !forzar;
        aviso.hidden = !zona.hidden;
    }

    casillas.forEach(c => c.addEventListener('change', revisar));
    panel.addEventListener('change', revisar);
    document.getElementById('ver-clases')?.addEventListener('click', () => { forzar = true; revisar(); });
    revisar();
});
</script>
