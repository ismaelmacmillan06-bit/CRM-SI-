{{-- Captura de clases: un bloque por nivel + materia, con sus grados y grupos. Recibe $bloques --}}
@include('partials.clases-estilos')
@php
    // Salones con nombre propio que el colegio ya usa (alumnos y docentes), por nivel
    $salones = [];
    if (isset($escuela)) {
        $origen = $escuela->students()->select('level', 'grade')->distinct()->get()
            ->map(fn ($a) => ['level' => (string) $a->level, 'texto' => trim((string) $a->grade)])
            ->concat(\App\Models\TeacherAssignment::whereIn('teacher_id', $escuela->teachers()->pluck('id'))->get()
                ->map(fn ($a) => ['level' => (string) $a->level, 'texto' => \App\Helpers\Clases::etiqueta((string) $a->grade, (string) $a->group_name)]));
        foreach ($origen as $o) {
            if (preg_match('/\p{L}{3,}/u', $o['texto']) && $o['texto'] !== 'Sin grado') {
                $salones[\App\Helpers\Clases::nivel($o['level'])][$o['texto']] = true;
            }
        }
        $salones = array_map(fn ($lista) => collect(array_keys($lista))->sort(SORT_NATURAL)->values()->all(), $salones);
    }
@endphp
<style>
    .bq { border:1px solid var(--border); border-radius:12px; background:#fff; margin-bottom:10px; }
    .bq > summary { list-style:none; cursor:pointer; display:flex; align-items:center; gap:8px; flex-wrap:wrap; padding:11px 14px; font-size:13px; }
    .bq > summary::-webkit-details-marker { display:none; }
    .bq > summary .bq-resumen { flex:1 1 160px; min-width:0; color:var(--text-muted); overflow:hidden; text-overflow:ellipsis; white-space:nowrap; }
    .bq > summary .bq-abrir { font-size:12px; color:var(--accent); font-weight:500; }
    .bq[open] > summary { border-bottom:1px solid var(--border); }
    .bq-cuerpo { padding:14px; }
    .bq-campos { display:grid; grid-template-columns:minmax(0,1fr) minmax(0,1.3fr) auto; gap:10px; align-items:end; }
    .bq-campos label { display:block; font-size:12px; font-weight:600; margin-bottom:4px; }
    .bq-materia .form-control + .form-control { margin-top:6px; }
    .bq-tipos { display:grid; grid-template-columns:1fr 1fr; gap:6px; }
    .bq-tipo { height:42px; border-radius:8px; border:1px solid var(--border); background:var(--surface); font:500 13px 'Inter',sans-serif; color:var(--text); cursor:pointer; }
    .bq-tipo.on { background:var(--accent); border-color:var(--accent); color:#fff; }
    .bq-quitar { height:42px; width:42px; border-radius:8px; border:1px solid #fecaca; background:#fef2f2; color:var(--danger); cursor:pointer; }
    .bq-chips { display:flex; flex-wrap:wrap; gap:6px; margin-top:8px; }
    .bq-chips .cl-chip button { border:0; background:none; cursor:pointer; color:var(--text-muted); font-size:12px; padding:0 0 0 2px; }
    .bq-tabla { overflow-x:auto; margin-top:10px; }
    .bq-tabla table { border-collapse:separate; border-spacing:4px; }
    .bq-tabla th { font-size:11px; color:var(--text-muted); font-weight:700; text-align:center; padding:0 4px; white-space:nowrap; }
    .bq-celda { min-width:44px; height:30px; border-radius:7px; border:1px solid var(--border); background:var(--surface); font:600 12px 'Inter',sans-serif; color:var(--text-muted); cursor:pointer; padding:0 6px; }
    .bq-celda:hover { border-color:var(--accent); color:var(--accent); }
    .bq-celda.on { background:var(--accent); border-color:var(--accent); color:#fff; }
    .bq-salones { display:flex; flex-wrap:wrap; gap:6px; align-items:center; margin-top:8px; max-height:130px; overflow-y:auto; }
    .bq-salones:empty { display:none; }
    .bq-salones-t { flex:1 1 100%; font-size:11px; color:var(--text-muted); }
    .bq-extra { display:flex; gap:8px; margin-top:8px; flex-wrap:wrap; }
    .bq-extra input { flex:1 1 200px; padding:8px 12px; font-size:13px; }
    @media (max-width:600px) {
        .bq-campos { grid-template-columns:1fr auto; }
        .bq-campos > div:first-child { grid-column:1 / -1; }
        .bq-celda { min-width:38px; }
    }
</style>

<div class="form-group">
    <div style="font-family:'Bricolage Grotesque',sans-serif; font-size:15px; font-weight:600; margin-bottom:4px">📚 Clases que imparte</div>
    <p style="font-size:12.5px; color:var(--text-muted); margin-bottom:12px">
        Un bloque por materia: elige el nivel y toca todos los grados y grupos donde la da.
        Hasta primaria solo se elige <strong>Curricular</strong> o <strong>Inglés</strong>; de secundaria en adelante, la materia.
        ¿Salones con nombre? Escríbelos abajo (ej. <strong>Salón Oruga, Clase Azul</strong>).
    </p>
    <div id="bloques"></div>
    <button type="button" class="btn btn-secondary btn-sm" id="bq-agregar">+ Agregar otra materia o nivel</button>
    @error('bloques.*.clases')<small style="color:var(--danger)">{{ $message }}</small>@enderror
</div>

<script>
(function () {
    const NIVELES = @json(\App\Helpers\Clases::nivelesDeColegio($escuela ?? null));
    const BASICOS = @json(\App\Helpers\Clases::NIVELES_BASICOS);
    const TIPOS = @json(\App\Helpers\Clases::MATERIAS_BASICAS);
    const MATERIAS = @json(\App\Helpers\Clases::materiasSugeridas());
    const GRADOS = { Maternal: 3, Preescolar: 3, Primaria: 6, Secundaria: 3, Bachillerato: 6, Universidad: 10 };
    const GRUPOS = ['', 'A', 'B', 'C', 'D', 'E', 'F'];
    const OTRA = '__otra__';
    const SALONES = @json((object) $salones);
    const contenedor = document.getElementById('bloques');
    let siguiente = 0;
    let ultimoNivel = '';

    const esc = s => String(s ?? '').replace(/[&<>"']/g, m => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[m]));
    const separar = texto => texto.split(/[,;\n]+/).map(s => s.trim()).filter(Boolean);
    const etiqueta = (grado, grupo) => grado + '°' + grupo;
    // Misma clase escrita distinto: "5a", "5 A", "5°A"
    const clave = s => s.normalize('NFD').replace(/[\u0300-\u036f]/g, '').toLowerCase().replace(/[°º\s]/g, '');
    const esIngles = m => /ingl[eé]s|english|^elt$/i.test(m);

    function agregar(datos = {}, abierto = true) {
        const i = siguiente++;
        const nivel = datos.level || ultimoNivel || (NIVELES.length === 1 ? NIVELES[0] : '');
        const el = document.createElement('details');
        el.className = 'bq';
        el.open = abierto;
        el.innerHTML = `
            <summary>
                <span class="badge badge-info bq-r-nivel"></span>
                <strong class="bq-r-materia"></strong>
                <span class="bq-resumen"></span>
                <span class="bq-abrir">Editar ▾</span>
            </summary>
            <div class="bq-cuerpo">
                <div class="bq-campos">
                    <div><label>Nivel</label>
                        <select name="bloques[${i}][level]" class="form-control bq-nivel">
                            <option value="">-- Selecciona --</option>
                            ${[...new Set([...NIVELES, nivel].filter(Boolean))].map(n => `<option ${n === nivel ? 'selected' : ''}>${esc(n)}</option>`).join('')}
                        </select></div>
                    <div class="bq-materia"></div>
                    <button type="button" class="bq-quitar" title="Quitar bloque">🗑</button>
                </div>
                <input type="hidden" name="bloques[${i}][subject]" class="bq-subject" value="${esc(datos.subject)}">
                <input type="hidden" name="bloques[${i}][clases]" class="bq-valor" value="${esc(datos.clases)}">
                <div class="bq-tabla"></div>
                <div class="bq-extra">
                    <input type="text" class="form-control bq-otro" placeholder="Salón con nombre u otro grupo (ej. Salón Oruga, 1° Azul) y Enter">
                    <button type="button" class="btn btn-secondary btn-sm bq-sumar">Agregar</button>
                </div>
                <div class="bq-salones"></div>
                <div class="bq-chips"></div>
            </div>`;
        contenedor.appendChild(el);

        const valor = el.querySelector('.bq-valor');
        const materia = el.querySelector('.bq-subject');
        const zona = el.querySelector('.bq-materia');
        const select = el.querySelector('.bq-nivel');
        const lista = () => separar(valor.value);

        function guardar(items) { valor.value = items.join(', '); pintar(); }

        function alternar(texto) {
            const items = lista();
            const pos = items.findIndex(x => clave(x) === clave(texto));
            if (pos >= 0) items.splice(pos, 1); else items.push(texto);
            guardar(items);
        }

        function resumir() {
            el.querySelector('.bq-r-nivel').textContent = select.value || 'Sin nivel';
            el.querySelector('.bq-r-materia').textContent = materia.value || 'Sin materia';
            el.querySelector('.bq-resumen').textContent = lista().join(', ') || 'sin grados';
        }

        // Hasta primaria: dos botones. De secundaria en adelante: lista de materias.
        function pintarMateria() {
            if (BASICOS.includes(select.value)) {
                if (!TIPOS.includes(materia.value)) materia.value = esIngles(materia.value) ? 'Inglés' : 'Curricular';
                zona.innerHTML = `<label>Tipo de clase</label><div class="bq-tipos">${TIPOS.map(t =>
                    `<button type="button" class="bq-tipo ${materia.value === t ? 'on' : ''}" data-tipo="${t}" aria-pressed="${materia.value === t}">${t}</button>`).join('')}</div>`;
            } else {
                if (materia.value === 'Curricular') materia.value = '';
                const propia = materia.value !== '' && !MATERIAS.includes(materia.value);
                zona.innerHTML = `<label>Materia</label>
                    <select class="form-control bq-lista">
                        <option value="">-- Elige la materia --</option>
                        ${MATERIAS.map(m => `<option ${materia.value === m ? 'selected' : ''}>${esc(m)}</option>`).join('')}
                        <option value="${OTRA}" ${propia ? 'selected' : ''}>Otra materia…</option>
                    </select>
                    <input type="text" class="form-control bq-propia" maxlength="120" placeholder="Escribe la materia"
                           value="${propia ? esc(materia.value) : ''}" ${propia ? '' : 'hidden'}>`;
            }
            resumir();
        }

        function pintar() {
            const items = lista();
            const marcadas = new Set(items.map(clave));
            const total = GRADOS[select.value] || 6;
            let h = '<table><tr><th></th>' + GRUPOS.map(g => `<th>${g || 'Sin grupo'}</th>`).join('') + '</tr>';
            for (let n = 1; n <= total; n++) {
                h += `<tr><th>${n}°</th>` + GRUPOS.map(g => {
                    const t = etiqueta(n, g);
                    return `<td><button type="button" class="bq-celda ${marcadas.has(clave(t)) ? 'on' : ''}" data-clase="${t}" aria-pressed="${marcadas.has(clave(t))}">${t}</button></td>`;
                }).join('') + '</tr>';
            }
            el.querySelector('.bq-tabla').innerHTML = h + '</table>';
            const salones = SALONES[select.value] || [];
            el.querySelector('.bq-salones').innerHTML = salones.length
                ? '<span class="bq-salones-t">Salones del colegio:</span>' + salones.map(s =>
                    `<button type="button" class="bq-celda ${marcadas.has(clave(s)) ? 'on' : ''}" data-clase="${esc(s)}" aria-pressed="${marcadas.has(clave(s))}">${esc(s)}</button>`).join('')
                : '';
            el.querySelector('.bq-chips').innerHTML = items.length
                ? items.map((x, n) => `<span class="cl-chip">${esc(x)} <button type="button" data-quitar="${n}" aria-label="Quitar">✕</button></span>`).join('')
                : '<span style="font-size:12px; color:var(--text-muted)">Sin grados seleccionados</span>';
            resumir();
        }

        el.addEventListener('click', e => {
            const celda = e.target.closest('[data-clase]');
            if (celda) return alternar(celda.dataset.clase);
            const tipo = e.target.closest('[data-tipo]');
            if (tipo) { materia.value = tipo.dataset.tipo; return pintarMateria(); }
            const quitar = e.target.closest('[data-quitar]');
            if (quitar) { const items = lista(); items.splice(+quitar.dataset.quitar, 1); return guardar(items); }
            if (e.target.closest('.bq-sumar')) return sumarOtro();
            if (e.target.closest('.bq-quitar')) el.remove();
        });
        zona.addEventListener('change', e => {
            if (!e.target.matches('.bq-lista')) return;
            const propia = zona.querySelector('.bq-propia');
            propia.hidden = e.target.value !== OTRA;
            materia.value = e.target.value === OTRA ? propia.value.trim() : e.target.value;
            if (!propia.hidden) propia.focus();
            resumir();
        });
        zona.addEventListener('input', e => {
            if (e.target.matches('.bq-propia')) { materia.value = e.target.value.trim(); resumir(); }
        });
        const otro = el.querySelector('.bq-otro');
        function sumarOtro() {
            const nuevos = separar(otro.value).filter(x => !lista().some(y => clave(y) === clave(x)));
            otro.value = '';
            guardar(lista().concat(nuevos));
        }
        otro.addEventListener('keydown', e => { if (e.key === 'Enter') { e.preventDefault(); sumarOtro(); } });
        // Lo escrito sin pulsar Enter también se guarda
        otro.addEventListener('blur', () => { if (otro.value.trim()) sumarOtro(); });
        select.addEventListener('change', () => { ultimoNivel = select.value; pintarMateria(); pintar(); });
        ultimoNivel = select.value || ultimoNivel;
        pintarMateria();
        pintar();
    }

    const iniciales = @json(array_values($bloques));
    // Con varios bloques se muestran cerrados (una línea cada uno) para que el formulario no se haga enorme
    (iniciales.length ? iniciales : [{}]).forEach(d => agregar(d, iniciales.length < 2));
    document.getElementById('bq-agregar').addEventListener('click', () => {
        contenedor.querySelectorAll('.bq').forEach(b => b.open = false);
        agregar({});
    });
})();
</script>
