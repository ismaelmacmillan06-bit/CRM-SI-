<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TeacherAssignment extends Model
{
    protected $fillable = ['teacher_id', 'level', 'grade', 'group_name', 'subject'];

    public function teacher()
    {
        return $this->belongsTo(Teacher::class);
    }
}
