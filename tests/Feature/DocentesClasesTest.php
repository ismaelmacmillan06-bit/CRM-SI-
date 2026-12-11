<?php

namespace Tests\Feature;

use App\Models\Consultant;
use App\Models\School;
use App\Models\Teacher;
use App\Models\User;
use App\Services\ImportacionDocentes;
use App\Services\PlantillaDocentes;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class DocentesClasesTest extends TestCase
{
    use RefreshDatabase;

    private School $school;

    private array $temporales = [];

    protected function setUp(): void
    {
        parent::setUp();

        $user = User::factory()->create();
        $user->assignRole(Role::firstOrCreate(['name' => 'admin']));
        $consultant = Consultant::create(['user_id' => $user->id]);
        $this->school = School::create(['name' => 'Colegio A', 'status' => 'activo', 'consultant_id' => $consultant->id]);
        $this->actingAs($user);
    }

    protected function tearDown(): void
    {
        array_map(fn ($f) => @unlink($f), $this->temporales);
        parent::tearDown();
    }

    private function archivo(Spreadsheet $libro): string
    {
        $ruta = tempnam(sys_get_temp_dir(), 'doc_') . '.xlsx';
        (new Xlsx($libro))->save($ruta);
        $this->temporales[] = $ruta;

        return $ruta;
    }

    private function plantillaLlena(array $renglones): string
    {
        $libro = (new PlantillaDocentes())->crear();
        $libro->getSheetByName('Docentes')->fromArray($renglones, null, 'A' . PlantillaDocentes::PRIMERA_FILA, true);

        return $this->archivo($libro);
    }

    private function renglonesDeEjemplo(): array
    {
        return [
            ['Laura', 'Pérez', 'laura@colegio.com', 'Clave1', 'Secundaria', 'Español', '1A, 1B, 2A'],
            ['', '', '', '', '', 'Química', '3AB'],
            ['', '', '', '', '', 'Historia', '2'],
            ['Mario', 'López', 'mario@colegio.com', 'Clave2', 'Primaria', 'Inglés', '5°A 5°B 6°C'],
        ];
    }

    public function test_la_plantilla_vacia_no_importa_los_ejemplos(): void
    {
        $leido = (new ImportacionDocentes())->leer($this->archivo((new PlantillaDocentes())->crear()));

        $this->assertSame([], $leido['docentes']);
        $this->get(route('teachers.template'))->assertOk();
    }

    public function test_los_ejemplos_van_protegidos_en_la_hoja_de_captura(): void
    {
        $hoja = (new PlantillaDocentes())->crear()->getSheetByName('Docentes');
        $primera = PlantillaDocentes::PRIMERA_FILA;

        $this->assertSame(PlantillaDocentes::MARCA, $hoja->getCell('A' . ($primera - 1))->getValue());
        $this->assertSame('laura@ejemplo.com', $hoja->getCell('C4')->getValue());
        $this->assertTrue($hoja->getProtection()->getSheet());
        $this->assertNotSame('unprotected', $hoja->getStyle('A4')->getProtection()->getLocked());
        $this->assertSame('unprotected', $hoja->getStyle("A{$primera}")->getProtection()->getLocked());

        // Con personal capturado, solo entra lo escrito debajo de la franja y se respeta el número de renglón
        $leido = (new ImportacionDocentes())->leer($this->plantillaLlena($this->renglonesDeEjemplo()));
        $this->assertCount(2, $leido['docentes']);
        $this->assertSame($primera, $leido['docentes'][0]['fila']);
        $this->assertSame([], $leido['errores']);
    }

    public function test_importa_un_docente_con_varias_materias_grados_y_grupos_tras_confirmar(): void
    {
        $ruta = $this->plantillaLlena($this->renglonesDeEjemplo());

        $vista = $this->post(route('schools.teachers.import', $this->school), [
            'archivo' => new UploadedFile($ruta, 'docentes.xlsx', null, null, true),
        ]);
        $vista->assertOk()->assertSee('Revisa antes de guardar')->assertSee('Química');
        $this->assertSame(0, Teacher::count(), 'La vista previa no debe guardar nada.');

        $this->post(route('schools.teachers.import-confirm', $this->school), [
            'token' => $vista->viewData('token'), 'modo' => 'solo_nuevos',
        ])->assertRedirect(route('schools.teachers.index', $this->school));

        $this->assertSame(2, Teacher::count());
        $laura = Teacher::where('email', 'laura@colegio.com')->first();
        $this->assertSame(6, $laura->assignments()->count());
        $this->assertSame('1°A, 1°B, 2°, 2°A, 3°A, 3°B', $laura->grade);
        $this->assertSame('ECA', $laura->subject);
        $this->assertSame('laura@colegio.com', $laura->mee_username);
        $this->assertSame('ELT', Teacher::where('email', 'mario@colegio.com')->value('subject'));

        $this->get(route('schools.teachers.index', $this->school))
            ->assertOk()->assertSee('Química')->assertSee('laura@colegio.com')
            ->assertSee('Tarjetas')->assertSee('Docentes en tabla')->assertDontSee('Por clase');

        // En la tabla cada materia es un renglón con nivel, grado y grupos de las clases del docente
        $renglones = \App\Helpers\Clases::renglones(\App\Helpers\Clases::agrupar($laura->clases()));
        $quimica = collect($renglones)->firstWhere('materia', 'Química');
        $this->assertSame('Secundaria', $quimica['nivel']);
        $this->assertContains('3°A', $quimica['etiquetas']);
    }

    public function test_las_vistas_previas_sin_confirmar_se_borran_pasado_un_dia(): void
    {
        $disco = \Illuminate\Support\Facades\Storage::fake('local');
        $vieja = 'importaciones/docentes-11111111-1111-4111-8111-111111111111.json';
        $reciente = 'importaciones/22222222-2222-4222-8222-222222222222.json';
        $disco->put($vieja, json_encode(['school_id' => $this->school->id, 'docentes' => []]));
        $disco->put($reciente, '{}');
        touch($disco->path($vieja), time() - 2 * 86400);

        // Confirmar una vista previa de hace dos días ya no aplica nada
        $this->post(route('schools.teachers.import-confirm', $this->school), [
            'token' => '11111111-1111-4111-8111-111111111111', 'modo' => 'solo_nuevos',
        ])->assertRedirect(route('schools.teachers.index', $this->school))->assertSessionHas('error');
        $disco->assertMissing($vieja);
        $disco->assertExists($reciente);

        // Una carga nueva también limpia lo vencido y deja su propia vista previa
        touch($disco->path($reciente), time() - 2 * 86400);
        $vista = $this->post(route('schools.teachers.import', $this->school), [
            'archivo' => new UploadedFile($this->plantillaLlena($this->renglonesDeEjemplo()), 'docentes.xlsx', null, null, true),
        ])->assertOk();
        $disco->assertMissing($reciente);
        $disco->assertExists('importaciones/docentes-' . $vista->viewData('token') . '.json');
    }

    public function test_los_renglones_juntan_grados_con_los_mismos_grupos_y_conservan_cada_clase(): void
    {
        $clases = [
            ['level' => 'Secundaria', 'grade' => '1', 'group' => 'A', 'subject' => 'Español'],
            ['level' => 'Secundaria', 'grade' => '1', 'group' => 'B', 'subject' => 'Español'],
            ['level' => 'Secundaria', 'grade' => '2', 'group' => 'A', 'subject' => 'Español'],
            ['level' => 'Secundaria', 'grade' => '2', 'group' => 'B', 'subject' => 'Español'],
            ['level' => 'Secundaria', 'grade' => '3', 'group' => 'C', 'subject' => 'Español'],
            ['level' => 'Secundaria', 'grade' => '1', 'group' => 'A', 'subject' => 'Química'],
        ];
        $r = \App\Helpers\Clases::renglones(\App\Helpers\Clases::agrupar($clases));

        $this->assertCount(3, $r);   // 1° y 2° (A y B) · 3° (C) · Química
        $this->assertSame('1°, 2°', $r[0]['grado']);
        $this->assertSame(['A', 'B'], $r[0]['grupos']);
        $this->assertEqualsCanonicalizing(['1°A', '1°B', '2°A', '2°B'], $r[0]['etiquetas']);
        $this->assertTrue($r[1]['repiteMateria']);
        $this->assertFalse($r[0]['repiteNivel']);
        $this->assertTrue($r[2]['repiteNivel']);
    }

    public function test_reimportar_no_duplica_y_puede_agregar_o_reemplazar(): void
    {
        $servicio = new ImportacionDocentes();
        $primero = $servicio->leer($this->plantillaLlena($this->renglonesDeEjemplo()))['docentes'];
        $servicio->aplicar($this->school, $primero, 'solo_nuevos');

        $nuevo = $servicio->leer($this->plantillaLlena([
            ['Laura', 'Pérez', 'LAURA@colegio.com', 'Nueva', 'Secundaria', 'Biología', '1C'],
        ]))['docentes'];

        $servicio->aplicar($this->school, $nuevo, 'agregar');
        $laura = Teacher::where('email', 'LAURA@colegio.com')->first();
        $this->assertSame(2, Teacher::count());
        $this->assertSame(7, $laura->assignments()->count());
        $this->assertSame('Nueva', $laura->mee_password);

        $servicio->aplicar($this->school, $nuevo, 'reemplazar');
        $this->assertSame(1, $laura->assignments()->count());
    }

    public function test_sigue_leyendo_la_plantilla_anterior(): void
    {
        $libro = new Spreadsheet();
        $libro->getActiveSheet()->fromArray([
            ['Nombre', 'Apellidos', 'Email', 'Grado', 'Rol', 'Materia', 'Contraseña MEE'],
            ['Carlos', 'Ramírez', 'carlos@colegio.com', '2°', 'Coordinador Inglés,Docente', 'ELT', 'pass456'],
            ['Roles disponibles: Docente'],
        ]);

        $docentes = (new ImportacionDocentes())->leer($this->archivo($libro))['docentes'];

        $this->assertCount(1, $docentes);
        $this->assertSame('ELT', $docentes[0]['area']);
        $this->assertSame(['coord_ingles', 'docente'], $docentes[0]['roles']);
        $this->assertSame('2', $docentes[0]['clases'][0]['grade']);
        $this->assertSame('pass456', $docentes[0]['password']);
    }

    public function test_registrar_y_editar_con_bloques_de_clases(): void
    {
        $this->get(route('schools.teachers.create', $this->school))->assertOk()->assertSee('Clases que imparte');

        $this->post(route('schools.teachers.store', $this->school), [
            'name' => 'Eva', 'last_name' => 'Sol', 'subject' => 'auto',
            'bloques' => [
                ['level' => 'Primaria', 'subject' => 'Inglés', 'clases' => '5°A, 6°C'],
                ['level' => 'Secundaria', 'subject' => 'Historia', 'clases' => '2°'],
            ],
        ])->assertRedirect();

        $eva = Teacher::first();
        $this->assertSame(3, $eva->assignments()->count());
        $this->assertSame('ambos', $eva->subject);
        $this->get(route('teachers.edit', $eva))->assertOk()->assertSee('Historia');
    }

    public function test_docentes_capturados_antes_se_siguen_mostrando(): void
    {
        $this->school->teachers()->create(['name' => 'Vieja', 'last_name' => 'Captura', 'grade' => '4°B']);

        $this->get(route('schools.teachers.index', $this->school))->assertOk()->assertSee('4°B');
        $this->get(route('teachers.edit', Teacher::first()))->assertOk();
    }

    public function test_consulta_por_nombre_o_correo_devuelve_accesos_y_clases(): void
    {
        $servicio = new ImportacionDocentes();
        $servicio->aplicar($this->school, $servicio->leer($this->plantillaLlena($this->renglonesDeEjemplo()))['docentes'], 'solo_nuevos');
        $this->school->students()->create([
            'name' => 'Pepe', 'last_name' => 'Alumno', 'mee_username' => 'pepe@colegio.com',
            'mee_password' => 'abc', 'level' => 'Primaria', 'grade' => '5°A',
        ]);

        $docente = $this->getJson(route('alumnos-docentes.buscar', ['usuario' => 'Pérez Laura']))->assertOk()->json();
        $this->assertSame('Clave1', $docente[0]['contrasena']);
        $this->assertSame('Secundaria', $docente[0]['cred']['clases'][0]['nivel']);

        $this->getJson(route('alumnos-docentes.buscar', ['usuario' => 'mario@colegio']))->assertJsonCount(1);

        $alumno = $this->getJson(route('alumnos-docentes.buscar', ['usuario' => 'pepe', 'tipo' => 'alumnos']))->json();
        $this->assertSame('Mario López', $alumno[0]['docentes'][0]['nombre']);

        $this->getJson(route('alumnos-docentes.buscar', ['usuario' => '%%']))->assertJsonCount(0);
    }

    public function test_importa_direccion_y_coordinacion_solo_con_puesto_y_nivel(): void
    {
        $servicio = new ImportacionDocentes();
        $leido = $servicio->leer($this->plantillaLlena([
            ['Ana', 'Flores', 'ana@colegio.com', 'c1', '', '', '', '', 'Director General'],
            ['Elena', 'Ríos', 'elena@colegio.com', 'c2', 'Primaria, Secundaria', '', '', '', 'Coordinador Inglés'],
            ['Marta', 'Solís', 'marta@colegio.com', 'c3', '', '', '', '', 'Coordinador Primaria Baja'],
        ]));
        $servicio->aplicar($this->school, $leido['docentes'], 'solo_nuevos');

        $elena = Teacher::where('email', 'elena@colegio.com')->first();
        $this->assertSame(0, $elena->assignments()->count(), 'La coordinación no forma clases.');
        $this->assertSame(['Primaria', 'Secundaria'], $elena->roles()->first()->niveles());
        $this->assertSame('Primaria', Teacher::where('email', 'marta@colegio.com')->first()->roles()->first()->level);
        $this->assertNull(Teacher::where('email', 'ana@colegio.com')->first()->roles()->first()->level);

        $this->get(route('schools.teachers.index', $this->school))->assertOk()->assertSee('Coordinador Inglés');
    }

    public function test_registrar_un_director_de_nivel_desde_el_formulario(): void
    {
        $this->post(route('schools.teachers.store', $this->school), [
            'name' => 'Raúl', 'last_name' => 'Medina', 'subject' => 'auto',
            'roles' => ['director_nivel'], 'niveles' => ['director_nivel' => ['Secundaria']],
        ])->assertRedirect()->assertSessionHasNoErrors();

        $raul = Teacher::first();
        $this->assertSame(0, $raul->assignments()->count());
        $this->assertSame('Director de Nivel · Secundaria', $raul->roles()->first()->etiqueta());
        $this->get(route('teachers.edit', $raul))->assertOk()->assertSee('Tipo de usuario');
    }

    public function test_salones_con_nombre_propio_y_plantilla_del_colegio(): void
    {
        $servicio = new ImportacionDocentes();
        $leido = $servicio->leer($this->plantillaLlena([
            ['Paty', 'Núñez', 'paty@colegio.com', 'c1', 'Preescolar', 'Curricular', 'Salón Oruga, Clase Azul, 1° Verde'],
        ]));
        $servicio->aplicar($this->school, $leido['docentes'], 'solo_nuevos');
        $this->school->students()->create([
            'name' => 'Pepe', 'last_name' => 'Alumno', 'mee_username' => 'pepe', 'mee_password' => 'x',
            'level' => 'Primaria', 'grade' => 'Salón Delfines',
        ]);

        $this->assertSame(3, Teacher::first()->assignments()->count());

        $libro = (new PlantillaDocentes())->crear($this->school->fresh());
        $hoja = $libro->getSheetByName('Clases del colegio');
        $this->assertNotNull($hoja);
        $texto = json_encode($hoja->toArray(), JSON_UNESCAPED_UNICODE);
        $this->assertStringContainsString('Salón Oruga', $texto);
        $this->assertStringContainsString('Salón Delfines', $texto);
        $this->assertNotNull($libro->getSheetByName('Roles'));
        $this->assertSame([], $servicio->leer($this->archivo($libro))['docentes']);

        $this->get(route('teachers.template', ['colegio' => $this->school->id]))->assertOk();
        $this->get(route('schools.teachers.create', $this->school))->assertOk()->assertSee('Delfines', false);
    }

    public function test_autocompletado_distingue_colegios_y_busca_en_todos_los_registros(): void
    {
        $otro = School::create(['name' => 'Instituto Cumbres', 'status' => 'activo', 'consultant_id' => $this->school->consultant_id]);
        foreach (range(1, 60) as $i) {
            $this->school->students()->create(['name' => 'Ana', 'last_name' => sprintf('Lopez %02d', $i), 'mee_username' => "ana{$i}", 'mee_password' => 'secreta']);
        }
        $gemela = $otro->students()->create(['name' => 'Ana', 'last_name' => 'Zurita', 'mee_username' => 'ana.zurita', 'mee_password' => 'secreta', 'level' => 'Primaria', 'grade' => '2°B']);
        $otro->teachers()->create(['name' => 'Anabel', 'last_name' => 'Ruiz', 'email' => 'anabel@cumbres.com', 'mee_username' => 'anabel.mee', 'mee_password' => 'secreta']);

        $sugeridas = $this->getJson(route('alumnos-docentes.buscar', ['usuario' => 'ana', 'sugerir' => 1]))->assertOk();
        $this->assertCount(8, $sugeridas->json());
        $this->assertStringNotContainsString('secreta', $sugeridas->getContent(), 'Las sugerencias no llevan contraseñas.');
        $this->assertSame('anabel@cumbres.com', collect($sugeridas->json())->firstWhere('tipo', 'Docente')['correo']);

        // El nombre del colegio ayuda a distinguir homónimos
        $porColegio = $this->getJson(route('alumnos-docentes.buscar', ['usuario' => 'ana cumbres', 'sugerir' => 1]))->json();
        $this->assertEqualsCanonicalizing(["alumno-{$gemela->id}", 'docente-' . Teacher::first()->id], array_column($porColegio, 'clave'));

        // El último registro también se encuentra, y la búsqueda completa avisa cuántos hay
        $this->getJson(route('alumnos-docentes.buscar', ['usuario' => 'Lopez 60']))->assertJsonCount(1);
        $this->getJson(route('alumnos-docentes.buscar', ['usuario' => 'ana']))->assertHeader('X-Total', '62')->assertJsonCount(21);
        $this->getJson(route('alumnos-docentes.buscar', ['usuario' => 'ana', 'limite' => 100]))->assertJsonCount(62);

        $this->getJson(route('alumnos-docentes.buscar', ['persona' => "alumno-{$gemela->id}"]))
            ->assertJsonCount(1)->assertJsonPath('0.school_name', 'Instituto Cumbres')->assertJsonPath('0.contrasena', 'secreta');

        // En el panel de alumnos del colegio se busca en todas las páginas, no solo en la visible
        $this->get(route('schools.students.index', ['school' => $this->school, 'q' => 'ana60']))->assertOk()->assertSee('Lopez 60');
    }

    public function test_paneles_muestran_las_clases_formadas(): void
    {
        $this->school->students()->create([
            'name' => 'Pepe', 'last_name' => 'Alumno', 'mee_username' => 'pepe@colegio.com',
            'mee_password' => 'abc', 'level' => 'Primaria', 'grade' => '5°A',
        ]);
        $this->school->students()->create([
            'name' => 'Lola', 'last_name' => 'Otra', 'mee_username' => 'lola@colegio.com',
            'mee_password' => 'abc', 'level' => 'Primaria', 'grade' => '6°B',
        ]);

        $this->get(route('alumnos-docentes.index'))->assertOk()->assertSee('Colegio A')->assertSee('Clases formadas');
        $this->get(route('alumnos-docentes.colegio', $this->school))->assertOk()->assertSee('5°A')->assertSee('Sin docente asignado');
        $this->get(route('alumnos-docentes.exportar'))->assertOk();

        $clave = base64_encode(json_encode(['Primaria', '5°A']));
        $this->get(route('schools.students.index', ['school' => $this->school, 'clase' => $clave]))
            ->assertOk()->assertSee('Clases formadas')->assertSee('pepe@colegio.com')->assertDontSee('lola@colegio.com');
    }

    public function test_formularios_limitan_niveles_al_colegio_y_carga_avisa_datos_inusuales(): void
    {
        $primaria = \App\Models\Level::firstOrCreate(['name' => 'Primaria']);
        \App\Models\Level::firstOrCreate(['name' => 'Secundaria']);
        \App\Models\SchoolLevel::create([
            'school_id' => $this->school->id,
            'level_id'  => $primaria->id,
        ]);

        // 1. Crear docente solo ofrece Primaria (en clases y en panel de dirección/coordinación)
        $htmlCreate = $this->get(route('schools.teachers.create', $this->school))->assertOk()->getContent();
        $this->assertStringContainsString('const NIVELES = ["Primaria"]', $htmlCreate);
        $this->assertStringNotContainsString('value="Secundaria"', $htmlCreate);

        // 2. Editar docente también limita a Primaria (conservando si ya tenía otro nivel previo)
        $docente = $this->school->teachers()->create([
            'name' => 'Sofía', 'last_name' => 'Ruiz', 'email' => 'sofia@colegio.mx', 'subject' => 'ELT',
        ]);
        $htmlEdit = $this->get(route('teachers.edit', $docente))->assertOk()->getContent();
        $this->assertStringContainsString('const NIVELES = ["Primaria"]', $htmlEdit);
        $this->assertStringNotContainsString('value="Secundaria"', $htmlEdit);

        // 3. Carga masiva NO bloquea niveles/materias/grados fuera de lo común, pero avisa y pide confirmación
        $libro = (new PlantillaDocentes())->crear($this->school);
        $hoja = $libro->getSheetByName('Docentes');
        $f = PlantillaDocentes::PRIMERA_FILA;
        $hoja->fromArray(['Carlos', 'Nieto', 'carlos@colegio.mx', 'Pass1!', 'Secundaria', 'Robótica Avanzada', '1°A'], null, "A{$f}");
        $hoja->fromArray(['', '', '', '', 'Primaria', 'Curricular', '7°A'], null, 'A' . ($f + 1));

        $ruta = $this->archivo($libro);
        $upload = new UploadedFile($ruta, 'docentes.xlsx', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', null, true);

        $preview = $this->post(route('schools.teachers.import', $this->school), ['archivo' => $upload])
            ->assertOk()
            ->assertViewIs('teachers.import-preview')
            ->assertSee('no tiene asignados: Secundaria')
            ->assertSee('Robótica Avanzada')
            ->assertSee('Primaria 7°')
            ->assertSee('confirmar_avisos');

        // Confirmando la vista previa sí permite importar sin bloquear
        $token = $preview->viewData('token');
        $this->post(route('schools.teachers.import-confirm', $this->school), [
            'token' => $token,
            'modo'  => 'solo_nuevos',
            'confirmar_avisos' => '1',
        ])->assertRedirect(route('schools.teachers.index', $this->school));

        $this->assertDatabaseHas('teachers', ['email' => 'carlos@colegio.mx', 'school_id' => $this->school->id]);
    }

    public function test_teacher_list_is_paginated_and_filters_search_all_teachers(): void
    {
        for ($i = 1; $i <= 60; $i++) {
            $t = $this->school->teachers()->create(['name' => sprintf('Docente%02d', $i), 'last_name' => 'Prueba']);
            $t->agregarRol('docente');
            $t->guardarClases([['level' => 'Primaria', 'grade' => '1°', 'group' => 'A', 'subject' => $i === 57 ? 'Inglés' : 'Curricular']]);
        }

        // Primera página: 50 de 60; el docente 55 no se dibuja hasta la página 2
        $this->get(route('schools.teachers.index', $this->school))->assertOk()
            ->assertSee('Mostrando 1–50 de 60 docentes')->assertSee('Docente01')->assertDontSee('Docente55');
        $this->get(route('schools.teachers.index', [$this->school, 'page' => 2]))->assertOk()
            ->assertSee('Mostrando 51–60 de 60 docentes')->assertSee('Docente55')->assertDontSee('Docente01');

        // Los filtros buscan entre todos (no solo en la página visible)
        $this->get(route('schools.teachers.index', [$this->school, 'q' => 'docente58']))->assertOk()
            ->assertSee('Docente58')->assertDontSee('Docente01');
        $this->get(route('schools.teachers.index', [$this->school, 'materia' => 'Inglés']))->assertOk()
            ->assertSee('Docente57')->assertDontSee('Docente56');
        $this->get(route('schools.teachers.index', [$this->school, 'q' => 'nadie']))->assertOk()
            ->assertSee('Ningún docente coincide con los filtros');
    }
}
