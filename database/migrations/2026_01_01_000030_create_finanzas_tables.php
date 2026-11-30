<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Pensiones, cuotas y pagos. Los importes usan DECIMAL(10,2).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('conceptos_pago', function (Blueprint $table) {
            $table->id();
            $table->string('nombre', 80)->unique();
            $table->enum('tipo', ['matricula', 'pension', 'otro'])->default('otro');
            $table->string('descripcion', 200)->nullable();
            $table->boolean('activo')->default(true);
            $table->timestamps();
        });

        Schema::create('tarifas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('anio_escolar_id')->constrained('anios_escolares');
            $table->foreignId('nivel_id')->constrained('niveles');
            $table->foreignId('concepto_id')->constrained('conceptos_pago');
            $table->decimal('monto', 10, 2);
            $table->unsignedTinyInteger('numero_cuotas')->default(1);
            $table->unsignedTinyInteger('mes_inicio')->default(3);
            $table->unsignedTinyInteger('dia_vencimiento')->default(30);
            $table->timestamps();
            $table->unique(['anio_escolar_id', 'nivel_id', 'concepto_id']);
        });

        Schema::create('cuotas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('matricula_id')->constrained('matriculas');
            $table->foreignId('concepto_id')->constrained('conceptos_pago');
            $table->string('descripcion', 120);
            $table->unsignedTinyInteger('periodo')->nullable();
            $table->decimal('monto', 10, 2);
            $table->decimal('descuento', 10, 2)->default(0);
            $table->decimal('monto_pagado', 10, 2)->default(0);
            $table->date('fecha_vencimiento');
            $table->enum('estado', ['pendiente', 'parcial', 'pagada', 'anulada'])->default('pendiente');
            $table->string('motivo_descuento', 200)->nullable();
            $table->timestamps();
            $table->index(['estado', 'fecha_vencimiento']);
        });

        Schema::create('pagos', function (Blueprint $table) {
            $table->id();
            $table->string('numero_recibo', 20)->nullable()->unique();
            $table->foreignId('alumno_id')->constrained('alumnos');
            $table->foreignId('user_id')->constrained('users');
            $table->date('fecha');
            $table->decimal('monto_total', 10, 2);
            $table->enum('medio', ['efectivo', 'transferencia', 'deposito', 'yape', 'plin', 'tarjeta']);
            $table->string('numero_operacion', 50)->nullable();
            $table->string('observacion', 255)->nullable();
            $table->enum('estado', ['registrado', 'anulado'])->default('registrado');
            $table->string('motivo_anulacion', 255)->nullable();
            $table->foreignId('anulado_por')->nullable()->constrained('users');
            $table->dateTime('anulado_en')->nullable();
            $table->timestamps();
            $table->index(['fecha', 'estado']);
        });

        Schema::create('detalle_pagos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pago_id')->constrained('pagos')->cascadeOnDelete();
            $table->foreignId('cuota_id')->constrained('cuotas');
            $table->decimal('monto_aplicado', 10, 2);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('detalle_pagos');
        Schema::dropIfExists('pagos');
        Schema::dropIfExists('cuotas');
        Schema::dropIfExists('tarifas');
        Schema::dropIfExists('conceptos_pago');
    }
};
