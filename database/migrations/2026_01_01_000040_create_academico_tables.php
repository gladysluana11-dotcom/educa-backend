<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Asistencia de alumnos y docentes; avance de unidades didácticas.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('asistencias_alumno', function (Blueprint $table) {
            $table->id();
            $table->foreignId('matricula_id')->constrained('matriculas');
            $table->date('fecha');
            $table->enum('estado', ['presente', 'tarde', 'falta', 'justificada']);
            $table->string('observacion', 200)->nullable();
            $table->foreignId('user_id')->constrained('users');
            $table->timestamps();
            $table->unique(['matricula_id', 'fecha']);
            $table->index('fecha');
        });

        Schema::create('asistencias_docente', function (Blueprint $table) {
            $table->id();
            $table->foreignId('docente_id')->constrained('docentes');
            $table->date('fecha');
            $table->time('hora_entrada')->nullable();
            $table->time('hora_salida')->nullable();
            $table->enum('estado', ['puntual', 'tardanza', 'falta', 'justificada']);
            $table->enum('origen', ['web', 'movil'])->default('web');
            $table->string('observacion', 200)->nullable();
            $table->timestamps();
            $table->unique(['docente_id', 'fecha']);
        });

        Schema::create('unidades_didacticas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('asignacion_id')->constrained('asignaciones')->cascadeOnDelete();
            $table->unsignedTinyInteger('numero');
            $table->string('titulo', 150);
            $table->date('fecha_inicio');
            $table->date('fecha_fin');
            $table->decimal('porcentaje_avance', 5, 2)->default(0);
            $table->enum('estado', ['pendiente', 'en_proceso', 'culminada'])->default('pendiente');
            $table->timestamps();
            $table->unique(['asignacion_id', 'numero']);
        });

        Schema::create('avances_unidad', function (Blueprint $table) {
            $table->id();
            $table->foreignId('unidad_id')->constrained('unidades_didacticas')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users');
            $table->date('fecha');
            $table->decimal('porcentaje', 5, 2);
            $table->text('actividades');
            $table->string('observaciones', 255)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('avances_unidad');
        Schema::dropIfExists('unidades_didacticas');
        Schema::dropIfExists('asistencias_docente');
        Schema::dropIfExists('asistencias_alumno');
    }
};
