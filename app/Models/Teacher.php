<?php

namespace App\Models;

use App\Helpers\Clases;
use App\Helpers\Niveles;
use Illuminate\Database\Eloquent\Model;

class Teacher extends Model
{
    protected $fillable = [
        'school_id', 'name', 'last_name', 'email',
        'grade', 'subject', 'mee_username', 'mee_password',
    ];

    const ROLES = [
        'docente'             => 'Docente',
        'director_general'    => 'Director General',
        'director'            => 'Director',
        'director_nivel'      => 'Director de Nivel',
        'subdirector'         => 'Subdirector',
        'coordinador'         => 'Coordinador',
        'coord_academico'     => 'Coordinador Académico',
        'coord_espanol'       => 'Coordinador Español',
        'coord_ingles'        => 'Coordinador Inglés',
        'coord_primaria_baja' => 'Coordinador Primaria Baja',
        'coord_primaria_alta' => 'Coordinador Primaria Alta',
        'dueno'               => 'Dueño',
        'admin_mee'           => 'Administrador MEE',
    ];

    const ROLE_BADGES = [
        'docente'             => 'badge-gray',
        'director_general'    => 'badge-info',
        'director'            => 'badge-info',
        'director_nivel'      => 'badge-warning',
        'subdirector'         => 'badge-warning',
        'coordinador'         => 'badge-success',
        'coord_academico'     => 'badge-success',
        'coord_espanol'       => 'badge-info',
        'coord_ingles'        => 'badge-success',
        'coord_primaria_baja' => 'badge-success',
        'coord_primaria_alta' => 'badge-success',
        'dueno'               => 'badge-danger',
        'admin_mee'           => 'badge-warning',
    ];

    /** Puestos en los que hay que decir de qué nivel(es) son. */
    const ROLES_CON_NIVEL = [
        'director', 'director_nivel', 'subdirector', 'coordinador',
        'coord_academico', 'coord_espanol', 'coord_ingles',
    ];

    /** Puestos cuyo nivel ya va implícito en el nombre. */
    const NIVEL_FIJO = [
        'coord_primaria_baja' => 'Primaria',
        'coord_primaria_alta' => 'Primaria',
    ];

    /** Los que cuentan como dirección en el tablero y los reportes. */
    const ROLES_DIRECTIVOS = ['director_general', 'director', 'director_nivel'];

    const ROLE_AYUDA = [
        'docente'             => 'Da clases. Lleva nivel, materia, grados y grupos.',
        'director_general'    => 'Dirige todo el colegio. No necesita nivel ni grupos.',
        'director'            => 'Director(a) de uno o varios niveles.',
        'director_nivel'      => 'Dirección de un nivel (Preescolar, Primaria, Secundaria...).',
        'subdirector'         => 'Subdirección de uno o varios niveles.',
        'coordinador'         => 'Coordinación general de un nivel.',
        'coord_academico'     => 'Coordinación académica de un nivel.',
        'coord_espanol'       => 'Coordinación de Español / Curricular.',
        'coord_ingles'        => 'Coordinación de Inglés.',
        'coord_primaria_baja' => 'Coordinación de 1° a 3° de primaria (el nivel ya va incluido).',
        'coord_primaria_alta' => 'Coordinación de 4° a 6° de primaria (el nivel ya va incluido).',
        'dueno'               => 'Dueño o representante del colegio.',
        'admin_mee'           => 'Administra las cuentas MEE del colegio.',
    ];

    /**
     * Agrega un puesto (o le suma niveles si ya lo tenía).
     *
     * @param array<int,string> $niveles
     */
    public function agregarRol(string $rol, array $niveles = []): void
    {
        if (!array_key_exists($rol, self::ROLES)) {
            return;
        }
        $registro = $this->roles()->firstOrCreate(['role' => $rol]);

        if (isset(self::NIVEL_FIJO[$rol])) {
            $niveles = [self::NIVEL_FIJO[$rol]];
        } elseif (in_array($rol, self::ROLES_CON_NIVEL, true)) {
            $niveles = array_merge($registro->niveles(), $niveles);
        } else {
            $niveles = [];
        }
        $niveles = collect($niveles)->map(fn ($n) => Clases::nivel($n))->filter()->unique()
            ->sortBy(fn ($n) => Clases::ordenNivel($n))->values()->all();

        $registro->update(['level' => $niveles ? mb_substr(implode(', ', $niveles), 0, 250) : null]);
        $this->unsetRelation('roles');
    }

    /** Reemplaza los puestos. $niveles = [rol => [nivel, ...]] */
    public function guardarRoles(array $roles, array $niveles = []): void
    {
        $this->roles()->delete();
        foreach ($roles ?: ['docente'] as $rol) {
            $this->agregarRol((string) $rol, array_values((array) ($niveles[$rol] ?? [])));
        }
    }

    /** Puestos de dirección o coordinación: [['rol', 'puesto', 'niveles' => [...]]] */
    public function puestos(): array
    {
        return $this->roles->where('role', '!=', 'docente')->map(fn ($r) => [
            'rol'     => $r->role,
            'puesto'  => self::ROLES[$r->role] ?? $r->role,
            'niveles' => $r->niveles(),
        ])->values()->all();
    }
    public function school()
    {
        return $this->belongsTo(School::class);
    }

    public function roles()
    {
        return $this->hasMany(TeacherRole::class);
    }

    public function books()
    {
        return $this->hasMany(TeacherBook::class);
    }

    public function assignments()
    {
        return $this->hasMany(TeacherAssignment::class);
    }

    /**
     * Clases que imparte (nivel, grado, grupo, materia). Los docentes capturados
     * antes de existir la tabla de asignaciones se interpretan desde su campo "grado".
     */
    public function clases(): array
    {
        if ($this->assignments->isNotEmpty()) {
            return Clases::ordenar($this->assignments->map(fn ($a) => [
                'level'   => (string) $a->level,
                'grade'   => (string) $a->grade,
                'group'   => (string) $a->group_name,
                'subject' => (string) $a->subject,
            ])->all());
        }

        $leido = Clases::parsear($this->grade);
        $nivel = $leido['nivel'] ?? '';
        $clases = array_map(
            fn ($c) => ['level' => $nivel, 'grade' => $c['grade'], 'group' => $c['group'], 'subject' => ''],
            $leido['clases']
        );
        if ($clases === [] && $nivel !== '') {
            $clases[] = ['level' => $nivel, 'grade' => '', 'group' => '', 'subject' => ''];
        }

        return Clases::ordenar($clases);
    }

    /**
     * Reemplaza las clases del docente y deja en "grado" un resumen, que es lo que
     * siguen leyendo los reportes y exportaciones.
     */
    public function guardarClases(array $clases): void
    {
        $clases = Clases::unicas(array_map(function ($c) {
            // Un directivo con solo el nivel (sin grupos ni materia) se deja tal cual
            if (($c['grade'] ?? '') !== '' || ($c['group'] ?? '') !== '' || ($c['subject'] ?? '') !== '') {
                $c['subject'] = Clases::materiaPara($c['level'] ?? '', $c['subject'] ?? '');
            }

            return $c;
        }, $clases));

        $this->assignments()->delete();
        foreach ($clases as $c) {
            $this->assignments()->create([
                'level'      => $c['level'],
                'grade'      => $c['grade'],
                'group_name' => $c['group'],
                'subject'    => $c['subject'],
            ]);
        }
        $this->unsetRelation('assignments');

        $resumen = Clases::resumen($clases) ?: implode(', ', array_unique(array_filter(array_column($clases, 'level'))));
        $this->update(['grade' => $resumen !== '' ? mb_strimwidth($resumen, 0, 250, '…') : null]);
    }

    /** Área (ECA / ELT) que corresponde a las materias capturadas. */
    public static function areaDesdeMaterias(array $materias): string
    {
        $eca = $elt = false;
        foreach ($materias as $materia) {
            $m = Niveles::normalizar($materia);
            if ($m === '' || $m === 'general') {
                continue;
            }
            if (str_contains($m, 'ingles') || str_contains($m, 'english') || $m === 'elt') {
                $elt = true;
            } else {
                $eca = true;
            }
        }

        return match (true) {
            $eca && $elt => 'ambos',
            $elt         => 'ELT',
            $eca         => 'ECA',
            default      => 'ninguno',
        };
    }

    /** Datos que usan los botones de "copiar credenciales". */
    public function datosCredenciales(?string $colegio = null): array
    {
        return [
            'tipo'       => 'Docente',
            'nombre'     => trim($this->name . ' ' . $this->last_name),
            // El acceso es el usuario MEE; el correo solo es un dato informativo
            'usuario'    => (string) $this->mee_username,
            'correo'     => (string) $this->email,
            'contrasena' => (string) $this->mee_password,
            'colegio'    => (string) ($colegio ?? $this->school?->name),
            'clases'     => Clases::agrupar($this->clases()),
            'puestos'    => $this->roles->where('role', '!=', 'docente')->map->etiqueta()->values()->all(),
        ];
    }
}
