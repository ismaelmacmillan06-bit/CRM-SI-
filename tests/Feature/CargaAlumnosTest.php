<?php

namespace Tests\Feature;

use App\Models\Consultant;
use App\Models\Level;
use App\Models\School;
use App\Models\Student;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class CargaAlumnosTest extends TestCase
{
    use RefreshDatabase;

    private School $school;

    protected function setUp(): void
    {
        parent::setUp();

        $user = User::factory()->create();
        $user->assignRole(Role::firstOrCreate(['name' => 'admin']));
        $consultant = Consultant::create(['user_id' => $user->id]);
        $this->school = School::create(['name' => 'Colegio A', 'status' => 'activo', 'consultant_id' => $consultant->id]);
        $this->school->schoolLevels()->create(['level_id' => Level::firstOrCreate(['name' => 'Primaria'])->id]);
        $this->actingAs($user);

        $this->alumno('Ana', 'Núñez', 'ana@x.com', 'Clave1');
        $this->alumno('Beto', 'Ruiz', 'beto@x.com', 'Clave2');
    }

    private function alumno(string $nombre, string $apellido, string $usuario, string $clave): Student
    {
        return $this->school->students()->create([
            'name' => $nombre, 'last_name' => $apellido, 'mee_username' => $usuario,
            'mee_password' => $clave, 'level' => 'Primaria', 'grade' => '1°A',
        ]);
    }

    /** El archivo con el que se dan de alta los alumnos en Servicios */
    private function csv(string $separador = ',', string $codificacion = 'UTF-8'): UploadedFile
    {
        $renglones = [
            ['Nombre (s)', 'Apellidos', 'Usuario', 'Password', 'Nivel', 'Grado', 'Grupo'],
            ['Ana', 'Núñez', 'Ana@x.com', 'Clave1', 'Primaria', '1', 'A'],   // igual (usuario con mayúscula)
            ['Beto', 'Ruiz', 'beto@x.com', 'Nueva9', 'Primaria', '2', 'A'],  // con cambios
            ['Íñigo', 'Peña', 'inigo@x.com', 'Clave3', 'Primaria', '3', 'B'], // nuevo
            ['Íñigo', 'Peña', 'inigo@x.com', 'Clave3', 'Primaria', '3', 'B'], // repetido
        ];
        $texto = implode("\r\n", array_map(fn ($r) => implode($separador, $r), $renglones));

        return UploadedFile::fake()->createWithContent('alta.csv', mb_convert_encoding($texto, $codificacion, 'UTF-8'));
    }

    private function validar(UploadedFile $archivo)
    {
        return $this->post(route('schools.students.import-excel', $this->school), ['excel_file' => $archivo]);
    }

    private function totales(array $grupos): array
    {
        return array_column($grupos, 'total', 'tono');
    }

    public function test_la_validacion_cuenta_nuevos_con_cambios_sin_cambios_y_repetidos(): void
    {
        $vista = $this->validar($this->csv())->assertOk()
            ->assertSee('ya existía sin cambios')
            ->assertSee('Contraseña: Clave2 → Nueva9');

        $this->assertSame(['nuevo' => 1, 'cambio' => 1, 'igual' => 1, 'repetido' => 1], $this->totales($vista->viewData('grupos')));
        $this->assertSame(2, Student::count(), 'Validar no debe guardar nada.');
    }

    public function test_un_csv_de_excel_en_ansi_y_con_punto_y_coma_conserva_los_acentos(): void
    {
        $vista = $this->validar($this->csv(';', 'Windows-1252'))->assertOk()->assertSee('Íñigo Peña');

        $this->assertSame(['nuevo' => 1, 'cambio' => 1, 'igual' => 1, 'repetido' => 1], $this->totales($vista->viewData('grupos')));
    }

    public function test_al_cargar_se_muestra_un_resumen_desplegable_que_no_desaparece_solo(): void
    {
        $token = $this->validar($this->csv())->viewData('token');

        $respuesta = $this->post(route('schools.students.import-confirm', $this->school), ['token' => $token, 'modo' => 'nuevos_y_actualizar']);
        $respuesta->assertRedirect(route('schools.students.index', $this->school))->assertSessionHas('carga_alumnos');

        $this->get(route('schools.students.index', $this->school))->assertOk()
            ->assertSee('id="resumen-carga"', false)
            ->assertSee('1 nuevo')->assertSee('1 actualizado')->assertSee('1 sin cambios')
            ->assertSee('Cambió: Contraseña, Grado')
            ->assertDontSee('aviso-omitidos');

        $this->assertSame('Nueva9', Student::where('mee_username', 'beto@x.com')->value('mee_password'));
        $this->assertSame(3, Student::count());
    }

    public function test_cargando_solo_nuevos_se_avisa_que_los_cambios_no_se_aplicaron(): void
    {
        $token = $this->validar($this->csv())->viewData('token');
        $this->post(route('schools.students.import-confirm', $this->school), ['token' => $token, 'modo' => 'solo_nuevos']);

        $this->get(route('schools.students.index', $this->school))->assertOk()->assertSee('1 con cambios sin aplicar');
        $this->assertSame('Clave2', Student::where('mee_username', 'beto@x.com')->value('mee_password'));
    }
}
