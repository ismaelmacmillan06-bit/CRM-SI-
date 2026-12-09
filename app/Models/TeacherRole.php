<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TeacherRole extends Model
{
    protected $fillable = ['teacher_id', 'role', 'level'];

    public function teacher()
    {
        return $this->belongsTo(Teacher::class);
    }

    /** @return array<int,string> niveles que dirige o coordina */
    public function niveles(): array
    {
        return array_values(array_filter(array_map('trim', explode(',', (string) $this->level))));
    }

    /** "Director de Nivel · Primaria" */
    public function etiqueta(): string
    {
        $nombre = Teacher::ROLES[$this->role] ?? $this->role;

        return $this->level && !isset(Teacher::NIVEL_FIJO[$this->role]) ? $nombre . ' · ' . $this->level : $nombre;
    }
}
