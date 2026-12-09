<?php

namespace App\Services;

use App\Helpers\Clases;
use App\Helpers\Niveles;
use App\Models\School;
use App\Models\Teacher;
use Illuminate\Support\Facades\DB;
use PhpOffice\PhpSpreadsheet\IOFactory;

/**
 * Lectura de la plantilla de docentes. Un docente puede ocupar varios renglones
 * (uno por materia): los renglones sin nombre ni correo continúan al de arriba, y
 * los que repiten correo (o nombre) se juntan. También lee la plantilla anterior.
 */
class ImportacionDocentes
{
    private const ENCABEZADOS = [
        'name'      => ['nombre', 'nombres'],
        'last_name' => ['apellidos', 'apellido'],
        'email'     => ['correo', 'email', 'correoelectronico', 'mail'],
        'password'  => ['contrasena', 'contrasenamee', 'password', 'clave'],
        'username'  => ['usuario', 'usuariomee', 'username', 'usuariosiesdistintoalcorreo'],
        'level'     => ['nivel'],
        'subject'   => ['materia', 'materias', 'asignatura'],
        'classes'   => ['gradosygrupos', 'gradoygrupo', 'gradosgrupos', 'clases'],
        'grade'     => ['grado', 'grados'],
        'group'     => ['grupo', 'grupos'],
        'area'      => ['area', 'areaecaelt'],
        'roles'     => ['rol', 'roles', 'puesto', 'rolpuesto', 'tipodeusuario'],
    ];

    /** Orden de columnas de la plantilla anterior, para archivos sin encabezados reconocibles. */
    private const POSICIONES_ANTERIORES = [
        'name' => 0, 'last_name' => 1, 'email' => 2, 'grade' => 3, 'roles' => 4, 'subject' => 5, 'password' => 6,
    ];

    /**
     * @return array{docentes: array, errores: array<int,string>}
     */
    public function leer(string $ruta): array
    {
        $libro = IOFactory::load($ruta);
        $hoja = $libro->getSheetByName('Docentes') ?? $libro->getSheet(0);
        $filas = $hoja->toArray(null, true, true, false);

        $columnas = [];
        foreach ($filas[0] ?? [] as $i => $celda) {
            $h = Niveles::normalizar((string) $celda);
            foreach (self::ENCABEZADOS as $campo => $alias) {
                if (!isset($columnas[$campo]) && in_array($h, $alias, true)) {
                    $columnas[$campo] = $i;
                }
            }
        }
        if (!isset($columnas['name'])) {
            $columnas = self::POSICIONES_ANTERIORES;
        }
        array_shift($filas);

        // En la plantilla actual, arriba de la franja están las instrucciones y los ejemplos
        $inicio = 0;
        foreach ($filas as $i => $fila) {
            if (str_contains(Niveles::normalizar((string) ($fila[0] ?? '')), 'escribetupersonalaqui')) {
                $inicio = $i + 1;
                break;
            }
        }

        $docentes = [];
        $errores = [];
        $porCorreo = [];
        $porNombre = [];
        $anterior = null;

        foreach ($filas as $i => $fila) {
            $numero = $i + 2;
            $v = [];
            foreach (array_keys(self::ENCABEZADOS) as $campo) {
                $v[$campo] = isset($columnas[$campo]) ? trim((string) ($fila[$columnas[$campo]] ?? '')) : '';
            }

            if ($i < $inicio || implode('', $v) === '') {
                continue;
            }
            // Notas al pie que traía la plantilla anterior
            if (preg_match('/^(roles|materias) disponibles/iu', $v['name'])) {
                continue;
            }

            $correo = mb_strtolower($v['email']);
            $claveNombre = Niveles::normalizar($v['name'] . $v['last_name']);

            if ($v['name'] === '' && $v['last_name'] === '' && $v['email'] === '') {
                if ($anterior === null) {
                    $errores[] = "Fila {$numero}: no tiene nombre ni correo y no hay un docente arriba al cual agregarla.";
                    continue;
                }
                $indice = $anterior;
            } else {
                $indice = null;
                if ($correo !== '' && isset($porCorreo[$correo])) {
                    $indice = $porCorreo[$correo];
                } elseif ($claveNombre !== '' && isset($porNombre[$claveNombre])) {
                    $candidato = $porNombre[$claveNombre];
                    $otro = mb_strtolower($docentes[$candidato]['email']);
                    // Mismo nombre con correo distinto = personas distintas
                    if ($correo === '' || $otro === '' || $correo === $otro) {
                        $indice = $candidato;
                    }
                }

                if ($indice === null) {
                    if ($v['name'] === '') {
                        $errores[] = "Fila {$numero}: falta el nombre.";
                        $anterior = null;
                        continue;
                    }
                    $indice = count($docentes);
                    $docentes[] = [
                        'fila' => $numero, 'name' => $v['name'], 'last_name' => $v['last_name'],
                        'email' => '', 'username' => '', 'password' => '', 'area' => '',
                        'roles' => [], 'niveles_rol' => [], 'clases' => [], 'avisos' => [], 'nivel_actual' => '',
                    ];
                }
            }

            $d = &$docentes[$indice];
            foreach (['email', 'username', 'password', 'last_name'] as $campo) {
                if ($d[$campo] === '' && $v[$campo] !== '') {
                    $d[$campo] = $v[$campo];
                }
            }
            if ($d['email'] !== '') {
                $porCorreo[mb_strtolower($d['email'])] = $indice;
            }
            $porNombre[Niveles::normalizar($d['name'] . $d['last_name'])] = $indice;

            $puestosFila = [];
            if ($v['roles'] !== '') {
                [$roles, $desconocidos] = $this->roles($v['roles']);
                $puestosFila = array_values(array_diff($roles, ['docente']));
                $d['roles'] = array_values(array_unique(array_merge($d['roles'], $roles)));
                foreach ($desconocidos as $rol) {
                    $d['avisos'][] = "Fila {$numero}: no reconocí el rol «{$rol}».";
                }
            }

            // La columna "Materia" de la plantilla anterior traía el área (ECA/ELT)
            $materias = [];
            foreach (preg_split('/[,;\/|]+/u', $v['subject'], -1, PREG_SPLIT_NO_EMPTY) ?: [] as $materia) {
                $materia = trim($materia);
                $area = $this->area($materia);
                if ($area !== null) {
                    $d['area'] = $area;
                } elseif ($materia !== '') {
                    $materias[] = $materia;
                }
            }
            if ($v['area'] !== '') {
                $area = $this->area($v['area']);
                if ($area !== null) {
                    $d['area'] = $area;
                } else {
                    $d['avisos'][] = "Fila {$numero}: área «{$v['area']}» no reconocida (usa ECA, ELT o ambos).";
                }
            }

            $textoClases = $v['classes'];
            if ($v['grade'] !== '' || $v['group'] !== '') {
                $grados = $v['grade'];
                if ($v['group'] !== '') {
                    $grados = trim($grados . ' ' . $v['group']);
                }
                $textoClases = trim($textoClases . ', ' . $grados, ', ');
            }
            // Dirección y coordinación: la columna Nivel dice de qué nivel(es) son, sin grupos
            $sinCaptura = $textoClases === '' && $materias === [];
            $nivelesFila = $this->niveles($v['level']);
            // Un renglón solo con otro nivel le suma ese nivel al puesto de arriba
            if ($sinCaptura && $v['roles'] === '' && $d['clases'] === [] && $nivelesFila !== []) {
                $puestosFila = array_values(array_diff($d['roles'], ['docente']));
            }
            foreach ($puestosFila as $rol) {
                $d['niveles_rol'][$rol] = array_values(array_unique(array_merge($d['niveles_rol'][$rol] ?? [], $nivelesFila)));
            }
            if ($sinCaptura && $puestosFila !== []) {
                if (count($nivelesFila) === 1) {
                    $d['nivel_actual'] = $nivelesFila[0];
                }
                unset($d);
                $anterior = $indice;
                continue;
            }

            $leido = Clases::parsear($textoClases);
            foreach ($leido['avisos'] as $aviso) {
                $d['avisos'][] = "Fila {$numero}: {$aviso}";
            }

            $nivel = $v['level'] !== '' ? Clases::nivel($v['level']) : ($leido['nivel'] ?? '');
            if ($nivel === '') {
                $nivel = $d['nivel_actual'];
            } elseif (Niveles::canonico($nivel) === null) {
                $d['avisos'][] = "Fila {$numero}: el nivel «{$nivel}» no está en el catálogo.";
            }
            $d['nivel_actual'] = $nivel;

            $grupos = $leido['clases'];
            if ($grupos === [] && ($materias !== [] || $v['level'] !== '' || $leido['nivel'] !== null)) {
                $grupos = [['grade' => '', 'group' => '']];
            }
            if ($grupos !== [] && $nivel === '') {
                $d['avisos'][] = "Fila {$numero}: falta el nivel.";
            }
            if ($grupos !== [] && Clases::esNivelBasico($nivel)) {
                $materias = $this->materiasBasicas($nivel, $materias, $d, $numero);
            }
            foreach ($grupos as $g) {
                foreach ($materias ?: [''] as $materia) {
                    $d['clases'][] = ['level' => $nivel, 'grade' => $g['grade'], 'group' => $g['group'], 'subject' => $materia];
                }
            }

            unset($d);
            $anterior = $indice;
        }

        foreach ($docentes as &$d) {
            $d['clases'] = Clases::unicas($d['clases']);
            foreach ($d['roles'] as $rol) {
                if (isset(Teacher::NIVEL_FIJO[$rol])) {
                    $d['niveles_rol'][$rol] = [Teacher::NIVEL_FIJO[$rol]];
                } elseif (in_array($rol, Teacher::ROLES_CON_NIVEL, true) && empty($d['niveles_rol'][$rol])) {
                    $d['avisos'][] = 'Falta el nivel para «' . Teacher::ROLES[$rol] . '»: escríbelo en la columna Nivel.';
                }
            }
            if ($d['email'] !== '' && !filter_var($d['email'], FILTER_VALIDATE_EMAIL)) {
                $d['avisos'][] = "El correo «{$d['email']}» no parece válido.";
            }
            if ($d['email'] === '' && $d['username'] === '') {
                $d['avisos'][] = 'Sin correo ni usuario: no tendrá con qué ingresar.';
            }
            unset($d['nivel_actual']);
        }
        unset($d);

        return ['docentes' => $docentes, 'errores' => $errores];
    }

    /** Marca cuáles ya existen en el colegio (por correo, usuario o nombre completo). */
    public function clasificar(School $school, array $docentes): array
    {
        $existentes = $school->teachers()->with(['assignments', 'roles'])->get();

        foreach ($docentes as &$d) {
            $d['existente'] = $this->buscarExistente($existentes, $d);
        }
        unset($d);

        return $docentes;
    }

    /**
     * Revisa niveles no asignados al colegio, materias fuera del catálogo habitual
     * y grados inusuales para su nivel. Agrega avisos por docente y devuelve el
     * resumen global para pedir confirmación en la vista previa (sin bloquear).
     *
     * @return array<int, string>
     */
    public function avisosContraColegio(School $school, array &$docentes): array
    {
        $nivelesColegio = $school->schoolLevels()->with('level')->get()
            ->pluck('level.name')
            ->filter()
            ->map(fn ($n) => Clases::nivel((string) $n))
            ->filter()
            ->unique()
            ->sortBy(fn ($n) => Clases::ordenNivel($n))
            ->values()
            ->all();

        $materiasCatalogo = array_flip(array_map(
            fn ($m) => Niveles::normalizar($m),
            array_merge(Clases::materiasSugeridas(), Clases::MATERIAS_BASICAS)
        ));

        $maxGrado = [
            'Maternal'     => 3,
            'Preescolar'   => 3,
            'Primaria'     => 6,
            'Secundaria'   => 3,
            'Bachillerato' => 6,
            'Universidad'  => 12,
        ];

        $nivelesNoAsignados   = [];
        $nivelesDesconocidos  = [];
        $materiasInusuales    = [];
        $gradosInusuales      = [];

        foreach ($docentes as &$d) {
            $nivelesDocente = [];
            foreach ($d['clases'] as $c) {
                $nv = trim((string) ($c['level'] ?? ''));
                if ($nv !== '') {
                    $nivelesDocente[$nv] = true;
                }

                $mat = trim((string) ($c['subject'] ?? ''));
                if ($mat !== '' && !Clases::esNivelBasico($nv)) {
                    if (!isset($materiasCatalogo[Niveles::normalizar($mat)])) {
                        $d['avisos'][] = "La materia «{$mat}» no está en el catálogo habitual.";
                        $materiasInusuales[$mat] = true;
                    }
                }

                $grd = trim((string) ($c['grade'] ?? ''));
                if ($grd !== '' && ctype_digit($grd) && isset($maxGrado[$nv])) {
                    $num = (int) $grd;
                    if ($num < 1 || $num > $maxGrado[$nv]) {
                        $d['avisos'][] = "El grado «{$grd}°» está fuera del rango habitual para {$nv}.";
                        $gradosInusuales["{$nv} {$grd}°"] = true;
                    }
                }
            }

            foreach ($d['niveles_rol'] ?? [] as $listaNv) {
                foreach ((array) $listaNv as $nv) {
                    $nv = trim((string) $nv);
                    if ($nv !== '') {
                        $nivelesDocente[$nv] = true;
                    }
                }
            }

            foreach (array_keys($nivelesDocente) as $nv) {
                if (Niveles::canonico($nv) === null) {
                    $nivelesDesconocidos[$nv] = true;
                } elseif ($nivelesColegio !== [] && !in_array($nv, $nivelesColegio, true)) {
                    $d['avisos'][] = "El nivel «{$nv}» no está asignado a este colegio.";
                    $nivelesNoAsignados[$nv] = true;
                }
            }
        }
        unset($d);

        $globales = [];
        if ($nivelesNoAsignados !== []) {
            $globales[] = 'El archivo incluye niveles que este colegio no tiene asignados: '
                . implode(', ', array_keys($nivelesNoAsignados))
                . ' (niveles del colegio: ' . implode(', ', $nivelesColegio) . ').';
        }
        if ($nivelesDesconocidos !== []) {
            $globales[] = 'Hay niveles fuera del catálogo estándar: ' . implode(', ', array_keys($nivelesDesconocidos)) . '.';
        }
        if ($materiasInusuales !== []) {
            $globales[] = 'Se detectaron materias fuera del catálogo habitual: ' . implode(', ', array_keys($materiasInusuales)) . '.';
        }
        if ($gradosInusuales !== []) {
            $globales[] = 'Hay grados fuera del rango habitual para su nivel: ' . implode(', ', array_keys($gradosInusuales)) . '.';
        }

        return $globales;
    }

    private function buscarExistente($existentes, array $d): ?Teacher
    {
        $llaves = array_filter([mb_strtolower($d['email']), mb_strtolower($d['username'])]);
        if ($llaves) {
            $hallado = $existentes->first(fn ($t) => array_intersect(
                $llaves,
                array_filter([mb_strtolower((string) $t->email), mb_strtolower((string) $t->mee_username)])
            ) !== []);
            if ($hallado) {
                return $hallado;
            }
        }

        $nombre = Niveles::normalizar($d['name'] . $d['last_name']);

        return $existentes->first(function ($t) use ($nombre, $d) {
            if (Niveles::normalizar($t->name . $t->last_name) !== $nombre) {
                return false;
            }

            return $d['email'] === '' || (string) $t->email === '';
        });
    }

    /**
     * @param string $modo solo_nuevos | agregar | reemplazar
     * @return array{nuevos:int, actualizados:int, omitidos:int}
     */
    public function aplicar(School $school, array $docentes, string $modo): array
    {
        $conteo = ['nuevos' => 0, 'actualizados' => 0, 'omitidos' => 0];

        DB::transaction(function () use ($school, $docentes, $modo, &$conteo) {
            foreach ($this->clasificar($school, $docentes) as $d) {
                $materias = array_column($d['clases'], 'subject');
                $teacher = $d['existente'];

                if ($teacher === null) {
                    $teacher = $school->teachers()->create([
                        'name'         => $d['name'],
                        'last_name'    => $d['last_name'],
                        'email'        => $d['email'] ?: null,
                        'subject'      => $d['area'] ?: Teacher::areaDesdeMaterias($materias),
                        'mee_username' => ($d['username'] ?: $d['email']) ?: null,
                        'mee_password' => $d['password'] ?: null,
                    ]);
                    foreach ($d['roles'] ?: ['docente'] as $rol) {
                        $teacher->agregarRol($rol, $d['niveles_rol'][$rol] ?? []);
                    }
                    $teacher->guardarClases($d['clases']);
                    $conteo['nuevos']++;
                    continue;
                }

                if ($modo === 'solo_nuevos') {
                    $conteo['omitidos']++;
                    continue;
                }

                $clases = $d['clases'];
                if ($modo === 'agregar') {
                    $clases = array_merge($teacher->clases(), $clases);
                } elseif ($clases === []) {
                    $clases = $teacher->clases();
                }

                $cambios = array_filter([
                    'email'        => $d['email'],
                    'mee_username' => $d['username'] ?: ($teacher->mee_username ? '' : $d['email']),
                    'mee_password' => $d['password'],
                    'subject'      => $d['area'],
                ], fn ($valor) => $valor !== '');

                if (!isset($cambios['subject'])) {
                    $area = Teacher::areaDesdeMaterias(array_column($clases, 'subject'));
                    if ($area !== 'ninguno') {
                        $previa = (string) $teacher->subject;
                        $cambios['subject'] = $modo === 'agregar' && in_array($previa, ['ECA', 'ELT', 'ambos'], true) && $previa !== $area
                            ? 'ambos'
                            : $area;
                    }
                }
                $teacher->update($cambios);

                if ($d['roles']) {
                    if ($modo === 'reemplazar') {
                        $teacher->roles()->delete();
                    }
                    foreach ($d['roles'] as $rol) {
                        $teacher->agregarRol($rol, $d['niveles_rol'][$rol] ?? []);
                    }
                }
                $teacher->guardarClases($clases);
                $conteo['actualizados']++;
            }
        });

        return $conteo;
    }

    /** Hasta primaria solo hay Curricular o Inglés; avisa cuando cambia lo escrito. */
    private function materiasBasicas(string $nivel, array $materias, array &$d, int $numero): array
    {
        if ($materias === []) {
            return match ($d['area']) {
                'ELT'   => ['Inglés'],
                'ambos' => ['Curricular', 'Inglés'],
                default => ['Curricular'],
            };
        }

        return array_values(array_unique(array_map(function ($materia) use ($nivel, &$d, $numero) {
            $final = Clases::materiaPara($nivel, $materia);
            if (Niveles::normalizar($final) !== Niveles::normalizar($materia)) {
                $d['avisos'][] = "Fila {$numero}: en {$nivel} «{$materia}» se registra como {$final}.";
            }

            return $final;
        }, $materias)));
    }

    /** "Primaria, Secundaria" o "Primaria y Secundaria" → niveles del catálogo (u otro, tal cual). */
    private function niveles(string $texto): array
    {
        $partes = preg_split('/[,;\/|+&]+|\s+y\s+/iu', $texto, -1, PREG_SPLIT_NO_EMPTY) ?: [];

        return array_values(array_unique(array_filter(array_map(fn ($p) => Clases::nivel($p), $partes))));
    }

    private function area(string $texto): ?string
    {
        return ['eca' => 'ECA', 'elt' => 'ELT', 'ambos' => 'ambos', 'both' => 'ambos', 'ninguno' => 'ninguno']
            [Niveles::normalizar($texto)] ?? null;
    }

    /** @return array{0: array<int,string>, 1: array<int,string>} roles reconocidos y no reconocidos */
    private function roles(string $texto): array
    {
        $alias = [];
        // Se ignoran "de", "del" y el femenino: "Directora de nivel" = "Director de Nivel"
        $simple = function (string $texto): string {
            $texto = preg_replace('/(?<!\p{L})(?:de|del|la|el)(?!\p{L})/iu', ' ', $texto);
            $texto = preg_replace('/(?<!\p{L})coord\.?(?!\p{L})/iu', 'coordinador', $texto);
            $texto = preg_replace('/(coordinador|director|subdirector|administrador|profesor)a(?!\p{L})/iu', '$1', $texto);

            return Niveles::normalizar($texto);
        };
        foreach (Teacher::ROLES as $clave => $etiqueta) {
            $alias[Niveles::normalizar($clave)] = $clave;
            $alias[$simple($etiqueta)] = $clave;
        }
        $alias['directornivel'] = 'director_nivel';
        $alias['adminmee'] = 'admin_mee';
        $alias['maestro'] = $alias['maestra'] = $alias['profesor'] = 'docente';
        $alias['duena'] = 'dueno';

        $roles = $desconocidos = [];
        foreach (preg_split('/[,;\/|+]+|\s+y\s+/iu', $texto, -1, PREG_SPLIT_NO_EMPTY) ?: [] as $parte) {
            $clave = $simple($parte);
            if (isset($alias[$clave])) {
                $roles[] = $alias[$clave];
            } elseif ($clave !== '') {
                $desconocidos[] = trim($parte);
            }
        }

        return [$roles, $desconocidos];
    }
}
