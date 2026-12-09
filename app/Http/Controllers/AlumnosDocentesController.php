<?php

namespace App\Http\Controllers;

use App\Helpers\Clases;
use App\Helpers\Niveles;
use App\Models\School;
use App\Models\Student;
use App\Models\Teacher;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class AlumnosDocentesController extends Controller
{
    private const LIMITE_BUSQUEDA = 20;
    private const LIMITE_MAXIMO = 200;
    private const LIMITE_SUGERENCIAS = 8;
    private const COLUMNAS_ALUMNO = ['name', 'last_name', 'mee_username'];
    private const COLUMNAS_DOCENTE = ['name', 'last_name', 'mee_username', 'email'];

    // Catálogo centralizado en App\Helpers\Niveles (incluye "Bachillerato"/
    // "Universidad" como alias de las cargas masivas, para no caer en "Otros")
    private static function niveles(): array
    {
        return Niveles::nombres();
    }

    public function index()
    {
        return view('alumnos-docentes.index', [
            'filas'   => $this->construirFilas(),
            'niveles' => self::niveles(),
        ]);
    }

    /** Clases formadas de un colegio (se carga al abrir su tarjeta). */
    public function colegio(School $colegio)
    {
        return view('alumnos-docentes.clases-colegio', [
            'school' => $colegio,
            'clases' => $this->clasesFormadas(collect([$colegio->id]))[$colegio->id] ?? [],
        ]);
    }

    public function exportar()
    {
        $filas = $this->construirFilas();

        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Alumnos por nivel');

        $headers = array_merge(['Colegio'], self::niveles(), ['Otros', 'Total', 'Docentes']);
        foreach ($headers as $ci => $header) {
            $sheet->setCellValue($this->col($ci) . '1', $header);
        }
        $ultimaCol = $this->col(count($headers) - 1);
        $this->estiloEncabezado($sheet, "A1:{$ultimaCol}1");

        $row = 2;
        foreach ($filas as $fila) {
            $valores = array_merge(
                [$fila['school']->name],
                array_values($fila['niveles']),
                [$fila['otros'], $fila['total'], $fila['docentes']]
            );
            foreach ($valores as $ci => $val) {
                $sheet->setCellValue($this->col($ci) . $row, $val);
            }
            $row++;
        }

        // Fila de totales generales
        $totales = ['Total general'];
        foreach (self::niveles() as $nivel) {
            $totales[] = $filas->sum(fn($f) => $f['niveles'][$nivel]);
        }
        array_push($totales, $filas->sum('otros'), $filas->sum('total'), $filas->sum('docentes'));
        foreach ($totales as $ci => $val) {
            $sheet->setCellValue($this->col($ci) . $row, $val);
        }
        $sheet->getStyle("A{$row}:{$ultimaCol}{$row}")->applyFromArray([
            'font' => ['bold' => true],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'F1F5F9']],
        ]);

        $sheet->getColumnDimension('A')->setWidth(38);
        foreach (range(1, count($headers) - 1) as $ci) {
            $sheet->getColumnDimension($this->col($ci))->setWidth(14);
        }

        $this->hojaClases($spreadsheet, $filas);
        $spreadsheet->setActiveSheetIndex(0);

        $tempFile = tempnam(sys_get_temp_dir(), 'alumnos_docentes_');
        try {
            (new Xlsx($spreadsheet))->save($tempFile);
            return response()->download($tempFile, 'alumnos-por-nivel.xlsx', [
                'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            ])->deleteFileAfterSend(true);
        } catch (\Exception $e) {
            @unlink($tempFile);
            return back()->with('error', 'No se pudo generar el Excel. Intenta de nuevo.');
        }
    }

    private function hojaClases(Spreadsheet $spreadsheet, $filas): void
    {
        $sheet = $spreadsheet->createSheet();
        $sheet->setTitle('Clases formadas');
        $sheet->fromArray(['Colegio', 'Nivel', 'Clase', 'Alumnos', 'Docentes y materias'], null, 'A1', true);
        $this->estiloEncabezado($sheet, 'A1:E1');

        $clases = $this->clasesFormadas($filas->map(fn ($f) => $f['school']->id));
        $row = 2;
        foreach ($filas as $fila) {
            foreach ($clases[$fila['school']->id] ?? [] as $clase) {
                $docentes = implode('; ', array_map(
                    fn ($d) => $d['nombre'] . ($d['materias'] ? ' (' . implode(', ', array_unique($d['materias'])) . ')' : ''),
                    $clase['docentes']
                ));
                $sheet->fromArray([$fila['school']->name, $clase['nivel'], $clase['etiqueta'], $clase['alumnos'], $docentes], null, "A{$row}", true);
                $row++;
            }
        }

        foreach (['A' => 38, 'B' => 16, 'C' => 16, 'D' => 11, 'E' => 90] as $col => $ancho) {
            $sheet->getColumnDimension($col)->setWidth($ancho);
        }
        $sheet->freezePane('A2');
        $sheet->setAutoFilter('A1:E' . max(1, $row - 1));
    }

    private function estiloEncabezado($sheet, string $rango): void
    {
        $sheet->getStyle($rango)->applyFromArray([
            'font'      => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
            'fill'      => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'C0392B']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
        ]);
    }

    private function construirFilas()
    {
        $schools = School::noInactivos()->withCount(['students', 'teachers'])->orderBy('name')->get();
        $ids = $schools->pluck('id');

        // Conteo agrupado en la BD (antes se cargaban todos los alumnos uno por uno)
        $porColegio = Student::toBase()
            ->whereIn('school_id', $ids)
            ->select('school_id', 'level', DB::raw('COUNT(*) as total'))
            ->groupBy('school_id', 'level')
            ->get()
            ->groupBy('school_id');
        $clases = $this->clasesFormadas($ids);

        return $schools->map(function ($school) use ($porColegio, $clases) {
            $conteos = array_fill_keys(self::niveles(), 0);
            $otros   = 0;

            foreach ($porColegio->get($school->id, collect()) as $grupo) {
                $canonico = Niveles::canonico($grupo->level);
                if ($canonico !== null) {
                    $conteos[$canonico] += (int) $grupo->total;
                } else {
                    $otros += (int) $grupo->total;
                }
            }

            return [
                'school'   => $school,
                'niveles'  => $conteos,
                'otros'    => $otros,
                'total'    => $school->students_count,
                'docentes' => $school->teachers_count,
                'clases'   => count($clases[$school->id] ?? []),
            ];
        });
    }

    /**
     * Clases formadas por colegio: las que salen de los alumnos más las que tienen
     * docente aunque todavía no tengan alumnos cargados.
     *
     * @return array<int, array<int, array{nivel:string, etiqueta:string, grado:string, grupo:string, alumnos:int, docentes:array}>>
     */
    private function clasesFormadas($schoolIds): array
    {
        $alumnos = Student::whereIn('school_id', $schoolIds)
            ->selectRaw('school_id, level, grade, COUNT(*) as total')
            ->groupBy('school_id', 'level', 'grade')
            ->get()->groupBy('school_id');

        $docentes = Teacher::whereIn('school_id', $schoolIds)->with('assignments')
            ->orderBy('name')->get()->groupBy('school_id');

        $resultado = [];
        foreach ($schoolIds as $id) {
            $suyos = $docentes->get($id, collect());
            $indice = Clases::docentesPorClase($suyos);
            $clases = [];
            $gradosConAlumnos = [];

            foreach ($alumnos->get($id, collect()) as $fila) {
                [$grado, $grupo] = Clases::gradoYGrupo($fila->grade);
                if ($grado === '' && $grupo === '') {
                    continue;
                }
                $nivel = Clases::nivel($fila->level);
                $clave = Clases::clave($nivel, $grado, $grupo);
                $clases[$clave] ??= [
                    'nivel'    => $nivel !== '' ? $nivel : Clases::SIN_NIVEL,
                    'etiqueta' => Clases::etiqueta($grado, $grupo),
                    'grado'    => $grado,
                    'grupo'    => $grupo,
                    'alumnos'  => 0,
                    'docentes' => Clases::docentesDeAlumno($indice, $nivel, $fila->grade),
                ];
                $clases[$clave]['alumnos'] += (int) $fila->total;
                $gradosConAlumnos[Clases::clave('', $grado, $grupo)] = true;
            }

            foreach ($suyos as $docente) {
                foreach ($docente->clases() as $c) {
                    if ($c['grade'] === '' && $c['group'] === '') {
                        continue;
                    }
                    $clave = Clases::clave($c['level'], $c['grade'], $c['group']);
                    if (isset($clases[$clave]) || ($c['level'] === '' && isset($gradosConAlumnos[$clave]))) {
                        continue;
                    }
                    $clases[$clave] = [
                        'nivel'    => $c['level'] !== '' ? Clases::nivel($c['level']) : Clases::SIN_NIVEL,
                        'etiqueta' => Clases::etiqueta($c['grade'], $c['group']),
                        'grado'    => $c['grade'],
                        'grupo'    => $c['group'],
                        'alumnos'  => 0,
                        'docentes' => $indice[$clave] ?? [],
                    ];
                }
            }

            $clases = array_values($clases);
            usort($clases, fn ($a, $b) => Clases::ordenNivel($a['nivel']) <=> Clases::ordenNivel($b['nivel'])
                ?: strnatcasecmp($a['nivel'], $b['nivel'])
                ?: strnatcasecmp($a['grado'], $b['grado'])
                ?: strnatcasecmp($a['grupo'], $b['grupo']));

            $resultado[$id] = $clases;
        }

        return $resultado;
    }

    /**
     * Convierte un índice 0-based de columna a letra de Excel (0 -> A, 1 -> B, ...).
     */
    private function col(int $index): string
    {
        return \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($index + 1);
    }

    /**
     * Busca alumnos y docentes de todos los colegios por nombre, apellido, usuario,
     * correo o nombre del colegio. Con "sugerir" devuelve la lista corta del
     * autocompletado (sin contraseñas) y con "persona" solo a la elegida.
     */
    public function buscar(Request $request)
    {
        $q = trim((string) $request->query('usuario'));
        $tipo = (string) $request->query('tipo');

        if (preg_match('/^(alumno|docente)-(\d+)$/', (string) $request->query('persona'), $m)) {
            $uno = ($m[1] === 'docente' ? Teacher::with(['school', 'roles', 'assignments']) : Student::with('school'))
                ->whereKey((int) $m[2])->get();

            return response()->json($m[1] === 'docente'
                ? $this->resultados($uno, collect())
                : $this->resultados(collect(), $uno));
        }

        if ($q === '') {
            return response()->json([]);
        }
        $terminos = array_slice(preg_split('/\s+/u', $q, -1, PREG_SPLIT_NO_EMPTY), 0, 6);

        if ($request->boolean('sugerir')) {
            return response()->json(mb_strlen($q) < 2 ? [] : $this->sugerencias($terminos, $tipo));
        }

        $limite = min(self::LIMITE_MAXIMO, max(self::LIMITE_BUSQUEDA, (int) $request->query('limite')));
        $total = 0;
        $tomar = function ($consulta) use ($limite, $terminos, &$total) {
            $total += (clone $consulta)->count();

            return $this->porRelevancia($consulta, $terminos[0])->limit($limite)->get();
        };

        $alumnos = $tipo === 'docentes' ? collect()
            : $tomar($this->coincidencias(Student::with('school'), $terminos, self::COLUMNAS_ALUMNO));
        $docentes = $tipo === 'alumnos' ? collect()
            : $tomar($this->coincidencias(Teacher::with(['school', 'roles', 'assignments']), $terminos, self::COLUMNAS_DOCENTE));

        return response()->json($this->resultados($docentes, $alumnos))->header('X-Total', $total);
    }

    /** Cada palabra debe aparecer en alguna columna o en el nombre del colegio. */
    private function coincidencias($consulta, array $terminos, array $columnas)
    {
        foreach ($terminos as $termino) {
            $like = '%' . addcslashes($termino, '\\%_') . '%';
            // Dos letras no bastan para buscar por colegio: traerían a medio mundo
            $colegios = mb_strlen($termino) >= 3
                ? School::whereRaw('name LIKE ? ESCAPE ?', [$like, '\\'])->pluck('id')
                : collect();
            $consulta->where(function ($sub) use ($columnas, $like, $colegios) {
                foreach ($columnas as $columna) {
                    $sub->orWhereRaw("{$columna} LIKE ? ESCAPE ?", [$like, '\\']);
                }
                if ($colegios->isNotEmpty()) {
                    $sub->orWhereIn('school_id', $colegios);
                }
            });
        }

        return $consulta;
    }

    /** Primero quienes empiezan con lo escrito. */
    private function porRelevancia($consulta, string $termino)
    {
        $inicio = addcslashes($termino, '\\%_') . '%';

        return $consulta->orderByRaw(
            'CASE WHEN name LIKE ? ESCAPE ? THEN 0 WHEN last_name LIKE ? ESCAPE ? OR mee_username LIKE ? ESCAPE ? THEN 1 ELSE 2 END',
            [$inicio, '\\', $inicio, '\\', $inicio, '\\']
        )->orderBy('name')->orderBy('last_name');
    }

    private function sugerencias(array $terminos, string $tipo): array
    {
        $listas = [];
        if ($tipo !== 'alumnos') {
            $consulta = Teacher::select('id', 'school_id', 'name', 'last_name', 'email', 'mee_username')
                ->with(['school:id,name', 'roles']);
            $listas[] = $this->porRelevancia($this->coincidencias($consulta, $terminos, self::COLUMNAS_DOCENTE), $terminos[0])
                ->limit(self::LIMITE_SUGERENCIAS)->get()
                ->map(fn (Teacher $t) => $this->sugerencia('docente', $t, (string) $t->email,
                    $t->roles->map->etiqueta()->implode(', ') ?: 'Docente'));
        }
        if ($tipo !== 'docentes') {
            $consulta = Student::select('id', 'school_id', 'name', 'last_name', 'mee_username', 'level', 'grade')
                ->with('school:id,name');
            $listas[] = $this->porRelevancia($this->coincidencias($consulta, $terminos, self::COLUMNAS_ALUMNO), $terminos[0])
                ->limit(self::LIMITE_SUGERENCIAS)->get()
                ->map(fn (Student $s) => $this->sugerencia('alumno', $s, '',
                    collect([$s->level, $s->grade])->filter()->implode(' · ')));
        }

        // Se intercalan para que ni alumnos ni docentes acaparen la lista
        $mezcla = [];
        for ($i = 0; $i < self::LIMITE_SUGERENCIAS; $i++) {
            foreach ($listas as $lista) {
                if (isset($lista[$i]) && count($mezcla) < self::LIMITE_SUGERENCIAS) {
                    $mezcla[] = $lista[$i];
                }
            }
        }

        return $mezcla;
    }

    private function sugerencia(string $tipo, $persona, string $correo, string $detalle): array
    {
        return [
            'clave'   => "{$tipo}-{$persona->id}",
            'tipo'    => ucfirst($tipo),
            'nombre'  => trim($persona->name . ' ' . $persona->last_name),
            'usuario' => (string) $persona->mee_username,
            'correo'  => $correo,
            'colegio' => $persona->school?->name ?? '—',
            'detalle' => $detalle,
        ];
    }

    /** Tarjetas completas (con acceso y clases) de los docentes y alumnos dados. */
    private function resultados($docentes, $alumnos)
    {
        // Docentes de los colegios de los alumnos encontrados, para decir quién les da clase
        $indices = Teacher::whereIn('school_id', $alumnos->pluck('school_id')->unique())
            ->with('assignments')->get()->groupBy('school_id')
            ->map(fn ($lista) => Clases::docentesPorClase($lista));

        $resultados = $docentes->map(function (Teacher $t) {
            $cred = $t->datosCredenciales($t->school?->name ?? '');

            return [
                'tipo'        => 'Docente',
                'nombre'      => $cred['nombre'],
                'usuario'     => $cred['usuario'],
                'contrasena'  => $cred['contrasena'],
                'correo'      => (string) $t->email,
                'area'        => in_array($t->subject, ['ECA', 'ELT'], true) ? $t->subject : ($t->subject === 'ambos' ? 'ECA + ELT' : ''),
                'roles'       => $t->roles->map->etiqueta()->values(),
                'detalle'     => collect([$t->subject, $t->grade])->filter()->implode(' · '),
                'docentes'    => [],
                'school_id'   => $t->school_id,
                'school_name' => $t->school?->name ?? '—',
                'cred'        => $cred,
            ];
        })->concat($alumnos->map(function (Student $s) use ($indices) {
            $cred = Clases::credencialesAlumno($s, $s->school?->name ?? '');

            return [
                'tipo'        => 'Alumno',
                'nombre'      => $cred['nombre'],
                'usuario'     => $cred['usuario'],
                'contrasena'  => $cred['contrasena'],
                'correo'      => '',
                'area'        => '',
                'roles'       => [],
                'detalle'     => collect([$s->level, $s->grade])->filter()->implode(' · '),
                'nivel'       => (string) $s->level,
                'grado'       => (string) $s->grade,
                'docentes'    => Clases::docentesDeAlumno($indices->get($s->school_id, []), $s->level, $s->grade),
                'school_id'   => $s->school_id,
                'school_name' => $s->school?->name ?? '—',
                'cred'        => $cred,
            ];
        }));

        return $resultados->values();
    }
}
