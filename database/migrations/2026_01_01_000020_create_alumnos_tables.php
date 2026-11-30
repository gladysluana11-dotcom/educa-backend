<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Alumnos, apoderados y matrículas.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('alumnos', function (Blueprint $table) {
            $table->id();
            $table->string('codigo', 20)->nullable()->unique();
            $table->string('dni', 8)->unique();
            $table->string('nombres', 80);
            $table->string('apellidos', 80);
            $table->date('fecha_nacimiento');
            $table->enum('sexo', ['M', 'F']);
            $table->string('direccion', 200)->nullable();
            $table->string('telefono', 15)->nullable();
            $table->enum('estado', ['activo', 'retirado', 'egresado', 'inactivo'])->default('activo');
            $table->timestamps();
            $table->index(['apellidos', 'nombres']);
        });

        Schema::create('apoderados', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->unique()->constrained('users')->nullOnDelete();
            $table->string('dni', 8)->unique();
            $table->string('nombres', 80);
            $table->string('apellidos', 80);
            $table->string('telefono', 15);
            $table->string('email', 150)->nullable();
            $table->string('direccion', 200)->nullable();
            $table->string('ocupacion', 80)->nullable();
            $table->timestamps();
        });

        Schema::create('alumno_apoderado', function (Blueprint $table) {
            $table->foreignId('alumno_id')->constrained('alumnos')->cascadeOnDelete();
            $table->foreignId('apoderado_id')->constrained('apoderados')->cascadeOnDelete();
            $table->string('parentesco', 30);
            $table->boolean('es_responsable_pago')->default(false);
            $table->primary(['alumno_id', 'apoderado_id']);
        });

        Schema::create('matriculas', function (Blueprint $table) {
            $table->id();
            $table->string('codigo', 20)->nullable()->unique();
            $table->foreignId('alumno_id')->constrained('alumnos');
            $table->foreignId('anio_escolar_id')->constrained('anios_escolares');
            $table->foreignId('seccion_id')->constrained('secciones');
            $table->foreignId('user_id')->constrained('users');
            $table->date('fecha');
            $table->enum('tipo', ['nueva', 'ratificacion', 'traslado'])->default('nueva');
            $table->enum('estado', ['pre_matricula', 'confirmada', 'retirada', 'anulada'])->default('pre_matricula');
            $table->string('observacion', 255)->nullable();
            $table->timestamps();
            $table->index(['anio_escolar_id', 'estado']);
            $table->index(['alumno_id', 'anio_escolar_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('matriculas');
        Schema::dropIfExists('alumno_apoderado');
        Schema::dropIfExists('apoderados');
        Schema::dropIfExists('alumnos');
    }
};
