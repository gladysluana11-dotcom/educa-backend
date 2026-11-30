<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Comunicados, página web pública y auditoría.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('comunicados', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users');
            $table->string('titulo', 150);
            $table->text('contenido');
            $table->enum('dirigido_a', ['todos', 'publico', 'apoderados', 'docentes'])->default('todos');
            $table->boolean('publicado')->default(false);
            $table->dateTime('fecha_publicacion')->nullable();
            $table->timestamps();
            $table->index(['publicado', 'dirigido_a']);
        });

        Schema::create('mensajes_contacto', function (Blueprint $table) {
            $table->id();
            $table->string('nombre', 120);
            $table->string('email', 150);
            $table->string('telefono', 15)->nullable();
            $table->string('asunto', 150);
            $table->text('mensaje');
            $table->boolean('leido')->default(false);
            $table->timestamps();
        });

        Schema::create('solicitudes_admision', function (Blueprint $table) {
            $table->id();
            $table->string('apoderado_nombre', 120);
            $table->string('apoderado_dni', 8);
            $table->string('telefono', 15);
            $table->string('email', 150)->nullable();
            $table->string('alumno_nombre', 120);
            $table->date('alumno_fecha_nacimiento');
            $table->foreignId('nivel_id')->constrained('niveles');
            $table->string('grado_interes', 40);
            $table->enum('estado', ['nueva', 'contactada', 'aceptada', 'rechazada'])->default('nueva');
            $table->timestamps();
        });

        Schema::create('auditorias', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('accion', 40);
            $table->string('modulo', 40);
            $table->string('entidad', 40)->nullable();
            $table->unsignedBigInteger('entidad_id')->nullable();
            $table->text('detalle')->nullable();
            $table->string('ip', 45)->nullable();
            $table->timestamp('created_at')->useCurrent();
            $table->index(['modulo', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('auditorias');
        Schema::dropIfExists('solicitudes_admision');
        Schema::dropIfExists('mensajes_contacto');
        Schema::dropIfExists('comunicados');
    }
};
