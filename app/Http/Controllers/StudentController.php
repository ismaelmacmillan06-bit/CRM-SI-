<?php

namespace App\Http\Controllers;

use App\Helpers\ImportacionesTemporales;
use App\Helpers\Clases;
use App\Helpers\Niveles;
use App\Models\ActivityLog;
use App\Models\Student;
use App\Models\School;
use App\Traits\BloqueaColegioInactivo;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Smalot\PdfParser\Parser;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Drawing;
use PhpOffice\PhpSpreadsheet\Worksheet\PageSetup;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class StudentController extends Controller
{
    use BloqueaColegioInactivo;

    public function index(Request $request, School $school)
    {
        $perPage = (int) $request->query('per_page', 50);
        if (!in_array($perPage, [50, 100, 200], true)) {
            $perPage = 50;
        }

        // La búsqueda corre en el servidor sobre todos los alumnos del colegio, no solo la
        // página actual. Cada palabra debe aparecer en algún campo, así "Leonardo Gonzales"
        // encuentra al alumno aunque el nombre y el apellido estén en columnas distintas.
        $q = trim((string) $request->query('q', ''));
        $terminos = preg_split('/\s+/u', $q, -1, PREG_SPLIT_NO_EMPTY) ?: [];

        $clasesDisponibles = $this->clasesDisponibles($school);
        // Filtros por nivel y por clase formada. El nivel agrupa sus variantes (Preparatoria = Bachillerato)
        $nivelDe = fn (array $c) => $c['level_val'] !== '' ? Clases::nivel($c['level_val']) : 'Sin nivel';
        $nivelesFormados = $clasesDisponibles->groupBy($nivelDe)->sortBy(fn ($grupo, $nivel) => Clases::ordenNivel($nivel));
        $claseActiva = $clasesDisponibles->firstWhere('key', (string) $request->query('clase', ''));
        $nivelActivo = $claseActiva ? $nivelDe($claseActiva) : (string) $request->query('nivel', '');
        if (! $nivelesFormados->has($nivelActivo)) {
            $nivelActivo = '';
        }

        $students = $school->students()
            ->when($claseActiva, function ($query) use ($claseActiva) {
                foreach (['level' => $claseActiva['level_val'], 'grade' => $claseActiva['grade_val']] as $columna => $valor) {
                    $query->whereRaw("TRIM(COALESCE({$columna}, '')) = ?", [$valor]);
                }
            })
            ->when($nivelActivo !== '' && ! $claseActiva, function ($query) use ($nivelesFormados, $nivelActivo) {
                $valores = $nivelesFormados[$nivelActivo]->pluck('level_val')->unique()->values()->all();
                $query->where(function ($sub) use ($valores) {
                    foreach ($valores as $valor) {
                        $sub->orWhereRaw("TRIM(COALESCE(level, '')) = ?", [$valor]);
                    }
                });
            })
            ->when($terminos !== [], function ($query) use ($terminos) {
                foreach ($terminos as $termino) {
                    $like = '%' . addcslashes($termino, '\\%_') . '%';
                    $query->where(function ($sub) use ($like) {
                        foreach (['name', 'last_name', 'mee_username', 'level', 'grade'] as $columna) {
                            $sub->orWhere($columna, 'like', $like);
                        }
                    });
                }
            })
            ->orderBy('level')->orderBy('grade')->orderBy('name')
            ->paginate($perPage)
            ->withQueryString();

        // Niveles configurados en el colegio (para dropdown de alta masiva)
        $nivelesDelColegio = $school->schoolLevels()->with('level')->get()
            ->pluck('level.name')->filter()->sort()->values();

        // Conteo de alumnos por nivel (sobre el total del colegio, no solo la página actual).
        // Se agrupa por nivel canónico (App\Helpers\Niveles) para que "Preparatoria"/
        // "Bachillerato" (o "Licenciatura"/"Universidad") sumen en una sola card.
        $porNivelRaw = $school->students()
            ->whereNotNull('level')->where('level', '!=', '')
            ->selectRaw('level, count(*) as total')
            ->groupBy('level')
            ->pluck('total', 'level');

        $porNivel = collect();
        foreach ($porNivelRaw as $levelRaw => $total) {
            $canon = Niveles::canonico($levelRaw) ?? $levelRaw;
            $porNivel[$canon] = ($porNivel[$canon] ?? 0) + $total;
        }
        $porNivel = $porNivel->sortKeys();

        $totalAlumnos = $school->students()->count();
        $docentesPorClase = Clases::docentesPorClase($school->teachers()->with('assignments')->get());

        return view('students.index', compact(
            'school', 'students', 'nivelesDelColegio', 'porNivel', 'perPage', 'q',
            'clasesDisponibles', 'claseActiva', 'totalAlumnos', 'docentesPorClase',
            'nivelesFormados', 'nivelActivo'
        ));
    }

    public function create(School $school)
    {
        if ($redirect = $this->bloqueadoPorInactivo($school)) {
            return $redirect;
        }

        $nivelesDelColegio = $school->schoolLevels()->with('level')->get()
            ->pluck('level.name')->filter()->sort()->values();
        return view('students.create', compact('school', 'nivelesDelColegio'));
    }

    public function store(Request $request, School $school)
    {
        if ($redirect = $this->bloqueadoPorInactivo($school)) {
            return $redirect;
        }

        $request->validate([
            'name'         => 'required|string|max:255',
            'last_name'    => 'required|string|max:255',
            // mee_username es único globalmente: un usuario MEE pertenece a un solo alumno
            'mee_username' => 'required|string|max:255|unique:students,mee_username',
            'mee_password' => 'required|string|max:255',
            'grade'        => 'nullable|string|max:100',
            'level'        => 'nullable|string|max:100',
        ], [
            'mee_username.unique' => 'Este usuario MEE ya está registrado en el sistema.',
        ]);

        $student = $school->students()->create($request->only(['name', 'last_name', 'mee_username', 'mee_password', 'grade', 'level']));

        ActivityLog::log('alumno', "Alumno \"{$request->name} {$request->last_name}\" registrado en {$school->name}", $school->id, '👨‍🎓');

        return redirect()->route('schools.students.index', $school)
                         ->with('success', 'Alumno registrado correctamente.');
    }

    public function uploadPdf(Request $request, School $school)
    {
        if ($redirect = $this->bloqueadoPorInactivo($school)) {
            return $redirect;
        }

        $request->validate([
            'pdf_file' => 'required|file|mimes:pdf|max:10240',
            'grade'    => 'nullable|string|max:100',
            'level'    => 'nullable|string|max:100',
        ]);

        $grade = $request->grade;
        $level = $request->level;

        $faltantes = $this->nivelesFaltantes($school, [$level]);
        if ($faltantes) {
            return back()->with('error', $this->mensajeNivelesFaltantes($faltantes));
        }

        try {
            $parser = new Parser();
            $pdf    = $parser->parseFile($request->file('pdf_file')->getPathname());
            $text   = $pdf->getText();

            // Extraer datos del PDF
            $students = $this->extractStudentsFromPdf($text);

            if (empty($students)) {
                return back()->with('error', 'No se pudieron extraer alumnos del PDF. Verifica el formato.');
            }

            $count = 0;

            foreach ($students as $student) {
                // Evitar duplicados por username
                $exists = $school->students()->where('mee_username', $student['mee_username'])->exists();
                if (!$exists) {
                    $school->students()->create([
                        'name'         => $student['name'],
                        'last_name'    => $student['last_name'],
                        'mee_username' => $student['mee_username'],
                        'mee_password' => $student['mee_password'],
                        'grade'        => $grade,
                        'level'        => $level,
                    ]);
                    $count++;
                }
            }

            if ($count > 0) {
                ActivityLog::log('alumno', "Importación PDF: {$count} alumno(s) registrados en {$school->name}", $school->id, '📄');
            }

            return redirect()->route('schools.students.index', $school)
                             ->with('success', "✅ Se registraron {$count} alumnos correctamente.");

        } catch (\Exception $e) {
            return back()->with('error', 'Error al procesar el PDF: ' . $e->getMessage());
        }
    }

private function extractStudentsFromPdf(string $text): array
{
    $students = [];

    $text = preg_replace('/\s+/', ' ', $text);

    // UN SOLO regex captura usuario + nombre + contraseña juntos.
    // Elimina por completo el problema de alineación entre dos arrays separados.
    //
    // Estructura del PDF de MEE (2 columnas, extracción fila por fila):
    //   Col. izq: [Nombre] Your username: [user] Go to site [URL]
    //   Col. der: [Nombre] Your password: [pass]
    //
    // El nombre se toma de la columna derecha (justo antes de "Your password:"),
    // donde nunca hay contaminación de la contraseña del alumno anterior.
    // El .*? (no-codicioso + DOTALL) salta la URL y cualquier texto intermedio.
    //
    // Cada palabra del nombre usa (?!\S) = fin de token completo, para no
    // hacer match parcial dentro de contraseñas (ej: "Tmdh" en "TmdhGQGXaW").
    //
    // Soporta inglés ("Your username:" / "Your password:") y
    // español ("Tu nombre de usuario:" / "Tu contraseña:").
    $titleWord = '[A-ZÁÉÍÓÚÜÑ][a-záéíóúüñ]+(?!\S)';
    $capsWord  = '[A-ZÁÉÍÓÚÜÑ]{2,}(?!\S)';
    $lowerWord = '[a-záéíóúüñ]{2,}(?!\S)';
    $firstWord = "(?:{$titleWord}|{$capsWord})";
    $nextWord  = "(?:{$titleWord}|{$capsWord}|{$lowerWord})";

    $pattern = '/(?:Your username:|Tu nombre de usuario:)\s*(\S+)'
             . '\s+(?:Go to site|Ir al sitio).*?'
             . '(' . $firstWord . '(?:\s+' . $nextWord . '){1,5})'
             . '\s+(?:Your password:|Tu contraseña:)\s*(\S+)/su';

    preg_match_all($pattern, $text, $matches, PREG_SET_ORDER);

    foreach ($matches as $match) {
        $username  = trim($match[1]);
        $fullName  = trim($match[2]);
        $password  = trim($match[3]);

        $nameParts = explode(' ', $fullName);
        $name      = array_shift($nameParts);
        $lastName  = implode(' ', $nameParts);

        $students[] = [
            'name'         => $name,
            'last_name'    => $lastName,
            'mee_username' => $username,
            'mee_password' => $password,
        ];
    }

    return $students;
}

    public function edit(Student $student)
    {
        return view('students.edit', compact('student'));
    }

    public function update(Request $request, Student $student)
    {
        $request->validate([
            'name'         => 'required|string|max:255',
            'last_name'    => 'required|string|max:255',
            // Excluir al propio alumno para que pueda guardarse sin cambiar su username
            'mee_username' => "required|string|max:255|unique:students,mee_username,{$student->id}",
            'mee_password' => 'required|string|max:255',
            'grade'        => 'nullable|string|max:100',
            'level'        => 'nullable|string|max:100',
        ], [
            'mee_username.unique' => 'Este usuario MEE ya está registrado en otro alumno.',
        ]);

        $student->update($request->only(['name', 'last_name', 'mee_username', 'mee_password', 'grade', 'level']));

        ActivityLog::log('alumno', "Alumno \"{$student->name} {$student->last_name}\" actualizado en {$student->school->name}", $student->school_id, '✏️');

        return redirect()->route('schools.students.index', $student->school)
                         ->with('success', 'Alumno actualizado correctamente.');
    }

    public function destroy(Student $student)
    {
        $school = $student->school;
        $nombre = "{$student->name} {$student->last_name}";
        $student->delete();
        ActivityLog::log('alumno', "Alumno \"{$nombre}\" eliminado de {$school->name}", $school->id, '🗑️');
        return redirect()->route('schools.students.index', $school)
                         ->with('success', 'Alumno eliminado correctamente.');
    }

    /**
     * Normaliza un encabezado de columna para compararlo sin acentos,
     * mayúsculas ni espacios/paréntesis (ej. "Nombre (s)" -> "nombres").
     */
    private function normalizarEncabezado($valor): string
    {
        $s = (string) $valor;
        $s = \Normalizer::normalize($s, \Normalizer::FORM_D);
        $s = preg_replace('/\p{Mn}/u', '', $s);
        $s = mb_strtolower(trim($s));
        return preg_replace('/[^a-z0-9]/', '', $s);
    }

    /**
     * De una lista de niveles usados en una carga (uno por alumno, o repetido
     * si es el mismo para todos), devuelve los nombres canónicos (Maternal,
     * Preescolar, Primaria, Secundaria, Preparatoria, Licenciatura) que el
     * colegio NO tiene seleccionados. Ignora valores que no correspondan a
     * ningún nivel del catálogo estándar (no se pueden validar).
     */
    private function nivelesFaltantes(School $school, array $nivelesUsados): array
    {
        $catalogMap = [];
        foreach (\App\Models\Level::pluck('name') as $nombreCatalogo) {
            $catalogMap[$this->normalizarEncabezado($nombreCatalogo)] = $nombreCatalogo;
        }

        $configurados = $school->schoolLevels()->with('level')->get()
            ->pluck('level.name')->filter()
            ->map(fn($n) => $this->normalizarEncabezado($n))->all();

        $faltantes = [];
        foreach ($nivelesUsados as $nivel) {
            $nivel = trim((string) $nivel);
            if ($nivel === '') continue;
            $norm = $this->normalizarEncabezado($nivel);
            if (!isset($catalogMap[$norm])) continue; // no es un nivel estándar, no se valida
            if (!in_array($norm, $configurados, true)) {
                $faltantes[$norm] = $catalogMap[$norm];
            }
        }

        return array_values($faltantes);
    }

    private function mensajeNivelesFaltantes(array $faltantes): string
    {
        $lista = implode(', ', $faltantes);
        return count($faltantes) === 1
            ? "Tu colegio no tiene {$lista} seleccionado. Selecciónalo antes de cargar tus alumnos."
            : "Tu colegio no tiene estos niveles seleccionados: {$lista}. Selecciónalos antes de cargar tus alumnos.";
    }

    public function previsualizarImportacion(Request $request, School $school)
    {
        if ($redirect = $this->bloqueadoPorInactivo($school)) {
            return $redirect;
        }

        $request->validate([
            'excel_file' => 'required|file|mimes:xlsx,xls,csv,txt|max:10240',
            'level'      => 'nullable|string|max:100',
            'grade'      => 'nullable|string|max:100',
        ], [
            'excel_file.mimes' => 'Solo se aceptan archivos Excel (.xlsx, .xls) o CSV (.csv).',
            'excel_file.max'   => 'El archivo no puede superar 10 MB.',
        ]);

        try {
            $filas = $this->leerFilasImportacion($request->file('excel_file'), $request->level, $request->grade);
        } catch (\Exception $e) {
            return back()->with('error', 'Error al procesar el Excel: ' . $e->getMessage());
        }

        $faltantes = $this->nivelesFaltantes($school, array_column($filas, 'nivel'));
        if ($faltantes) {
            return back()->with('error', $this->mensajeNivelesFaltantes($faltantes));
        }

        ImportacionesTemporales::limpiarVencidas();
        $token = (string) Str::uuid();
        Storage::disk('local')->put(
            "importaciones/{$token}.json",
            json_encode(['school_id' => $school->id, 'filas' => $filas], JSON_UNESCAPED_UNICODE)
        );

        return view('students.import-preview', [
            'school'  => $school,
            'token'   => $token,
            'resumen' => $resumen = $this->clasificarFilasImportacion($school, $filas),
            'grupos'  => $this->gruposDeCarga($resumen, null),
        ]);
    }

    public function confirmarImportacion(Request $request, School $school)
    {
        if ($redirect = $this->bloqueadoPorInactivo($school)) {
            return $redirect;
        }

        $request->validate([
            'token' => 'required|uuid',
            'modo'  => 'required|in:solo_nuevos,nuevos_y_actualizar',
        ]);

        ImportacionesTemporales::limpiarVencidas();
        $disk = Storage::disk('local');
        $ruta = "importaciones/{$request->token}.json";

        if (!$disk->exists($ruta)) {
            return redirect()->route('schools.students.index', $school)
                ->with('error', 'La validación ya expiró. Vuelve a subir el archivo.');
        }

        $datos = json_decode($disk->get($ruta), true);
        abort_unless(($datos['school_id'] ?? null) === $school->id, 403);

        $resumen    = $this->clasificarFilasImportacion($school, $datos['filas']);
        $actualizar = $request->modo === 'nuevos_y_actualizar';

        DB::transaction(function () use ($school, $resumen, $actualizar) {
            foreach ($resumen['nuevos'] as $f) {
                $school->students()->create([
                    'name'         => $f['nombre'],
                    'last_name'    => $f['apellido'],
                    'mee_username' => $f['usuario'],
                    'mee_password' => $f['contrasena'],
                    'level'        => $f['nivel'],
                    'grade'        => $f['grado'],
                ]);
            }

            if ($actualizar) {
                foreach ($resumen['actualizar'] as $item) {
                    $school->students()->whereKey($item['id'])->first()?->update($item['valores']);
                }
            }
        });

        $disk->delete($ruta);

        $creados      = count($resumen['nuevos']);
        $actualizados = $actualizar ? count($resumen['actualizar']) : 0;

        if ($creados > 0 || $actualizados > 0) {
            ActivityLog::log('alumno', "Importación Excel en {$school->name}: {$creados} nuevo(s), {$actualizados} actualizado(s)", $school->id, '📊');
        }

        return redirect()->route('schools.students.index', $school)
                         ->with('carga_alumnos', ['grupos' => $this->gruposDeCarga($resumen, $actualizar)]);
    }

    /**
     * Arma los grupos desplegables de una carga (para la validación previa, con
     * $actualizar en null, y para el resultado). Se listan como máximo 300 por
     * grupo; el total siempre es el real.
     */
    private function gruposDeCarga(array $resumen, ?bool $actualizar): array
    {
        $previa = $actualizar === null;
        $fila = fn (array $f, array $detalle) => [
            'fila'    => $f['fila'],
            'nombre'  => $f['nombre_completo'] ?? trim($f['nombre'] . ' ' . ($f['apellido'] ?? '')),
            'usuario' => $f['usuario'],
            'detalle' => $detalle,
        ];
        $clase = fn (array $f) => [collect([$f['nivel'] ?? '', $f['grado'] ?? ''])->filter()->implode(' · ')];
        // En el resultado solo se dice qué campos cambiaron; el antes y después se ve al validar
        $cambios = function (array $item) use ($previa) {
            $item['nombre_completo'] = $item['nombre'];
            $detalle = $previa
                ? array_map(fn ($c) => $c['campo'] . ': ' . (($c['antes'] ?? '') !== '' ? $c['antes'] : '—') . ' → ' . $c['despues'], $item['cambios'])
                : ['Cambió: ' . implode(', ', array_column($item['cambios'], 'campo'))];

            return [$item, $detalle];
        };

        $n = fn (array $lista, string $uno, string $varios) => count($lista) === 1 ? $uno : $varios;
        $grupo = fn (string $tono, string $titulo, string $corto, ?string $nota, array $lista, \Closure $armar) => [
            'tono'   => $tono,
            'titulo' => $titulo,
            'corto'  => $corto,
            'nota'   => $nota,
            'total'  => count($lista),
            'filas'  => array_map($armar, array_slice($lista, 0, 300)),
        ];

        return [
            $grupo('nuevo', $previa ? $n($resumen['nuevos'], 'alumno nuevo', 'alumnos nuevos') : $n($resumen['nuevos'], 'alumno nuevo cargado', 'alumnos nuevos cargados'), $n($resumen['nuevos'], 'nuevo', 'nuevos'), $previa ? 'Se van a crear' : null,
                $resumen['nuevos'], fn ($f) => $fila($f, $clase($f))),
            $grupo('cambio', $n($resumen['actualizar'], 'ya existía y tiene cambios', 'ya existían y tienen cambios'), $actualizar === false ? 'con cambios sin aplicar' : ($previa ? 'con cambios' : $n($resumen['actualizar'], 'actualizado', 'actualizados')),
                $actualizar === false ? 'No se actualizaron porque elegiste cargar solo los nuevos' : ($previa ? 'Solo se actualizan si eliges «actualizar existentes»' : 'Se actualizaron'),
                $resumen['actualizar'], fn ($item) => $fila(...$cambios($item))),
            $grupo('igual', $n($resumen['sin_cambios'], 'ya existía sin cambios', 'ya existían sin cambios'), 'sin cambios', 'No se tocan', $resumen['sin_cambios'], fn ($f) => $fila($f, $clase($f))),
            $grupo('repetido', $n($resumen['duplicados'], 'usuario repetido dentro del archivo', 'usuarios repetidos dentro del archivo'), $n($resumen['duplicados'], 'repetido en el archivo', 'repetidos en el archivo'), 'Solo se toma la primera aparición',
                $resumen['duplicados'], fn ($f) => $fila($f, $clase($f))),
        ];
    }

    /**
     * Lee el archivo subido y devuelve una fila por alumno completo.
     */
    private function leerFilasImportacion($file, $level, $grade): array
    {
        $ext = strtolower($file->getClientOriginalExtension());

        if (in_array($ext, ['csv', 'txt'], true)) {
            $reader = new \PhpOffice\PhpSpreadsheet\Reader\Csv();
            // Excel en español suele guardar el CSV en ANSI y a veces con ";": sin esto los acentos
            // se dañan y todos los alumnos parecerían tener cambios
            $contenido = (string) file_get_contents($file->getPathname());
            $encabezado = strtok($contenido, "\n") ?: '';
            $reader->setDelimiter(substr_count($encabezado, ';') > substr_count($encabezado, ',') ? ';' : ',');
            $reader->setInputEncoding(mb_check_encoding($contenido, 'UTF-8') ? 'UTF-8' : 'CP1252');
            $spreadsheet = $reader->load($file->getPathname());
        } else {
            $spreadsheet = IOFactory::load($file->getPathname());
        }
        $rows = $spreadsheet->getActiveSheet()->toArray(null, true, true, false);

        // Detectar columnas por nombre de encabezado (fila 0), tolerante a
        // acentos/mayúsculas. Soporta tanto el CSV que se usa para dar de
        // alta alumnos en Macmillan (Nombre(s), Apellidos, Usuario,
        // Password, ..., Nivel, Grado, Grupo) como la plantilla clásica
        // (Nombre Completo, Usuario, Contraseña, Clase).
        $NAME_KEYS     = ['nombre', 'nombres', 'nombrecompleto', 'name', 'fullname', 'alumno', 'estudiante'];
        $LASTNAME_KEYS = ['apellidos', 'apellido', 'lastname', 'surname'];
        $USER_KEYS     = ['usuario', 'username', 'user', 'login'];
        $PASS_KEYS     = ['password', 'contrasena', 'contrasenia', 'clave', 'pass'];
        $NIVEL_KEYS    = ['nivel', 'level'];
        $GRADO_KEYS    = ['grado', 'gardo', 'grade'];
        $GRUPO_KEYS    = ['grupo', 'group', 'seccion'];
        $CLASE_KEYS    = ['clase', 'class', 'aula', 'salon'];

        $cols   = [];
        $header = $rows[0] ?? [];
        foreach ($header as $ci => $cell) {
            $h = $this->normalizarEncabezado($cell);
            if ($h === '') continue;
            if (!isset($cols['name'])     && in_array($h, $NAME_KEYS, true))     $cols['name'] = $ci;
            if (!isset($cols['lastname']) && in_array($h, $LASTNAME_KEYS, true)) $cols['lastname'] = $ci;
            if (!isset($cols['user'])     && in_array($h, $USER_KEYS, true))     $cols['user'] = $ci;
            if (!isset($cols['pass'])     && in_array($h, $PASS_KEYS, true))     $cols['pass'] = $ci;
            if (!isset($cols['nivel'])    && in_array($h, $NIVEL_KEYS, true))    $cols['nivel'] = $ci;
            if (!isset($cols['grado'])    && in_array($h, $GRADO_KEYS, true))    $cols['grado'] = $ci;
            if (!isset($cols['grupo'])    && in_array($h, $GRUPO_KEYS, true))    $cols['grupo'] = $ci;
            if (!isset($cols['clase'])    && in_array($h, $CLASE_KEYS, true))    $cols['clase'] = $ci;
        }
        $usaEncabezados = isset($cols['name']) && isset($cols['user']);

        // Saltar la fila de encabezado
        array_shift($rows);

        $filas = [];
        foreach ($rows as $i => $row) {
            if ($usaEncabezados) {
                $nombre     = trim((string) ($row[$cols['name']] ?? ''));
                $apellido   = isset($cols['lastname']) ? trim((string) ($row[$cols['lastname']] ?? '')) : '';
                $usuario    = trim((string) ($row[$cols['user']] ?? ''));
                $contrasena = isset($cols['pass'])  ? trim((string) ($row[$cols['pass']] ?? ''))  : '';
                $nivelFila  = isset($cols['nivel']) ? trim((string) ($row[$cols['nivel']] ?? '')) : '';
                $gradoFila  = isset($cols['grado']) ? trim((string) ($row[$cols['grado']] ?? '')) : '';
                $grupoFila  = isset($cols['grupo']) ? trim((string) ($row[$cols['grupo']] ?? '')) : '';
                $claseFila  = isset($cols['clase']) ? trim((string) ($row[$cols['clase']] ?? '')) : '';

                // Sin columna de Apellidos: asumir que "Nombre" trae el nombre completo
                if (!isset($cols['lastname']) && $apellido === '' && str_contains($nombre, ' ')) {
                    $partes   = preg_split('/\s+/', $nombre, 2);
                    $nombre   = $partes[0];
                    $apellido = $partes[1] ?? '';
                }

                // Combinar Grado + Grupo (ej. "1" + "A" = "1°A"); si no hay,
                // usar la columna Clase directa (formato clásico)
                $gradoFinal = $claseFila;
                if ($gradoFila !== '' || $grupoFila !== '') {
                    $gradoFinal = trim($gradoFila . ($grupoFila !== '' ? '°' . $grupoFila : ''));
                }
            } else {
                // Formato clásico posicional: Nombre Completo | Usuario | Contraseña | Clase
                $nombreCompleto = trim((string) ($row[0] ?? ''));
                $usuario        = trim((string) ($row[1] ?? ''));
                $contrasena     = trim((string) ($row[2] ?? ''));
                $claseFila      = isset($row[3]) ? trim((string) $row[3]) : '';

                $partes   = preg_split('/\s+/', $nombreCompleto, 2);
                $nombre   = $partes[0] ?? '';
                $apellido = $partes[1] ?? '';
                $nivelFila  = '';
                $gradoFinal = $claseFila;
            }

            if ($nombre === '' || $usuario === '' || $contrasena === '') {
                continue; // Fila vacía o incompleta — saltar silenciosamente
            }

            $filas[] = [
                'fila'       => $i + 2,
                'nombre'     => $nombre,
                'apellido'   => $apellido,
                'usuario'    => $usuario,
                'contrasena' => $contrasena,
                'nivel'      => $nivelFila !== '' ? $nivelFila : $level,
                'grado'      => $gradoFinal !== '' ? $gradoFinal : $grade,
            ];
        }

        return $filas;
    }

    /**
     * Clasifica las filas del archivo contra los alumnos que ya existen en el colegio:
     * nuevos (se crean), actualizar (existen y tienen cambios), sin_cambios y duplicados
     * (el mismo usuario aparece más de una vez en el archivo; se toma solo la primera).
     */
    private function clasificarFilasImportacion(School $school, array $filas): array
    {
        // El usuario no distingue mayúsculas: "Ana@x.com" y "ana@x.com" son la misma cuenta
        $clave = fn ($usuario) => mb_strtolower(trim((string) $usuario));
        $existentes = $school->students()->get()->keyBy(fn ($s) => $clave($s->mee_username));

        $resumen = ['nuevos' => [], 'actualizar' => [], 'sin_cambios' => [], 'duplicados' => []];
        $vistos  = [];

        foreach ($filas as $f) {
            if (isset($vistos[$clave($f['usuario'])])) {
                $resumen['duplicados'][] = $f;
                continue;
            }
            $vistos[$clave($f['usuario'])] = true;

            $existente = $existentes->get($clave($f['usuario']));
            if (!$existente) {
                $resumen['nuevos'][] = $f;
                continue;
            }

            $comparar = [
                'name'         => ['Nombre',     $f['nombre'],     $existente->name],
                'last_name'    => ['Apellidos',  $f['apellido'],   $existente->last_name],
                'mee_password' => ['Contraseña', $f['contrasena'], $existente->mee_password],
                'level'        => ['Nivel',      $f['nivel'],      $existente->level],
                'grade'        => ['Grado',      $f['grado'],      $existente->grade],
            ];

            $valores = [];
            $cambios = [];
            foreach ($comparar as $campo => [$etiqueta, $nuevo, $anterior]) {
                // Nivel y grado vacíos en el archivo no borran lo que ya existe
                if (in_array($campo, ['level', 'grade'], true) && (string) $nuevo === '') {
                    continue;
                }
                if ((string) $nuevo !== (string) $anterior) {
                    $valores[$campo] = $nuevo;
                    $cambios[] = ['campo' => $etiqueta, 'antes' => $anterior, 'despues' => $nuevo];
                }
            }

            if ($cambios) {
                $resumen['actualizar'][] = [
                    'id'      => $existente->id,
                    'fila'    => $f['fila'],
                    'usuario' => $f['usuario'],
                    'nombre'  => trim($f['nombre'] . ' ' . $f['apellido']),
                    'cambios' => $cambios,
                    'valores' => $valores,
                ];
            } else {
                $resumen['sin_cambios'][] = $f;
            }
        }

        return $resumen;
    }

    public function destroyAll(School $school)
    {
        $school->students()->delete();
        ActivityLog::log('alumno', "Todos los alumnos de {$school->name} fueron eliminados", $school->id, '🗑️');
        return redirect()->route('schools.students.index', $school)
                         ->with('success', 'Todos los alumnos fueron eliminados.');
    }

    public function exportByClass(Request $request, School $school)
    {
        $request->validate([
            'clases'   => 'required|array|min:1',
            'clases.*' => 'required|string',
            'modo'     => 'nullable|in:hojas,unica',
        ], [
            'clases.required' => 'Selecciona al menos una clase para descargar.',
            'clases.min'      => 'Selecciona al menos una clase para descargar.',
        ]);

        $seleccionadosMap = [];
        foreach ($request->input('clases', []) as $encoded) {
            $decoded = json_decode(base64_decode($encoded, true) ?: '', true);
            if (is_array($decoded) && count($decoded) === 2) {
                $l = trim((string) $decoded[0]);
                $g = trim((string) $decoded[1]);
                $seleccionadosMap[$l . "\0" . $g] = [
                    'level' => $l,
                    'grade' => $g,
                    'label' => ($l !== '' ? $l : 'Sin nivel') . ' · ' . ($g !== '' ? $g : 'Sin grado'),
                ];
            }
        }

        if ($seleccionadosMap === []) {
            return back()->with('error', 'No se seleccionaron clases válidas.');
        }

        $students = $school->students()
            ->orderBy('level')
            ->orderBy('grade')
            ->orderBy('last_name')
            ->orderBy('name')
            ->get(['name', 'last_name', 'level', 'grade', 'mee_username', 'mee_password']);

        $agrupados = [];
        $todos = [];

        foreach ($students as $student) {
            $l = trim((string) $student->level);
            $g = trim((string) $student->grade);
            $pairKey = $l . "\0" . $g;
            if (!isset($seleccionadosMap[$pairKey])) {
                continue;
            }
            $label = $seleccionadosMap[$pairKey]['label'];
            $agrupados[$label] ??= [];
            $agrupados[$label][] = $student;
            $todos[] = $student;
        }

        if ($todos === []) {
            return back()->with('error', 'No se encontraron alumnos en las clases seleccionadas.');
        }

        uksort($agrupados, fn ($a, $b) => strnatcasecmp($a, $b));

        $modo = $request->input('modo', 'hojas');
        $spreadsheet = new Spreadsheet();
        $usedTitles = [];

        if ($modo === 'unica') {
            $sheet = $spreadsheet->getActiveSheet();
            $sheet->setTitle($this->uniqueSheetTitle('Alumnos por clase', $usedTitles));
            $sheet->getTabColor()->setRGB('E2231A');
            $this->writeStudentsSheet(
                $sheet,
                $school,
                $agrupados,
                count($agrupados) . ' ' . (count($agrupados) === 1 ? 'clase' : 'clases')
            );
        } else {
            $first = true;
            $paletteIdx = 0;
            foreach ($agrupados as $classLabel => $classStudents) {
                $sheet = $first ? $spreadsheet->getActiveSheet() : $spreadsheet->createSheet();
                $first = false;
                $sheet->setTitle($this->uniqueSheetTitle($classLabel, $usedTitles));
                $this->writeStudentsSheet(
                    $sheet,
                    $school,
                    [$classLabel => $classStudents],
                    $classLabel,
                    $paletteIdx++
                );
            }
        }

        $spreadsheet->setActiveSheetIndex(0);

        $safeSchoolName = trim(str_replace(['<', '>', ':', '"', '/', '\\', '|', '?', '*'], '-', $school->name), ' .');
        if (count($agrupados) === 1) {
            $singleLabel = trim(str_replace(['<', '>', ':', '"', '/', '\\', '|', '?', '*', '·'], '-', (string) array_key_first($agrupados)), ' .');
            $singleLabel = preg_replace('/\s*-+\s*/', '_', $singleLabel) ?: 'Clase';
            $filename = "Alumnos_{$safeSchoolName}_{$singleLabel}.xlsx";
        } else {
            $filename = "Alumnos_por_clase_{$safeSchoolName}.xlsx";
        }

        ActivityLog::log(
            'alumno',
            'Descarga de alumnos por clase (' . count($agrupados) . ' ' . (count($agrupados) === 1 ? 'clase' : 'clases') . ', ' . count($todos) . ' alumnos) en ' . $school->name,
            $school->id,
            '📥'
        );

        $tempFile = tempnam(sys_get_temp_dir(), 'alumnos_clase_');
        try {
            (new Xlsx($spreadsheet))->save($tempFile);
            $spreadsheet->disconnectWorksheets();
            unset($spreadsheet);

            return response()->download($tempFile, $filename, [
                'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            ])->deleteFileAfterSend(true);
        } catch (\Throwable $e) {
            @unlink($tempFile);
            return back()->with('error', 'No se pudo generar el archivo Excel. Intenta de nuevo.');
        }
    }

    private function clasesDisponibles(School $school)
    {
        $agrupados = [];
        $rows = $school->students()
            ->select('level', 'grade')
            ->selectRaw('COUNT(*) as total')
            ->groupBy('level', 'grade')
            ->get();

        foreach ($rows as $row) {
            $levelVal = trim((string) $row->level);
            $gradeVal = trim((string) $row->grade);
            $key = base64_encode(json_encode([$levelVal, $gradeVal]));

            if (!isset($agrupados[$key])) {
                $levelLabel = $levelVal !== '' ? $levelVal : 'Sin nivel';
                $gradeLabel = $gradeVal !== '' ? $gradeVal : 'Sin grado';
                $agrupados[$key] = [
                    'key'       => $key,
                    'level_val' => $levelVal,
                    'grade_val' => $gradeVal,
                    'level'     => $levelLabel,
                    'grade'     => $gradeLabel,
                    'label'     => $levelLabel . ' · ' . $gradeLabel,
                    'total'     => 0,
                ];
            }
            $agrupados[$key]['total'] += (int) $row->total;
        }

        return collect(array_values($agrupados))
            ->sort(fn ($a, $b) => strnatcasecmp($a['level'], $b['level']) ?: strnatcasecmp($a['grade'], $b['grade']))
            ->values();
    }

    private function writeStudentsSheet($sheet, School $school, array $groupedStudents, string $subtitle, int $paletteOffset = 0): void
    {
        $palette = [
            ['B31810', 'FFF1F2', 'FECDD3'], // Rojo carmesí
            ['1D4ED8', 'EFF6FF', 'BFDBFE'], // Azul cobalto
            ['047857', 'ECFDF5', 'A7F3D0'], // Verde esmeralda
            ['B45309', 'FFFBEB', 'FDE68A'], // Ámbar cálido
            ['6D28D9', 'F5F3FF', 'DDD6FE'], // Violeta
            ['0F766E', 'F0FDFA', '99F6E4'], // Teal
        ];

        $totalAlumnos = array_sum(array_map('count', $groupedStudents));
        $nexusLabel = $school->nexus_id ? "ID Nexus: {$school->nexus_id}" : 'Sin Nexus ID';
        $generado = now()->format('d/m/Y H:i');

        // Color de pestaña acorde a la paleta cuando es una hoja por clase
        if (count($groupedStudents) === 1) {
            [$tabColor] = $palette[$paletteOffset % count($palette)];
            $sheet->getTabColor()->setRGB($tabColor);
        }

        // Fila 1-2: Banner principal con degradado completo y logo blanco transparente
        $sheet->setCellValue('A1', 'LISTADO DE ALUMNOS — ' . strtoupper($school->name));
        $sheet->mergeCells('A1:F1');
        $sheet->getStyle('A1:F1')->applyFromArray([
            'font'      => ['bold' => true, 'size' => 14, 'color' => ['rgb' => 'FFFFFF']],
            'fill'      => [
                'fillType'   => Fill::FILL_GRADIENT_LINEAR,
                'rotation'   => 0,
                'startColor' => ['rgb' => '181311'],
                'endColor'   => ['rgb' => 'E2231A'],
            ],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
        ]);
        $sheet->getRowDimension(1)->setRowHeight(36);

        // Fila 2: Sub-banner con Nexus ID, resumen y fecha
        $sheet->setCellValue('A2', "{$nexusLabel}   |   {$subtitle}   |   Total: {$totalAlumnos} " . ($totalAlumnos === 1 ? 'alumno' : 'alumnos') . "   |   Generado: {$generado}");
        $sheet->mergeCells('A2:F2');
        $sheet->getStyle('A2:F2')->applyFromArray([
            'font'      => ['size' => 10, 'italic' => true, 'color' => ['rgb' => 'F8FAFC']],
            'fill'      => [
                'fillType'   => Fill::FILL_GRADIENT_LINEAR,
                'rotation'   => 0,
                'startColor' => ['rgb' => '2D1B18'],
                'endColor'   => ['rgb' => 'B31810'],
            ],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
            'borders'   => ['bottom' => ['borderStyle' => Border::BORDER_MEDIUM, 'color' => ['rgb' => 'FBBF24']]],
        ]);
        $sheet->getRowDimension(2)->setRowHeight(24);

        $logoPath = public_path('images/logo-si-pdf-white.png');
        if (!is_file($logoPath)) {
            $logoPath = public_path('images/logo-si-pdf.png');
        }
        if (is_file($logoPath)) {
            $logo = new Drawing();
            $logo->setName('Macmillan SI');
            $logo->setDescription('Macmillan SI');
            $logo->setPath($logoPath);
            $logo->setCoordinates('A1');
            $logo->setHeight(44);
            $logo->setOffsetX(12);
            $logo->setOffsetY(6);
            $logo->setWorksheet($sheet);
        }

        // Fila 3: Separador
        $sheet->getRowDimension(3)->setRowHeight(10);

        $headers = ['Nombre', 'Apellidos', 'Nivel', 'Grado', 'Usuario MEE', 'Contraseña MEE'];
        $rowNum = 4;
        $groupIndex = 0;

        foreach ($groupedStudents as $classLabel => $students) {
            [$accentHex, $softHex, $borderHex] = $palette[($paletteOffset + $groupIndex) % count($palette)];
            $count = count($students);

            // Encabezado de clase con degradado de la paleta
            $sheet->setCellValue("A{$rowNum}", "📚  {$classLabel}   —   {$count} " . ($count === 1 ? 'alumno' : 'alumnos'));
            $sheet->mergeCells("A{$rowNum}:F{$rowNum}");
            $sheet->getStyle("A{$rowNum}:F{$rowNum}")->applyFromArray([
                'font'      => ['bold' => true, 'size' => 11, 'color' => ['rgb' => 'FFFFFF']],
                'fill'      => [
                    'fillType'   => Fill::FILL_GRADIENT_LINEAR,
                    'rotation'   => 0,
                    'startColor' => ['rgb' => '181311'],
                    'endColor'   => ['rgb' => $accentHex],
                ],
                'alignment' => ['horizontal' => Alignment::HORIZONTAL_LEFT, 'vertical' => Alignment::VERTICAL_CENTER, 'indent' => 1],
            ]);
            $sheet->getRowDimension($rowNum)->setRowHeight(25);
            $rowNum++;

            // Encabezados de columna con tinte suave coordinado
            foreach ($headers as $ci => $header) {
                $col = Coordinate::stringFromColumnIndex($ci + 1);
                $sheet->setCellValue("{$col}{$rowNum}", $header);
            }
            $sheet->getStyle("A{$rowNum}:F{$rowNum}")->applyFromArray([
                'font'      => ['bold' => true, 'size' => 10, 'color' => ['rgb' => $accentHex]],
                'fill'      => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => $softHex]],
                'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
                'borders'   => [
                    'top'    => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => $borderHex]],
                    'bottom' => ['borderStyle' => Border::BORDER_MEDIUM, 'color' => ['rgb' => $accentHex]],
                ],
            ]);
            $sheet->getRowDimension($rowNum)->setRowHeight(22);
            $rowNum++;

            // Filas de alumnos con zebra striping
            foreach ($students as $idx => $student) {
                $sheet->setCellValueExplicit("A{$rowNum}", trim((string) $student->name), DataType::TYPE_STRING);
                $sheet->setCellValueExplicit("B{$rowNum}", trim((string) $student->last_name), DataType::TYPE_STRING);
                $sheet->setCellValueExplicit("C{$rowNum}", trim((string) $student->level), DataType::TYPE_STRING);
                $sheet->setCellValueExplicit("D{$rowNum}", trim((string) $student->grade), DataType::TYPE_STRING);
                $sheet->setCellValueExplicit("E{$rowNum}", trim((string) $student->mee_username), DataType::TYPE_STRING);
                $sheet->setCellValueExplicit("F{$rowNum}", trim((string) $student->mee_password), DataType::TYPE_STRING);

                $rowBg = $idx % 2 === 1 ? 'F8FAFC' : 'FFFFFF';
                $sheet->getStyle("A{$rowNum}:F{$rowNum}")->applyFromArray([
                    'fill'      => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => $rowBg]],
                    'alignment' => ['vertical' => Alignment::VERTICAL_CENTER],
                    'borders'   => [
                        'allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => 'E4E0D8']],
                    ],
                ]);
                $sheet->getStyle("C{$rowNum}:D{$rowNum}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                $sheet->getRowDimension($rowNum)->setRowHeight(20);
                $rowNum++;
            }

            // Separación notable entre clases
            $sheet->getRowDimension($rowNum)->setRowHeight(14);
            $rowNum++;
            $groupIndex++;
        }

        $widths = ['A' => 26, 'B' => 26, 'C' => 16, 'D' => 16, 'E' => 30, 'F' => 20];
        foreach ($widths as $col => $width) {
            $sheet->getColumnDimension($col)->setWidth($width);
        }

        $sheet->setShowGridlines(false);
        $sheet->freezePane('A4');
        $sheet->getPageSetup()->setOrientation(PageSetup::ORIENTATION_LANDSCAPE)->setFitToWidth(1)->setFitToHeight(0);
        $sheet->getHeaderFooter()->setOddFooter('&LMacmillan Castillo  |  Solución integral&R Página &P de &N');
    }

    private function uniqueSheetTitle(string $rawTitle, array &$usedTitles): string
    {
        $clean = str_replace(['\\', '/', '?', '*', ':', '[', ']'], '-', $rawTitle);
        $clean = trim($clean, " '-");
        if ($clean === '') {
            $clean = 'Clase';
        }

        $base = mb_substr($clean, 0, 31);
        $candidate = $base;
        $i = 2;
        while (isset($usedTitles[mb_strtolower($candidate)])) {
            $suffix = ' (' . $i . ')';
            $candidate = mb_substr($clean, 0, 31 - mb_strlen($suffix)) . $suffix;
            $i++;
        }
        $usedTitles[mb_strtolower($candidate)] = true;

        return $candidate;
    }
}