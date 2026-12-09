<?php

namespace App\Http\Controllers;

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

    public function exportar()
    {
        $filas = $this->construirFilas();

        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Alumnos por nivel');

        $headers = array_merge(['Colegio'], self::niveles(), ['Otros', 'Total']);
        foreach ($headers as $ci => $header) {
            $sheet->setCellValue($this->col($ci) . '1', $header);
        }
        $ultimaCol = $this->col(count($headers) - 1);
        $sheet->getStyle("A1:{$ultimaCol}1")->applyFromArray([
            'font'      => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
            'fill'      => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'C0392B']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
        ]);

        $row = 2;
        foreach ($filas as $fila) {
            $valores = array_merge(
                [$fila['school']->name],
                array_values($fila['niveles']),
                [$fila['otros'], $fila['total']]
            );
            foreach ($valores as $ci => $val) {
                $sheet->setCellValue($this->col($ci) . $row, $val);
            }
            $row++;
        }

        // Fila de totales generales
        $sheet->setCellValue('A' . $row, 'Total general');
        foreach (self::niveles() as $i => $nivel) {
            $sheet->setCellValue($this->col($i + 1) . $row, $filas->sum(fn($f) => $f['niveles'][$nivel]));
        }
        $sheet->setCellValue($this->col(count(self::niveles()) + 1) . $row, $filas->sum('otros'));
        $sheet->setCellValue($this->col(count(self::niveles()) + 2) . $row, $filas->sum('total'));
        $sheet->getStyle("A{$row}:{$ultimaCol}{$row}")->applyFromArray([
            'font' => ['bold' => true],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'F1F5F9']],
        ]);

        $sheet->getColumnDimension('A')->setWidth(38);
        foreach (range(1, count($headers) - 1) as $ci) {
            $sheet->getColumnDimension($this->col($ci))->setWidth(14);
        }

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

    private function construirFilas()
    {
        $schools = School::noInactivos()->withCount('students')->orderBy('name')->get();

        // Conteo agrupado en la BD (antes se cargaban todos los alumnos uno por uno)
        $porColegio = Student::toBase()
            ->select('school_id', 'level', DB::raw('COUNT(*) as total'))
            ->groupBy('school_id', 'level')
            ->get()
            ->groupBy('school_id');

        return $schools->map(function ($school) use ($porColegio) {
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
                'school'  => $school,
                'niveles' => $conteos,
                'otros'   => $otros,
                'total'   => $school->students_count,
            ];
        });
    }

    /**
     * Convierte un índice 0-based de columna a letra de Excel (0 -> A, 1 -> B, ...).
     */
    private function col(int $index): string
    {
        return \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($index + 1);
    }

    public function buscar(Request $request)
    {
        $q = trim((string) $request->query('usuario'));
        if ($q === '') {
            return response()->json([]);
        }

        $alumnos = Student::with('school')
            ->where('mee_username', 'like', "%{$q}%")
            ->limit(20)->get()
            ->map(fn($s) => [
                'tipo'        => 'Alumno',
                'nombre'      => trim($s->name . ' ' . $s->last_name),
                'usuario'     => $s->mee_username,
                'contrasena'  => $s->mee_password,
                'detalle'     => collect([$s->level, $s->grade])->filter()->implode(' · '),
                'school_id'   => $s->school_id,
                'school_name' => $s->school?->name ?? '—',
            ]);

        $docentes = Teacher::with('school')
            ->where('mee_username', 'like', "%{$q}%")
            ->limit(20)->get()
            ->map(fn($t) => [
                'tipo'        => 'Docente',
                'nombre'      => trim($t->name . ' ' . $t->last_name),
                'usuario'     => $t->mee_username,
                'contrasena'  => $t->mee_password,
                'detalle'     => collect([$t->subject, $t->grade])->filter()->implode(' · '),
                'school_id'   => $t->school_id,
                'school_name' => $t->school?->name ?? '—',
            ]);

        $resultados = $alumnos->concat($docentes)->sortBy('usuario')->values();

        return response()->json($resultados);
    }
}
