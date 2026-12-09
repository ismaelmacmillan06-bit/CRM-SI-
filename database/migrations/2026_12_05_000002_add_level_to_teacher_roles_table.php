<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Nivel (o niveles) que dirige o coordina cada puesto. Solo agrega una columna. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('teacher_roles', function (Blueprint $table) {
            $table->string('level')->nullable()->after('role');
        });
    }

    public function down(): void
    {
        Schema::table('teacher_roles', function (Blueprint $table) {
            $table->dropColumn('level');
        });
    }
};
