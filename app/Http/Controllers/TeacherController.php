<?php

namespace App\Http\Controllers;

use App\Helpers\ImportacionesTemporales;
use App\Helpers\AccesoColegios;
use App\Helpers\Clases;
use App\Models\ActivityLog;
use App\Models\Teacher;
use App\Models\School;
use App\Services\ImportacionDocentes;
use App\Services\PlantillaDocentes;
use App\Traits\BloqueaColegioInactivo;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class TeacherController extends Controller
{
    use BloqueaColegioInactivo;

    /** Docentes por página: con cientos de docentes, dibujarlos todos de golpe agota la memoria. */
    private const POR_PAGINA = 50;

    public function index(Request $request, School $school)
    {
        $teachers = $school->teachers()->with(['roles', 'assignments'])
            ->orderBy('name')->orderBy('last_name')->get();

        $porClase = [];   // nivel => etiqueta => ['orden', 'docentes' => [...]]
        $materias = [];
        $grupos = [];
        $sinClases = 0;

        // Primero solo lo necesario para filtrar y contar (todos los docentes)...
        $todas = $teachers->map(function (Teacher $t) use (&$porClase, &$materias, &$grupos, &$sinClases) {
            $clases = $t->clases();
            $nombre = trim($t->name . ' ' . $t->last_name);
            $puestos = $t->puestos();
            // Los niveles de dirección o coordinación también sirven para filtrar
            $nivelesPuesto = array_values(array_unique(array_merge([], ...array_column($puestos, 'niveles'))));
            if ($clases === [] && $puestos === []) {
                $sinClases++;
            }

            foreach ($clases as $c) {
                if ($c['subject'] !== '') {
                    $materias[$c['subject']] = true;
                }
                if ($c['grade'] === '' && $c['group'] === '') {
                    continue;
                }
                $nivel = $c['level'] !== '' ? $c['level'] : Clases::SIN_NIVEL;
                $etiqueta = Clases::etiqueta($c['grade'], $c['group']);
                $grupos[$etiqueta] = true;
                $porClase[$nivel][$etiqueta]['orden'] = [$c['grade'], $c['group']];
                $porClase[$nivel][$etiqueta]['docentes'][] = ['nombre' => $nombre, 'materia' => $c['subject']];
            }

            return [
                'teacher' => $t,
                'nombre'  => $nombre,
                'clases'  => $clases,
                'puestos' => $puestos,
                'nivelesPuesto' => $nivelesPuesto,
                'filtro'  => [
                    'texto'    => mb_strtolower($nombre . ' ' . $t->email . ' ' . $t->mee_username),
                    'clases'   => array_merge(array_map(fn ($c) => [
                        $c['level'] !== '' ? $c['level'] : Clases::SIN_NIVEL,
                        $c['subject'],
                        Clases::etiqueta($c['grade'], $c['group']),
                    ], $clases), array_map(fn ($n) => [$n, '', ''], $nivelesPuesto)),
                ],
            ];
        });

        uksort($porClase, fn ($a, $b) => Clases::ordenNivel($a) <=> Clases::ordenNivel($b) ?: strnatcasecmp($a, $b));
        foreach ($porClase as &$lista) {
            uasort($lista, fn ($a, $b) => strnatcasecmp($a['orden'][0], $b['orden'][0]) ?: strnatcasecmp($a['orden'][1], $b['orden'][1]));
        }
        unset($lista);

        $niveles = $todas->flatMap(fn ($f) => array_merge(array_column($f['clases'], 'level'), $f['nivelesPuesto']))
            ->map(fn ($n) => $n !== '' ? Clases::nivel($n) : Clases::SIN_NIVEL)->unique()
            ->sortBy(fn ($n) => Clases::ordenNivel($n))->values();
        $materias = collect(array_keys($materias))->sort(SORT_NATURAL | SORT_FLAG_CASE)->values();
        $grupos = collect(array_keys($grupos))->sort(SORT_NATURAL | SORT_FLAG_CASE)->values();
        $totalClases = array_sum(array_map('count', $porClase));

        // ...luego los filtros (las mismas reglas que aplica la pantalla) y la página
        $filtros = [
            'q'       => trim((string) $request->query('q', '')),
            'nivel'   => (string) $request->query('nivel', ''),
            'materia' => (string) $request->query('materia', ''),
            'grupo'   => (string) $request->query('grupo', ''),
        ];
        $sinAcentos = fn ($s) => mb_strtolower(Str::ascii((string) $s));
        $terminos = array_filter(preg_split('/\s+/', $sinAcentos($filtros['q'])));
        $filtradas = $todas->filter(function ($f) use ($filtros, $terminos, $sinAcentos) {
            $texto = $sinAcentos($f['filtro']['texto']);
            foreach ($terminos as $termino) {
                if (!str_contains($texto, $termino)) {
                    return false;
                }
            }
            if ($filtros['nivel'] === '' && $filtros['materia'] === '' && $filtros['grupo'] === '') {
                return true;
            }

            // Nivel, materia y grupo deben cumplirse en una misma clase
            return collect($f['filtro']['clases'])->contains(fn ($c) =>
                ($filtros['nivel'] === '' || $c[0] === $filtros['nivel'])
                && ($filtros['materia'] === '' || $c[1] === $filtros['materia'])
                && ($filtros['grupo'] === '' || $c[2] === $filtros['grupo']));
        })->values();

        $pagina = max(1, (int) $request->query('page', 1));
        $ultima = max(1, (int) ceil($filtradas->count() / self::POR_PAGINA));
        $pagina = min($pagina, $ultima);

        // Lo pesado (grupos y credenciales) solo para los docentes de esta página
        $fichas = new \Illuminate\Pagination\LengthAwarePaginator(
            $filtradas->forPage($pagina, self::POR_PAGINA)->map(fn ($f) => $f + [
                'grupos' => Clases::agrupar($f['clases']),
                'cred'   => $f['teacher']->datosCredenciales($school->name),
            ])->values(),
            $filtradas->count(), self::POR_PAGINA, $pagina,
            ['path' => $request->url(), 'query' => array_filter($filtros, fn ($v) => $v !== '')]
        );

        return view('teachers.index', compact(
            'school', 'teachers', 'fichas', 'porClase', 'niveles', 'materias', 'grupos', 'totalClases', 'sinClases', 'filtros'
        ));
    }

    public function create(School $school)
    {
        if ($redirect = $this->bloqueadoPorInactivo($school)) {
            return $redirect;
        }

        return view('teachers.create', compact('school'));
    }

    public function store(Request $request, School $school)
    {
        if ($redirect = $this->bloqueadoPorInactivo($school)) {
            return $redirect;
        }

        $this->validar($request);
        $clases = $this->clasesDelFormulario($request);

        $teacher = $school->teachers()->create($this->datos($request, $clases));

        $teacher->guardarRoles($request->input('roles', []), $request->input('niveles', []));
        $teacher->guardarClases($clases);

        ActivityLog::log('docente', "Docente \"{$request->name} {$request->last_name}\" registrado en {$school->name}", $school->id, '👨‍🏫');

        return redirect()->route('schools.teachers.index', $school)
                         ->with('success', 'Docente registrado correctamente.');
    }

    public function edit(Teacher $teacher)
    {
        $teacher->load(['roles', 'assignments']);
        return view('teachers.edit', compact('teacher'));
    }

    public function update(Request $request, Teacher $teacher)
    {
        $this->validar($request);
        $clases = $this->clasesDelFormulario($request);

        $teacher->update($this->datos($request, $clases));

        $teacher->guardarRoles($request->input('roles', []), $request->input('niveles', []));
        $teacher->guardarClases($clases);

        ActivityLog::log('docente', "Docente \"{$teacher->name} {$teacher->last_name}\" actualizado en {$teacher->school->name}", $teacher->school_id, '✏️');

        return redirect()->route('schools.teachers.index', $teacher->school)
                         ->with('success', 'Docente actualizado correctamente.');
    }

    public function destroy(Teacher $teacher)
    {
        $school = $teacher->school;
        $nombre = "{$teacher->name} {$teacher->last_name}";
        $teacher->delete();
        ActivityLog::log('docente', "Docente \"{$nombre}\" eliminado de {$school->name}", $school->id, '🗑️');
        return redirect()->route('schools.teachers.index', $school)
                         ->with('success', 'Docente eliminado correctamente.');
    }

    public function destroyAll(School $school)
    {
        $total = $school->teachers()->count();
        $school->teachers()->get()->each->delete();
        ActivityLog::log('docente', "Eliminados {$total} docente(s) de {$school->name}", $school->id, '🗑️');
        return redirect()->route('schools.teachers.index', $school)
                         ->with('success', "{$total} docente(s) eliminados correctamente.");
    }

    // ── Importación masiva ──────────────────────────────────────────────

    /** Paso 1: lee el archivo y muestra la vista previa; todavía no guarda nada. */
    public function importarMasivo(Request $request, School $school, ImportacionDocentes $importacion)
    {
        if ($redirect = $this->bloqueadoPorInactivo($school)) {
            return $redirect;
        }

        $request->validate(['archivo' => 'required|file|mimes:xlsx,xls,xlsm,csv,txt|max:20480']);

        try {
            $leido = $importacion->leer($request->file('archivo')->getPathname());
        } catch (\Throwable $e) {
            report($e);

            return redirect()->route('schools.teachers.index', $school)
                ->with('error', 'No se pudo leer el archivo. Usa la plantilla de docentes e inténtalo de nuevo.');
        }

        if ($leido['docentes'] === []) {
            return redirect()->route('schools.teachers.index', $school)
                ->with('error', 'No encontré docentes en la hoja «Docentes» del archivo. ' . implode(' ', $leido['errores']));
        }

        ImportacionesTemporales::limpiarVencidas();
        $token = (string) Str::uuid();
        Storage::disk('local')->put(
            "importaciones/docentes-{$token}.json",
            json_encode(['school_id' => $school->id, 'docentes' => $leido['docentes']], JSON_UNESCAPED_UNICODE)
        );

        $clasificados = $importacion->clasificar($school, $leido['docentes']);
        $avisosConfirmacion = $importacion->avisosContraColegio($school, $clasificados);

        return view('teachers.import-preview', [
            'school'             => $school,
            'token'              => $token,
            'docentes'           => $clasificados,
            'errores'            => $leido['errores'],
            'avisosConfirmacion' => $avisosConfirmacion,
        ]);
    }

    /** Paso 2: guarda lo que se mostró en la vista previa. */
    public function confirmarImportacion(Request $request, School $school, ImportacionDocentes $importacion)
    {
        if ($redirect = $this->bloqueadoPorInactivo($school)) {
            return $redirect;
        }

        $request->validate([
            'token' => 'required|uuid',
            'modo'  => 'required|in:solo_nuevos,agregar,reemplazar',
        ]);

        ImportacionesTemporales::limpiarVencidas();
        $disco = Storage::disk('local');
        $ruta = "importaciones/docentes-{$request->token}.json";

        if (!$disco->exists($ruta)) {
            return redirect()->route('schools.teachers.index', $school)
                ->with('error', 'La vista previa ya expiró. Vuelve a subir el archivo.');
        }

        $datos = json_decode($disco->get($ruta), true);
        abort_unless(($datos['school_id'] ?? null) === $school->id, 403);

        $conteo = $importacion->aplicar($school, $datos['docentes'], $request->modo);
        $disco->delete($ruta);

        $msg = "{$conteo['nuevos']} docente(s) nuevos registrados";
        if ($conteo['actualizados']) {
            $msg .= ", {$conteo['actualizados']} actualizados";
        }
        if ($conteo['omitidos']) {
            $msg .= ", {$conteo['omitidos']} ya existían y se omitieron";
        }

        if ($conteo['nuevos'] || $conteo['actualizados']) {
            ActivityLog::log('docente', "Importación masiva en {$school->name}: {$conteo['nuevos']} nuevo(s), {$conteo['actualizados']} actualizado(s)", $school->id, '👨‍🏫');
        }

        return redirect()->route('schools.teachers.index', $school)->with('success', $msg . '.');
    }

    public function downloadTemplate(Request $request, PlantillaDocentes $plantilla)
    {
        // Desde un colegio, la plantilla incluye sus clases tal como las llama
        $school = $request->filled('colegio') ? School::find($request->integer('colegio')) : null;
        if ($school && !AccesoColegios::puedeGestionar($request->user(), $school)) {
            $school = null;
        }

        $tempFile = tempnam(sys_get_temp_dir(), 'tpl_');
        (new Xlsx($plantilla->crear($school)))->save($tempFile);

        return response()->download($tempFile, 'plantilla-docentes.xlsx', [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ])->deleteFileAfterSend(true);
    }

    // ── Helpers privados ────────────────────────────────────────────────

    private function validar(Request $request): void
    {
        $request->validate([
            'name'              => 'required|string|max:255',
            'last_name'         => 'required|string|max:255',
            'email'             => 'nullable|email',
            'roles'             => 'nullable|array',
            'roles.*'           => 'string',
            'niveles'           => 'nullable|array',
            'niveles.*'         => 'array',
            'niveles.*.*'       => 'string|max:50',
            'subject'           => 'nullable|string|in:auto,ECA,ELT,ambos,ninguno',
            'grade'             => 'nullable|string|max:100',
            'bloques'           => 'nullable|array|max:60',
            'bloques.*.level'   => 'nullable|string|max:100',
            'bloques.*.subject' => 'nullable|string|max:120',
            'bloques.*.clases'  => 'nullable|string|max:500',
        ]);
    }

    /** Convierte los bloques "nivel + materia + grados y grupos" del formulario en clases. */
    private function clasesDelFormulario(Request $request): array
    {
        $bloques = $request->input('bloques', []);
        // Compatibilidad: formulario antiguo con un solo campo "grado"
        if ($bloques === [] && $request->filled('grade')) {
            $bloques = [['clases' => $request->input('grade')]];
        }

        $clases = [];
        foreach ($bloques as $bloque) {
            $nivel = trim((string) ($bloque['level'] ?? ''));
            $materia = trim((string) ($bloque['subject'] ?? ''));
            $leido = Clases::parsear($bloque['clases'] ?? '');
            $nivel = $nivel !== '' ? $nivel : (string) $leido['nivel'];
            $grupos = $leido['clases'];
            if ($grupos === [] && ($nivel !== '' || $materia !== '')) {
                $grupos = [['grade' => '', 'group' => '']];
            }
            foreach ($grupos as $g) {
                $clases[] = ['level' => $nivel, 'grade' => $g['grade'], 'group' => $g['group'], 'subject' => $materia];
            }
        }

        return Clases::unicas($clases);
    }

    private function datos(Request $request, array $clases): array
    {
        $datos = $request->only(['name', 'last_name', 'email', 'mee_username', 'mee_password']);

        $area = $request->input('subject');
        if ($area === null || $area === 'auto') {
            $area = Teacher::areaDesdeMaterias(array_column($clases, 'subject'));
        }
        $datos['subject'] = $area;

        return $datos;
    }
}
