<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Estructura institucional y académica.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('colegio', function (Blueprint $table) {
            $table->id();
            $table->string('nombre', 150);
            $table->string('ruc', 11)->nullable();
            $table->string('codigo_modular', 20)->nullable();
            $table->string('direccion', 200)->nullable();
            $table->string('distrito', 80)->nullable();
            $table->string('telefono', 20)->nullable();
            $table->string('email', 150)->nullable();
            $table->string('director', 150)->nullable();
            $table->string('lema', 200)->nullable();
            $table->text('mision')->nullable();
            $table->text('vision')->nullable();
            $table->time('hora_ingreso_docente')->default('07:30:00');
            $table->unsignedSmallInteger('tolerancia_minutos')->default(10);
            $table->timestamps();
        });

        Schema::create('anios_escolares', function (Blueprint $table) {
            $table->id();
            $table->unsignedSmallInteger('anio')->unique();
            $table->date('fecha_inicio');
            $table->date('fecha_fin');
            $table->enum('estado', ['planificado', 'activo', 'cerrado'])->default('planificado');
            $table->timestamps();
        });

        Schema::create('niveles', function (Blueprint $table) {
            $table->id();
            $table->string('nombre', 30)->unique();
            $table->unsignedTinyInteger('orden')->default(1);
            $table->timestamps();
        });

        Schema::create('grados', function (Blueprint $table) {
            $table->id();
            $table->foreignId('nivel_id')->constrained('niveles');
            $table->string('nombre', 40);
            $table->unsignedTinyInteger('orden')->default(1);
            $table->timestamps();
            $table->unique(['nivel_id', 'nombre']);
        });

        Schema::create('secciones', function (Blueprint $table) {
            $table->id();
            $table->foreignId('grado_id')->constrained('grados');
            $table->foreignId('anio_escolar_id')->constrained('anios_escolares');
            $table->string('nombre', 5);
            $table->unsignedSmallInteger('vacantes')->default(30);
            $table->enum('turno', ['manana', 'tarde'])->default('manana');
            $table->timestamps();
            $table->unique(['grado_id', 'anio_escolar_id', 'nombre']);
        });

        Schema::create('docentes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->unique()->constrained('users')->nullOnDelete();
            $table->string('dni', 8)->unique();
            $table->string('nombres', 80);
            $table->string('apellidos', 80);
            $table->string('especialidad', 100)->nullable();
            $table->string('telefono', 15)->nullable();
            $table->string('email', 150)->nullable();
            $table->enum('estado', ['activo', 'inactivo'])->default('activo');
            $table->timestamps();
        });

        Schema::create('cursos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('nivel_id')->constrained('niveles');
            $table->string('nombre', 80);
            $table->unsignedTinyInteger('horas_semanales')->default(2);
            $table->timestamps();
            $table->unique(['nivel_id', 'nombre']);
        });

        Schema::create('asignaciones', function (Blueprint $table) {
            $table->id();
            $table->foreignId('docente_id')->constrained('docentes');
            $table->foreignId('curso_id')->constrained('cursos');
            $table->foreignId('seccion_id')->constrained('secciones');
            $table->timestamps();
            $table->unique(['curso_id', 'seccion_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('asignaciones');
        Schema::dropIfExists('cursos');
        Schema::dropIfExists('docentes');
        Schema::dropIfExists('secciones');
        Schema::dropIfExists('grados');
        Schema::dropIfExists('niveles');
        Schema::dropIfExists('anios_escolares');
        Schema::dropIfExists('colegio');
    }
};
