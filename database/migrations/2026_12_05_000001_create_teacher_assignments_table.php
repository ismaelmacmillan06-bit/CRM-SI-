<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Clases que imparte cada docente: un renglón por nivel + grado + grupo + materia.
     * Solo agrega una tabla; los datos que ya existen en `teachers` no se tocan.
     */
    public function up(): void
    {
        Schema::create('teacher_assignments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('teacher_id')->constrained()->onDelete('cascade');
            $table->string('level', 100)->default('');
            $table->string('grade', 20)->default('');
            $table->string('group_name', 50)->default('');
            $table->string('subject', 120)->default('');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('teacher_assignments');
    }
};
