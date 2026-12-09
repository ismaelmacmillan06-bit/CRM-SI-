<?php

namespace App\Helpers;

/**
 * Todo lo relacionado con "clases" (nivel + grado + grupo + materia):
 * entender lo que se captura a mano ("5°A, 5B, 6 C", "3ABC", "1 y 2"),
 * ponerle una etiqueta uniforme y agruparlo para mostrarlo.
 *
 * Una clase es un arreglo ['level', 'grade', 'group', 'subject'].
 */
class Clases
{
    public const SIN_NIVEL = 'Sin nivel';

    /** Hasta primaria no se capturan materias sueltas: la clase es Curricular o de Inglés. */
    public const NIVELES_BASICOS = ['Maternal', 'Preescolar', 'Primaria'];

    public const MATERIAS_BASICAS = ['Curricular', 'Inglés'];

    public static function esNivelBasico(?string $nivel): bool
    {
        return in_array(static::nivel($nivel), static::NIVELES_BASICOS, true);
    }

    /** Niveles configurados en el colegio (en orden canónico); si no tiene ninguno, devuelve todos. */
    public static function nivelesDeColegio(?\App\Models\School $school): array
    {
        if (!$school) {
            return Niveles::nombres();
        }

        $niveles = $school->schoolLevels()->with('level')->get()
            ->pluck('level.name')
            ->filter()
            ->map(fn ($n) => static::nivel((string) $n))
            ->filter()
            ->unique()
            ->sortBy(fn ($n) => static::ordenNivel($n))
            ->values()
            ->all();

        return $niveles !== [] ? $niveles : Niveles::nombres();
    }

    /** Materia válida para el nivel: en niveles básicos todo lo que no es inglés es Curricular. */
    public static function materiaPara(?string $nivel, ?string $materia): string
    {
        $materia = trim((string) $materia);
        if (!static::esNivelBasico($nivel)) {
            return $materia;
        }
        $m = Niveles::normalizar($materia);

        return str_contains($m, 'ingles') || str_contains($m, 'english') || $m === 'elt' ? 'Inglés' : 'Curricular';
    }

    /** Junta los grados que comparten los mismos grupos: "1°, 2°" · A, B (filas más cortas). */
    private static function juntarGrados(array $grados): array
    {
        $filas = [];
        foreach ($grados as $g) {
            $clave = $g['grado'] === '' ? 'sin-grado' : implode('|', $g['grupos']);
            $filas[$clave] ??= ['grados' => [], 'grupos' => $g['grupos']];
            if ($g['grado'] !== '') {
                $filas[$clave]['grados'][] = $g['grado'];
            }
        }

        return array_values(array_map(
            fn ($f) => ['grado' => implode(', ', $f['grados']), 'grupos' => $f['grupos']],
            $filas
        ));
    }

    /**
     * Interpreta un texto de grados y grupos.
     *
     * @return array{clases: array<int, array{grade:string, group:string}>, nivel: ?string, avisos: array<int,string>}
     */
    public static function parsear(?string $texto): array
    {
        $t = trim((string) $texto);
        $resultado = ['clases' => [], 'nivel' => null, 'avisos' => []];
        if ($t === '' || $t === '—' || $t === '-') {
            return $resultado;
        }

        $t = str_replace(['º', 'ª'], '°', $t);
        // Las clases con nombre propio ("Salón Oruga", "Clase Azul") se apartan y se respetan tal cual
        [$t, $propias, $nivelPropio] = static::apartarNombres($t);
        $resultado['nivel'] = $nivelPropio;
        // "1ro", "2do", "3er", "4to" → "1°" (solo minúsculas: "1O" sería el grupo O)
        $t = preg_replace('/(\d{1,2})\s*(?:ero|er|ro|do|to|mo|vo|no)(?![\p{L}])/u', '$1°', $t);
        $t = preg_replace('/(\d{1,2})o(?![\p{L}])/u', '$1°', $t);
        $t = preg_replace('/(?<![\p{L}])(?:grados?|grupos?|sal[oó]n|secci[oó]n|clase|aula|del|de)(?![\p{L}])/iu', ' ', $t);

        // Rangos de grado: "1-3", "1 al 3", "1° a 3°"
        $expandir = function (array $m): string {
            [$a, $b] = [(int) $m[1], (int) $m[2]];
            if ($a >= $b || $b > 12) {
                return $m[0];
            }
            return ' ' . implode(', ', array_map(fn ($n) => $n . '°', range($a, $b))) . ' ';
        };
        $t = preg_replace_callback('/(\d{1,2})°?\s*(?:-|–|\sal\s)\s*(\d{1,2})(?!\d)°?/u', $expandir, $t);
        $t = preg_replace_callback('/(\d{1,2})°\s+a\s+(\d{1,2})°/u', $expandir, $t);

        // Rangos de grupo: "A-C"
        $t = preg_replace_callback('/(?<![\p{L}])([A-H])\s*[-–]\s*([A-H])(?![\p{L}])/u', function (array $m) {
            return $m[1] < $m[2] ? implode(' ', range($m[1], $m[2])) : $m[1] . ' ' . $m[2];
        }, $t);

        $t = preg_replace('/\s+y\s+/iu', ' ', $t);
        $t = preg_replace('/[,;\/|+&()\[\]:._–-]+/u', ' ', $t);
        $tokens = preg_split('/\s+/u', trim($t), -1, PREG_SPLIT_NO_EMPTY) ?: [];

        $mapa = [];          // grado => [grupo => true]
        $pendientes = [];    // grados que esperan grupo
        $cerrado = false;    // los pendientes ya recibieron grupo

        $agregarGrado = function (string $grado) use (&$mapa, &$pendientes, &$cerrado) {
            if ($cerrado) {
                $pendientes = [];
                $cerrado = false;
            }
            $mapa[$grado] ??= [];
            $pendientes[] = $grado;
        };

        foreach ($tokens as $token) {
            $token = trim($token, '°\'"');
            if ($token === '') {
                continue;
            }

            $nivel = Niveles::canonico($token);
            if ($nivel !== null) {
                $resultado['nivel'] ??= $nivel;
                continue;
            }

            // Preescolar tipo K1, K2, PK
            if (preg_match('/^(PK\d?|K\d)°?(\p{L}?)$/iu', $token, $m)) {
                $grado = mb_strtoupper($m[1]);
                $agregarGrado($grado);
                if ($m[2] !== '') {
                    $mapa[$grado][mb_strtoupper($m[2])] = true;
                    $pendientes = [$grado];
                    $cerrado = true;
                }
                continue;
            }

            if (preg_match('/^(\d+)°?(\p{L}*)$/u', $token, $m)) {
                $numero = (int) $m[1];
                if ($numero < 1 || $numero > 12) {
                    $resultado['avisos'][] = "No reconocí «{$token}» como grado.";
                    continue;
                }
                $grado = (string) $numero;
                $agregarGrado($grado);
                if ($m[2] !== '') {
                    // Grupo pegado al número: solo aplica a ese grado
                    foreach (static::separarGrupos($m[2]) as $grupo) {
                        $mapa[$grado][$grupo] = true;
                    }
                    $pendientes = [$grado];
                    $cerrado = true;
                }
                continue;
            }

            if (preg_match('/^[\p{L}\d]+$/u', $token)) {
                foreach (static::separarGrupos($token) as $grupo) {
                    if ($pendientes === []) {
                        $mapa[''][$grupo] = true;
                        continue;
                    }
                    // Una letra suelta vale para todos los grados anteriores ("1 y 2 A");
                    // un nombre ("Azul") solo para el último
                    foreach (mb_strlen($grupo) === 1 ? $pendientes : [end($pendientes)] as $grado) {
                        $mapa[$grado][$grupo] = true;
                    }
                    $cerrado = true;
                }
                continue;
            }

            $resultado['avisos'][] = "No reconocí «{$token}».";
        }

        foreach ($mapa as $grado => $grupos) {
            if ($grupos === []) {
                $resultado['clases'][] = ['grade' => (string) $grado, 'group' => ''];
                continue;
            }
            foreach (array_keys($grupos) as $grupo) {
                $resultado['clases'][] = ['grade' => (string) $grado, 'group' => (string) $grupo];
            }
        }

        foreach ($propias as $propia) {
            if (!in_array($propia, $resultado['clases'], true)) {
                $resultado['clases'][] = $propia;
            }
        }

        return $resultado;
    }

    /**
     * Separa por comas (o punto y coma, renglón, "|") y aparta lo que no son números
     * ni letras de grupo: eso es el nombre que el colegio le da a su salón.
     *
     * @return array{0: string, 1: array<int, array{grade:string, group:string}>, 2: ?string}
     */
    private static function apartarNombres(string $texto): array
    {
        $normales = $propias = [];
        $nivel = null;

        foreach (preg_split('/[,;|\n\r]+/u', $texto, -1, PREG_SPLIT_NO_EMPTY) ?: [] as $parte) {
            $parte = trim(preg_replace('/\s+/u', ' ', $parte));
            // El nivel escrito dentro del texto no forma parte del nombre
            $palabras = [];
            foreach (preg_split('/ /u', $parte, -1, PREG_SPLIT_NO_EMPTY) as $palabra) {
                $canonico = Niveles::canonico($palabra);
                if ($canonico !== null) {
                    $nivel ??= $canonico;
                    continue;
                }
                $palabras[] = $palabra;
            }
            $parte = implode(' ', $palabras);
            if ($parte === '') {
                continue;
            }
            if (static::esCapturaNormal($parte)) {
                $normales[] = $parte;
                continue;
            }

            $grado = '';
            $nombre = $parte;
            // "1° Azul", "2 Salón Oruga", "K1 Patitos": grado y después el nombre
            if (preg_match('/^((?:PK|K)\d?|\d{1,2})\s*(?:°|(?:ero|er|ro|do|to|mo|vo|no|o)(?!\p{L}))?\s*(?:grado\s+)?(\p{L}.*)$/iu', $parte, $m)) {
                // Varios grados sin comas ("1 Azul 2 Verde") se leen como siempre
                if (preg_match('/(?<!\p{L})\d{1,2}°?\s+\p{L}{2}/u', $m[2])) {
                    $normales[] = $parte;
                    continue;
                }
                $grado = mb_strtoupper($m[1]);
                $nombre = trim($m[2]);
            }
            // Con expresión regular: trim() cortaría bytes de letras acentuadas
            $nombre = preg_replace('/^[\s\'"“”«»\-–.]+|[\s\'"“”«»\-–.]+$/u', '', $nombre);
            if (preg_match('/^grupo\s+(\S+)$/iu', $nombre, $m)) {
                $nombre = $m[1];
            }
            if ($nombre === '') {
                continue;
            }
            $nombre = mb_substr(mb_strtoupper(mb_substr($nombre, 0, 1)) . mb_substr($nombre, 1), 0, 50);
            $propias[] = ['grade' => $grado, 'group' => $nombre];
        }

        return [implode(', ', $normales), $propias, $nivel];
    }

    /** ¿Solo trae números, letras de grupo y palabras de relleno? */
    private static function esCapturaNormal(string $parte): bool
    {
        $limpia = preg_replace('/(?<![\p{L}])(?:grados?|grupos?|sal[oó]n|secci[oó]n|clase|aula|del|de|al|y)(?![\p{L}])/iu', ' ', $parte);
        foreach (preg_split('/[\s\-–\/+&()\[\]:._°\'"]+/u', $limpia, -1, PREG_SPLIT_NO_EMPTY) ?: [] as $token) {
            $normal = preg_match('/^\d+(?:ero|er|ro|do|to|mo|vo|no|o)?\p{L}?$/u', $token)
                || preg_match('/^\d+[A-H]{2,8}$/u', $token)
                || preg_match('/^(?:PK|K)\d?\p{L}?$/iu', $token)
                || preg_match('/^\p{L}$/u', $token)
                || (preg_match('/^[A-H]{2,8}$/', $token) && count(static::separarGrupos($token)) > 1);
            if (!$normal) {
                return false;
            }
        }

        return true;
    }

    /** "a" → [A]; "ABC" → [A, B, C]; "azul" → [Azul]. */
    private static function separarGrupos(string $texto): array
    {
        if (mb_strlen($texto) === 1) {
            return [mb_strtoupper($texto)];
        }

        if (preg_match('/^[A-H]{2,8}$/', $texto)) {
            $letras = str_split($texto);
            $ordenadas = array_values(array_unique($letras));
            sort($ordenadas);
            if ($ordenadas === $letras) {
                return $letras;
            }
        }

        return [mb_substr(mb_strtoupper(mb_substr($texto, 0, 1)) . mb_strtolower(mb_substr($texto, 1)), 0, 50)];
    }

    /** "1" → "1°"; "K1" se queda igual. */
    public static function etiquetaGrado(string $grado): string
    {
        return ctype_digit($grado) ? $grado . '°' : $grado;
    }

    /** "1°A", "1° Azul", "2°", "Azul" o "Sin grado". */
    public static function etiqueta(string $grado, string $grupo = ''): string
    {
        if ($grado === '') {
            return $grupo !== '' ? $grupo : 'Sin grado';
        }
        $g = static::etiquetaGrado($grado);
        if ($grupo === '') {
            return $g;
        }

        return mb_strlen($grupo) === 1 ? $g . $grupo : $g . ' ' . $grupo;
    }

    public static function nivel(?string $valor): string
    {
        $valor = trim((string) $valor);

        return Niveles::canonico($valor) ?? $valor;
    }

    /** Clave para saber si dos registros (alumno y docente) son de la misma clase. */
    public static function clave(?string $nivel, string $grado, string $grupo): string
    {
        // "Salón Oruga", "salon oruga" y "Oruga" son la misma clase
        $corto = trim(preg_replace('/^(?:sal[oó]n|clase|aula|grupo|secci[oó]n)\s+(?=\S)/iu', '', trim($grupo)));
        $grupo = Niveles::normalizar($corto) ?: mb_strtolower($grupo);

        return Niveles::normalizar(static::nivel($nivel)) . '|' . mb_strtolower($grado) . '|' . $grupo;
    }

    /** Separa el texto libre del campo "grado" de un alumno en [grado, grupo]. */
    public static function gradoYGrupo(?string $texto): array
    {
        $texto = trim((string) $texto);
        $clases = static::parsear($texto)['clases'];

        return count($clases) === 1 ? [$clases[0]['grade'], $clases[0]['group']] : ['', $texto];
    }

    /**
     * Índice clave de clase → docentes que dan en ella (con sus materias).
     * Requiere los docentes con la relación "assignments" cargada.
     *
     * @return array<string, array<int, array{nombre:string, materias:array<int,string>}>>
     */
    public static function docentesPorClase(iterable $docentes): array
    {
        $indice = [];
        foreach ($docentes as $docente) {
            $nombre = trim($docente->name . ' ' . $docente->last_name);
            foreach ($docente->clases() as $c) {
                if ($c['grade'] === '' && $c['group'] === '') {
                    continue;
                }
                $clave = static::clave($c['level'], $c['grade'], $c['group']);
                $indice[$clave][$docente->id] ??= ['nombre' => $nombre, 'materias' => []];
                if ($c['subject'] !== '') {
                    $indice[$clave][$docente->id]['materias'][] = $c['subject'];
                }
            }
        }

        return array_map('array_values', $indice);
    }

    /**
     * Docentes de la clase de un alumno. Los docentes capturados sin nivel
     * (datos antiguos) también cuentan si coincide el grado y grupo.
     */
    public static function docentesDeAlumno(array $indice, ?string $nivel, ?string $gradoTexto): array
    {
        [$grado, $grupo] = static::gradoYGrupo($gradoTexto);
        if ($grado === '' && $grupo === '') {
            return [];
        }

        return array_merge(
            $indice[static::clave($nivel, $grado, $grupo)] ?? [],
            trim((string) $nivel) !== '' ? ($indice[static::clave('', $grado, $grupo)] ?? []) : []
        );
    }

    /** Datos de un alumno para los botones de "copiar credenciales". */
    public static function credencialesAlumno($alumno, string $colegio): array
    {
        $nivel = static::nivel($alumno->level) ?: static::SIN_NIVEL;
        $grado = trim((string) $alumno->grade);
        $clases = [];
        if ($grado !== '' || trim((string) $alumno->level) !== '') {
            $clases[] = ['nivel' => $nivel, 'materias' => [['materia' => '', 'clases' => array_values(array_filter([$grado]))]]];
        }

        return [
            'tipo'       => 'Alumno',
            'nombre'     => trim($alumno->name . ' ' . $alumno->last_name),
            'usuario'    => (string) $alumno->mee_username,
            'contrasena' => (string) $alumno->mee_password,
            'colegio'    => $colegio,
            'clases'     => $clases,
        ];
    }

    /** Orden natural: nivel (catálogo), grado, grupo, materia. */
    public static function ordenar(iterable $clases): array
    {
        $lista = [];
        foreach ($clases as $clase) {
            $lista[] = $clase;
        }

        usort($lista, fn ($a, $b) => static::ordenNivel($a['level']) <=> static::ordenNivel($b['level'])
            ?: strnatcasecmp($a['level'], $b['level'])
            ?: strnatcasecmp($a['grade'], $b['grade'])
            ?: strnatcasecmp($a['group'], $b['group'])
            ?: strnatcasecmp($a['subject'] ?? '', $b['subject'] ?? ''));

        return $lista;
    }

    public static function ordenNivel(?string $nivel): int
    {
        $i = array_search(static::nivel($nivel), Niveles::nombres(), true);

        return $i === false ? 99 : $i;
    }

    /** Icono y color de un nivel, con un valor neutro para los desconocidos. */
    public static function estiloNivel(?string $nivel): array
    {
        $datos = Niveles::map()[static::nivel($nivel)] ?? null;

        return ['icono' => $datos['icono'] ?? '📋', 'color' => $datos['color'] ?? '#6b7280'];
    }

    /**
     * Agrupa para pantalla: nivel → materia → grados → grupos.
     */
    public static function agrupar(iterable $clases): array
    {
        $niveles = [];
        foreach (static::ordenar($clases) as $c) {
            $nivel = $c['level'] !== '' ? static::nivel($c['level']) : static::SIN_NIVEL;
            $materia = $c['subject'] ?? '';
            $niveles[$nivel][$materia][$c['grade']][] = $c['group'];
        }

        $salida = [];
        foreach ($niveles as $nivel => $materias) {
            uksort($materias, 'strnatcasecmp');
            $listaMaterias = [];
            foreach ($materias as $materia => $grados) {
                $listaGrados = [];
                $etiquetas = [];
                foreach ($grados as $grado => $grupos) {
                    $grado = (string) $grado;
                    $grupos = array_values(array_unique($grupos));
                    $listaGrados[] = [
                        'grado'  => $grado === '' ? '' : static::etiquetaGrado($grado),
                        'grupos' => array_values(array_filter($grupos, fn ($g) => $g !== '')),
                    ];
                    foreach ($grupos as $grupo) {
                        $etiquetas[] = static::etiqueta($grado, $grupo);
                    }
                }
                $listaMaterias[] = [
                    'materia' => (string) $materia,
                    'grados'  => $listaGrados,
                    'filas'   => static::juntarGrados($listaGrados),
                    'clases'  => $etiquetas,
                ];
            }
            $salida[] = ['nivel' => $nivel] + static::estiloNivel($nivel) + ['materias' => $listaMaterias];
        }

        return $salida;
    }

    /**
     * Un renglón por nivel + materia + grados que comparten grupos. Es lo que muestran las listas
     * y la tabla de docentes; 'etiquetas' trae cada clase ("1°A") para poder filtrar.
     *
     * @param  array  $grupos  Resultado de agrupar()
     */
    public static function renglones(array $grupos): array
    {
        $renglones = [];
        foreach ($grupos as $nivel) {
            foreach ($nivel['materias'] as $i => $materia) {
                $filas = [];
                foreach ($materia['grados'] as $g) {
                    $clave = $g['grado'] === '' ? 'sin-grado' : implode('|', $g['grupos']);
                    $filas[$clave] ??= ['grados' => [], 'grupos' => [], 'etiquetas' => []];
                    if ($g['grado'] !== '') {
                        $filas[$clave]['grados'][] = $g['grado'];
                    }
                    $filas[$clave]['grupos'] = array_values(array_unique(array_merge($filas[$clave]['grupos'], $g['grupos'])));
                    foreach ($g['grupos'] ?: [''] as $grupo) {
                        $filas[$clave]['etiquetas'][] = static::etiqueta($g['grado'], $grupo);
                    }
                }
                $j = 0;
                foreach ($filas as $f) {
                    $renglones[] = [
                        'nivel' => $nivel['nivel'], 'repiteNivel' => $i > 0 || $j > 0,
                        'materia' => $materia['materia'], 'repiteMateria' => $j > 0,
                        'grado' => implode(', ', $f['grados']), 'grupos' => $f['grupos'],
                        'etiquetas' => array_values(array_unique($f['etiquetas'])),
                    ];
                    $j++;
                }
            }
        }

        return $renglones;
    }

    /** Resumen corto sin repetidos: "1°A, 1°B, 2°A". */
    public static function resumen(iterable $clases): string
    {
        $etiquetas = [];
        foreach (static::ordenar($clases) as $c) {
            if ($c['grade'] === '' && $c['group'] === '') {
                continue;
            }
            $etiquetas[static::etiqueta($c['grade'], $c['group'])] = true;
        }

        return implode(', ', array_keys($etiquetas));
    }

    /** Quita clases repetidas y las completamente vacías. */
    public static function unicas(iterable $clases): array
    {
        $unicas = [];
        foreach ($clases as $c) {
            $c = [
                'level'   => mb_substr(static::nivel($c['level'] ?? ''), 0, 100),
                'grade'   => mb_substr(trim((string) ($c['grade'] ?? '')), 0, 20),
                'group'   => mb_substr(trim((string) ($c['group'] ?? '')), 0, 50),
                'subject' => mb_substr(trim((string) ($c['subject'] ?? '')), 0, 120),
            ];
            if (implode('', $c) === '') {
                continue;
            }
            $unicas[mb_strtolower(implode("\0", $c))] = $c;
        }

        return static::ordenar(array_values($unicas));
    }

    /** Materias sugeridas para capturar (se puede escribir cualquier otra). */
    public static function materiasSugeridas(): array
    {
        return [
            'Español', 'Inglés', 'Francés', 'Matemáticas', 'Ciencias Naturales',
            'Biología', 'Física', 'Química', 'Historia', 'Geografía', 'Formación Cívica y Ética',
            'Tecnología', 'Artes', 'Educación Física', 'Socioemocional', 'Computación',
        ];
    }
}
