<?php

namespace Tests\Feature;

use App\Models\Consultant;
use App\Models\School;
use App\Models\SchoolConsultant;
use App\Models\SsaCapacitacion;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/** Calendario SSA: la página abre con capacitaciones registradas y con roles sin colegios. */
class SsaCalendarioTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        foreach (['admin', 'consultor_eca', 'coordinador'] as $rol) {
            Role::firstOrCreate(['name' => $rol]);
        }
    }

    private function usuario(string $rol): User
    {
        $user = User::factory()->create();
        $user->assignRole($rol);

        return $user;
    }

    public function test_page_opens_with_trainings_in_every_state(): void
    {
        // En SQLite la columna tipo conserva el enum viejo (la migración eca/elt solo corre en MySQL)
        if (\DB::getDriverName() === 'sqlite') {
            \DB::statement('PRAGMA ignore_check_constraints = ON');
        }
        $school = School::create(['name' => 'Colegio SSA', 'status' => 'activo']);
        $admin = $this->usuario('admin');
        foreach ([
            [-3, 'pendiente'], [0, 'confirmado'], [1, 'pendiente'], [10, 'confirmado'], [-1, 'realizado'], [2, 'cancelado'],
        ] as $i => [$dias, $estatus]) {
            SsaCapacitacion::create([
                'school_id' => $school->id, 'user_id' => $admin->id, 'fecha' => today()->addDays($dias),
                'hora' => '10:00', 'tipo' => $i % 2 ? 'elt' : 'eca', 'estatus' => $estatus,
            ]);
        }

        // Antes del arreglo tronaba (500): la vista usaba ssaChipData antes de definirla
        $this->actingAs($admin)->get(route('ssa.index'))->assertOk()
            ->assertSee('Colegio SSA')->assertSee('vencida')->assertSee('Hoy')->assertSee('mañana');
    }

    public function test_page_opens_for_users_without_schools(): void
    {
        // Consultor ECA sin colegios asignados y sin perfil de consultor
        $this->actingAs($this->usuario('consultor_eca'))->get(route('ssa.index'))->assertOk();

        $eca = $this->usuario('consultor_eca');
        Consultant::create(['user_id' => $eca->id]);
        $this->actingAs($eca)->get(route('ssa.index'))->assertOk();
    }

    public function test_eca_sees_only_assigned_schools(): void
    {
        $eca = $this->usuario('consultor_eca');
        $consultor = Consultant::create(['user_id' => $eca->id]);
        $propio = School::create(['name' => 'Colegio ECA propio', 'status' => 'activo']);
        School::create(['name' => 'Colegio ECA ajeno', 'status' => 'activo']);
        SchoolConsultant::create(['school_id' => $propio->id, 'consultant_id' => $consultor->id, 'role' => 'eca']);

        $this->actingAs($eca)->get(route('ssa.index'))->assertOk()
            ->assertSee('Colegio ECA propio')->assertDontSee('Colegio ECA ajeno');
    }
}
