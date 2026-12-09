<?php

namespace App\Services;

use App\Helpers\Clases;
use App\Helpers\Niveles;
use App\Models\School;
use App\Models\Teacher;
use PhpOffice\PhpSpreadsheet\Cell\DataValidation;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Style\NumberFormat;
use PhpOffice\PhpSpreadsheet\Style\Protection;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

/**
 * Plantilla Excel para cargar docentes (un renglón por materia) y personal de
 * dirección o coordinación (solo puesto y nivel). Si se pide desde un colegio,
 * incluye sus clases tal como las llama.
 */
class PlantillaDocentes
{
    /** Renglón donde empieza la captura: arriba van las instrucciones y los ejemplos fijos. */
    public const PRIMERA_FILA = 12;

    /** Franja que separa los ejemplos de la captura; el importador ignora todo lo que esté arriba. */
    public const MARCA = '▼  ESCRIBE TU PERSONAL AQUÍ ABAJO  ▼';

    /** Solo evita borrar por accidente los encabezados y ejemplos. */
    private const PROTECCION = 'SIC';

    private const FILAS = 800;

    private const COLUMNAS = [
        // letra => [encabezado, ancho, grupo, ayuda]
        'A' => ['Nombre', 18, 'quien', 'Obligatorio en el primer renglón de la persona. Déjalo vacío para agregarle otra materia a la de arriba.'],
        'B' => ['Apellidos', 22, 'quien', 'Apellidos.'],
        'C' => ['Correo', 30, 'quien', 'Correo. Si no llenas «Usuario MEE», se usa como usuario para ingresar.'],
        'D' => ['Contraseña', 16, 'quien', 'Contraseña MEE.'],
        'E' => ['Nivel', 16, 'clase', 'Maternal, Preescolar, Primaria, Secundaria, Bachillerato o Universidad. Dirección y coordinación pueden llevar varios: Primaria, Secundaria.'],
        'F' => ['Materia', 24, 'clase', 'Maternal, Preescolar y Primaria: Curricular o Inglés. Secundaria en adelante: la materia. Dirección y coordinación: vacío.'],
        'G' => ['Grados y grupos', 40, 'clase', 'Todo junto: 1A, 1B, 2A · 3ABC · 1 y 2. Salones con nombre, separados por coma: Salón Oruga, Clase Azul, 1° Verde. Dirección y coordinación: vacío.'],
        'H' => ['Área', 11, 'extra', 'Opcional: ECA, ELT o ambos. Si lo dejas vacío se deduce de las materias.'],
        'I' => ['Rol / puesto', 28, 'puesto', 'Vacío = Docente. Revisa la hoja «Roles». Varios separados por coma.'],
        'J' => ['Usuario MEE', 24, 'extra', 'Opcional: solo si el usuario es distinto al correo.'],
    ];

    private const COLORES = ['quien' => '181311', 'clase' => 'E2231A', 'puesto' => '1D4ED8', 'extra' => '6F6A64'];

    public function crear(?School $school = null): Spreadsheet
    {
        $libro = new Spreadsheet();
        $clases = $school ? $this->clasesDelColegio($school) : [];

        $captura = $libro->getActiveSheet();
        $captura->setTitle('Docentes');
        $this->encabezados($captura);

        $this->ejemplos($captura);
        $this->proteger($captura);

        $guia = $libro->createSheet();
        $guia->setTitle('Cómo llenarla');
        $this->guia($guia, $clases !== []);

        $roles = $libro->createSheet();
        $roles->setTitle('Roles');
        $this->roles($roles);

        if ($clases !== []) {
            $propias = $libro->createSheet();
            $propias->setTitle('Clases del colegio');
            $this->hojaClases($propias, $school, $clases);
        }

        $this->validaciones($libro, $captura);
        $captura->setSelectedCell('A' . self::PRIMERA_FILA);
        $libro->setActiveSheetIndex(0);

        return $libro;
    }

    private function encabezados(Worksheet $hoja): void
    {
        foreach (self::COLUMNAS as $col => [$titulo, $ancho, $grupo, $ayuda]) {
            $hoja->setCellValue("{$col}1", $titulo);
            $hoja->getColumnDimension($col)->setWidth($ancho);
            $this->banda($hoja, "{$col}1", self::COLORES[$grupo], Alignment::HORIZONTAL_CENTER);
            $nota = $hoja->getComment("{$col}1");
            $nota->getText()->createTextRun($ayuda);
            $nota->setWidth('240pt')->setHeight('80pt');
        }
        $hoja->getRowDimension(1)->setRowHeight(28);
        $hoja->freezePane('A2');

        [$primera, $ultima] = [self::PRIMERA_FILA, self::FILAS];
        $hoja->getStyle("A{$primera}:J{$ultima}")->applyFromArray([
            'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => 'E4E0D8']]],
        ]);
        // Como texto: si no, Excel convierte "1-3" en fecha o "1,2" en decimal
        $hoja->getStyle("D{$primera}:G{$ultima}")->getNumberFormat()->setFormatCode(NumberFormat::FORMAT_TEXT);
    }

    /** Solo se puede escribir debajo de la franja; lo de arriba no se edita ni se borra. */
    private function proteger(Worksheet $hoja): void
    {
        $hoja->getStyle('A' . self::PRIMERA_FILA . ':K' . self::FILAS)
            ->getProtection()->setLocked(Protection::PROTECTION_UNPROTECTED);

        $proteccion = $hoja->getProtection();
        $proteccion->setPassword(self::PROTECCION);
        $proteccion->setSheet(true);
        // false = permitido
        $proteccion->setFormatColumns(false);
        $proteccion->setFormatRows(false);
        $proteccion->setFormatCells(false);
        $proteccion->setInsertRows(false);
        $proteccion->setDeleteRows(false);
    }

    private function banda(Worksheet $hoja, string $rango, string $color, string $alineacion = Alignment::HORIZONTAL_LEFT): void
    {
        $hoja->getStyle($rango)->applyFromArray([
            'font'      => ['bold' => true, 'color' => ['rgb' => 'FFFFFF'], 'size' => 11],
            'fill'      => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => $color]],
            'alignment' => ['horizontal' => $alineacion, 'vertical' => Alignment::VERTICAL_CENTER],
        ]);
    }

    private function validaciones(Spreadsheet $libro, Worksheet $hoja): void
    {
        $listas = $libro->createSheet();
        $listas->setTitle('Listas');
        $columnas = [
            'A' => Niveles::nombres(),
            'B' => Clases::materiasSugeridas(),
            'C' => ['ECA', 'ELT', 'ambos'],
            'D' => array_values(Teacher::ROLES),
            'E' => Clases::MATERIAS_BASICAS,
        ];
        foreach ($columnas as $col => $valores) {
            foreach ($valores as $i => $valor) {
                $listas->setCellValue($col . ($i + 1), $valor);
            }
        }
        $listas->setSheetState(Worksheet::SHEETSTATE_HIDDEN);

        $rango = fn (string $col) => "Listas!\${$col}\$1:\${$col}\$" . count($columnas[$col]);
        // La lista de materias cambia según el nivel del renglón
        $primera = self::PRIMERA_FILA;
        $basico = 'OR(' . implode(',', array_map(fn ($n) => "\$E{$primera}=\"{$n}\"", Clases::NIVELES_BASICOS)) . ')';

        foreach (['E' => $rango('A'), 'F' => "IF({$basico},{$rango('E')},{$rango('B')})", 'H' => $rango('C'), 'I' => $rango('D')] as $destino => $formula) {
            $v = new DataValidation();
            $v->setType(DataValidation::TYPE_LIST);
            $v->setFormula1($formula);
            $v->setAllowBlank(true);
            $v->setShowDropDown(true);
            // La lista es una ayuda: se puede escribir otra materia, varios niveles o varios roles
            $v->setShowErrorMessage(false);
            $hoja->setDataValidation("{$destino}{$primera}:{$destino}" . self::FILAS, $v);
        }
    }

    /** Instrucciones cortas y ejemplos en la misma hoja de captura (no se importan). */
    private function ejemplos(Worksheet $hoja): void
    {
        $franja = function (int $fila, string $texto, string $fondo, string $letra, float $alto) use ($hoja) {
            $hoja->setCellValue("A{$fila}", $texto);
            $hoja->mergeCells("A{$fila}:K{$fila}");
            $hoja->getStyle("A{$fila}:K{$fila}")->applyFromArray([
                'font'      => ['bold' => true, 'color' => ['rgb' => $letra]],
                'fill'      => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => $fondo]],
                'alignment' => ['vertical' => Alignment::VERTICAL_CENTER, 'wrapText' => true],
            ]);
            $hoja->getRowDimension($fila)->setRowHeight($alto);
        };

        $hoja->setCellValue('K1', '¿Qué enseña el ejemplo?');
        $hoja->getColumnDimension('K')->setWidth(66);
        $this->banda($hoja, 'K1', '3A3939');

        $franja(2, "1) Escribe debajo de la franja roja.   2) Un renglón por persona. ¿Da otra materia? Agrega un renglón abajo y deja VACÍOS Nombre, Apellidos y Correo.\n"
            . "3) Dirección y coordinación: solo «Rol / puesto» y «Nivel».   Más detalle en la hoja «Cómo llenarla».", 'FFF7E6', '181311', 38);
        $franja(3, 'EJEMPLOS — solo para guiarte: no se importan y no se pueden borrar', '3A3939', 'FFFFFF', 20);

        // [renglón, explicación]
        $ejemplos = [
            [['Laura', 'Pérez Soto', 'laura@ejemplo.com', 'Clave123', 'Secundaria', 'Español', '1A, 1B, 2A'],
             'A · Docente con varias materias: su primer renglón lleva todos sus datos.'],
            [['', '', '', '', '', 'Química', '3A, 3B'],
             'A · Otra materia de Laura: nombre y correo vacíos. Se queda en Secundaria.'],
            [['Paty', 'Núñez', 'paty@ejemplo.com', 'Clave321', 'Preescolar', 'Curricular', 'Salón Oruga, Clase Azul'],
             'B · Salones con nombre propio: sepáralos con coma.'],
            [['', '', '', '', 'Primaria', 'Inglés', '5ABC'],
             'B · Paty también da en otro nivel: escribe el nivel. 5ABC = 5°A, 5°B y 5°C.'],
            [['Ana', 'Flores', 'ana@ejemplo.com', 'Clave000', '', '', '', '', 'Director General'],
             'C · Dirección: solo el puesto. Sin materia ni grupos.'],
            [['Elena', 'Ríos', 'elena@ejemplo.com', 'Clave222', 'Primaria, Secundaria', '', '', '', 'Coordinador Inglés'],
             'D · Coordinación: puesto y nivel (pueden ser varios).'],
            [['Dani', 'Torres', 'dani@ejemplo.com', 'Clave555', 'Primaria', 'Inglés', '5A, 5B', '', 'Docente, Coordinador Inglés'],
             'E · Coordina y además da clases: los dos puestos, con materia y grupos.'],
        ];

        $fila = 4;
        foreach ($ejemplos as [$renglon, $explicacion]) {
            $hoja->fromArray(array_pad($renglon, 10, ''), null, "A{$fila}", true);
            $hoja->setCellValue("K{$fila}", $explicacion);
            $hoja->getStyle("A{$fila}:K{$fila}")->applyFromArray([
                'font'    => ['italic' => true, 'color' => ['rgb' => '6F6A64']],
                // Un tono por caso, para ver qué renglones son de la misma persona
                'fill'    => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => in_array($explicacion[0], ['A', 'C', 'E'], true) ? 'F2EFE9' : 'FBFAF7']],
                'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => 'D9D4CA']]],
            ]);
            $fila++;
        }

        $franja(self::PRIMERA_FILA - 1, self::MARCA, 'E2231A', 'FFFFFF', 26);
        $hoja->getStyle('A' . (self::PRIMERA_FILA - 1))->getFont()->setSize(13);
    }

    private function guia(Worksheet $hoja, bool $conClases): void
    {
        $hoja->setCellValue('A1', 'Cómo llenar la plantilla');
        $hoja->getStyle('A1')->getFont()->setBold(true)->setSize(16)->getColor()->setRGB('E2231A');
        $hoja->getRowDimension(1)->setRowHeight(28);
        $anchos = ['A' => 24, 'B' => 74, 'C' => 22, 'D' => 26];
        foreach ($anchos as $col => $ancho) {
            $hoja->getColumnDimension($col)->setWidth($ancho);
        }

        $fila = 3;
        $seccion = function (string $titulo, array $encabezados = []) use ($hoja, &$fila) {
            $hoja->setCellValue("A{$fila}", $titulo);
            $hoja->mergeCells("A{$fila}:D{$fila}");
            $this->banda($hoja, "A{$fila}:D{$fila}", '3A3939');
            $hoja->getRowDimension($fila++)->setRowHeight(22);
            if ($encabezados) {
                $hoja->fromArray($encabezados, null, "A{$fila}", true);
                $hoja->getStyle("A{$fila}:D{$fila}")->applyFromArray([
                    'font' => ['bold' => true, 'color' => ['rgb' => 'B31810']],
                    'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'FFF1F0']],
                ]);
                $fila++;
            }
        };
        // Si el segundo texto va solo, ocupa el resto del ancho
        $renglon = function (array $celdas) use ($hoja, &$fila, $anchos) {
            $hoja->fromArray($celdas, null, "A{$fila}", true);
            $ancho = $anchos['B'];
            if (count($celdas) === 2) {
                $hoja->mergeCells("B{$fila}:D{$fila}");
                $ancho = $anchos['B'] + $anchos['C'] + $anchos['D'];
            }
            $hoja->getStyle("A{$fila}")->getFont()->setBold(true);
            $hoja->getStyle("A{$fila}:D{$fila}")->applyFromArray([
                'alignment' => ['wrapText' => true, 'vertical' => Alignment::VERTICAL_TOP],
                'borders'   => ['bottom' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => 'E4E0D8']]],
            ]);
            $hoja->getRowDimension($fila++)->setRowHeight(16 * max(1, (int) ceil(mb_strlen($celdas[1]) / ($ancho - 6))) + 5);
        };

        $seccion('Paso a paso');
        $renglon(['Paso 1', 'Ve a la hoja «Docentes» y escribe debajo de la franja roja. Los ejemplos de arriba no se importan.']);
        $renglon(['Paso 2', 'Escribe una persona por renglón: Nombre, Apellidos, Correo y Contraseña.']);
        $renglon(['Paso 3', 'Si es docente, llena Nivel, Materia y Grados y grupos. Si es de dirección o coordinación, llena Rol / puesto y Nivel.']);
        $renglon(['Paso 4', 'Guarda el archivo y súbelo con «Importación masiva». Verás una vista previa y nada se guarda hasta que confirmes.']);
        $fila++;

        $seccion('¿Qué escribo en cada columna?', ['Columna', 'Qué escribir', 'Docente', 'Dirección / coordinación']);
        $renglon(['Nombre y Apellidos', 'De la persona. Vacíos solo cuando el renglón agrega otra materia a la persona de arriba.', 'Sí', 'Sí']);
        $renglon(['Correo', 'Su correo. Es el usuario para ingresar si no llenas «Usuario MEE».', 'Sí', 'Sí']);
        $renglon(['Contraseña', 'La contraseña MEE.', 'Sí', 'Sí']);
        $renglon(['Nivel', 'Maternal, Preescolar, Primaria, Secundaria, Bachillerato o Universidad.', 'Sí', 'Según el puesto']);
        $renglon(['Materia', 'Maternal, Preescolar y Primaria: solo Curricular o Inglés. Secundaria en adelante: la materia que da.', 'Sí', 'Vacío']);
        $renglon(['Grados y grupos', 'Todos los de esa materia en la misma celda, separados por coma.', 'Sí', 'Vacío']);
        $renglon(['Área', 'ECA, ELT o ambos. Si la dejas vacía se deduce de las materias.', 'Opcional', 'Opcional']);
        $renglon(['Rol / puesto', 'Elige de la lista (hoja «Roles»). Vacío significa Docente. Varios puestos separados por coma.', 'Puede ir vacío', 'Sí']);
        $renglon(['Usuario MEE', 'Solo si su usuario es distinto al correo.', 'Opcional', 'Opcional']);
        $fila++;

        $seccion('Casos frecuentes');
        $renglon(['Varias materias', 'Primer renglón: datos de la persona y su primera materia. Renglones de abajo: Nombre, Apellidos y Correo VACÍOS; solo materia y grupos.']);
        $renglon(['Cambia de nivel', 'En el renglón de la otra materia escribe el nuevo nivel. Si dejas «Nivel» vacío se usa el del renglón de arriba.']);
        $renglon(['Salones con nombre', 'Escríbelos como los llama el colegio (Salón Oruga, Clase Azul, 1° Verde) y sepáralos SIEMPRE con coma. Usa el mismo nombre que tienen los alumnos en su «Grado».'
            . ($conClases ? ' La hoja «Clases del colegio» trae los que ya existen.' : '')]);
        $renglon(['Dirección y coordinación', 'Solo puesto y nivel. Para varios niveles escribe en la misma celda: Primaria, Secundaria.']);
        $renglon(['Puestos sin nivel', 'Director General, Dueño y Administrador MEE no lo necesitan. Coordinador de Primaria Baja y Alta ya lo traen incluido.']);
        $renglon(['Coordina y da clases', 'En «Rol / puesto» escribe: Docente, Coordinador Inglés. Y llena materia y grupos como cualquier docente.']);
        $fila++;

        $seccion('Cómo escribir «Grados y grupos»', ['Si escribes', 'Se entiende']);
        foreach ([
            ['1A, 1B, 2A', '1°A, 1°B y 2°A'],
            ['5°A 5°B 6°C', '5°A, 5°B y 6°C'],
            ['3ABC', '3°A, 3°B y 3°C'],
            ['2 A y B', '2°A y 2°B'],
            ['1 y 2', '1° y 2° (sin grupo)'],
            ['1-3', '1°, 2° y 3°'],
            ['Salón Oruga, Clase Azul', 'Dos salones con nombre propio'],
        ] as $ejemplo) {
            $renglon($ejemplo);
        }

        $hoja->getPageSetup()->setFitToWidth(1)->setFitToHeight(0);
    }
    private function roles(Worksheet $hoja): void
    {
        $hoja->fromArray(['Rol / puesto (escríbelo así)', '¿Qué va en «Nivel»?', '¿Lleva grupos?', 'Para quién es'], null, 'A1');
        $this->banda($hoja, 'A1:D1', '1D4ED8');
        $hoja->getRowDimension(1)->setRowHeight(26);

        $fila = 2;
        foreach (Teacher::ROLES as $clave => $nombre) {
            $nivel = match (true) {
                $clave === 'docente'                                   => 'El de cada materia',
                isset(Teacher::NIVEL_FIJO[$clave])                     => 'Nada (ya es ' . Teacher::NIVEL_FIJO[$clave] . ')',
                in_array($clave, Teacher::ROLES_CON_NIVEL, true)       => 'Su nivel o niveles',
                default                                                => 'Nada',
            };
            $hoja->fromArray([$nombre, $nivel, $clave === 'docente' ? 'Sí' : 'No', Teacher::ROLE_AYUDA[$clave] ?? ''], null, "A{$fila}");
            $hoja->getStyle("A{$fila}")->getFont()->setBold(true);
            $hoja->getStyle("A{$fila}:D{$fila}")->getBorders()->getBottom()
                ->setBorderStyle(Border::BORDER_THIN)->getColor()->setRGB('E4E0D8');
            $fila++;
        }
        foreach (['A' => 32, 'B' => 28, 'C' => 16, 'D' => 70] as $col => $ancho) {
            $hoja->getColumnDimension($col)->setWidth($ancho);
        }
    }

    /** @return array<int, array{0:string,1:string,2:int}> [nivel, clase, alumnos] */
    private function clasesDelColegio(School $school): array
    {
        $clases = [];
        $sumar = function (string $nivel, string $grado, string $grupo, int $alumnos) use (&$clases) {
            if ($grado === '' && $grupo === '') {
                return;
            }
            $clave = Clases::clave($nivel, $grado, $grupo);
            $clases[$clave] ??= [Clases::nivel($nivel), Clases::etiqueta($grado, $grupo), 0, $grado, $grupo];
            $clases[$clave][2] += $alumnos;
        };

        foreach ($school->students()->select('level', 'grade')->selectRaw('COUNT(*) as total')->groupBy('level', 'grade')->get() as $fila) {
            [$grado, $grupo] = Clases::gradoYGrupo($fila->grade);
            $sumar((string) $fila->level, $grado, $grupo, (int) $fila->total);
        }
        foreach ($school->teachers()->with('assignments')->get() as $docente) {
            foreach ($docente->clases() as $c) {
                $sumar($c['level'], $c['grade'], $c['group'], 0);
            }
        }

        usort($clases, fn ($a, $b) => Clases::ordenNivel($a[0]) <=> Clases::ordenNivel($b[0])
            ?: strnatcasecmp($a[3], $b[3]) ?: strnatcasecmp($a[4], $b[4]));

        return array_map(fn ($c) => array_slice($c, 0, 3), $clases);
    }

    private function hojaClases(Worksheet $hoja, School $school, array $clases): void
    {
        $hoja->setCellValue('A1', 'Clases de ' . $school->name . ' — cópialas tal cual en «Grados y grupos»');
        $hoja->mergeCells('A1:C1');
        $hoja->getStyle('A1')->getFont()->setBold(true)->setSize(13)->getColor()->setRGB('E2231A');
        $hoja->fromArray(['Nivel', 'Clase', 'Alumnos cargados'], null, 'A3');
        $this->banda($hoja, 'A3:C3', 'E2231A');
        $fila = 4;
        foreach ($clases as [$nivel, $clase, $alumnos]) {
            $hoja->fromArray([$nivel, $clase, $alumnos], null, "A{$fila}", true);
            $hoja->getStyle("A{$fila}:C{$fila}")->getBorders()->getBottom()
                ->setBorderStyle(Border::BORDER_THIN)->getColor()->setRGB('E4E0D8');
            $fila++;
        }
        foreach (['A' => 22, 'B' => 38, 'C' => 20] as $col => $ancho) {
            $hoja->getColumnDimension($col)->setWidth($ancho);
        }
    }
}
