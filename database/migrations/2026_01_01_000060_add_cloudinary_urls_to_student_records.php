<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('alumnos', function (Blueprint $table) {
            $table->text('foto_url')->nullable();
        });

        Schema::table('pagos', function (Blueprint $table) {
            $table->text('comprobante_url')->nullable();
        });

        Schema::table('matriculas', function (Blueprint $table) {
            $table->text('documento_url')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('matriculas', function (Blueprint $table) {
            $table->dropColumn('documento_url');
        });

        Schema::table('pagos', function (Blueprint $table) {
            $table->dropColumn('comprobante_url');
        });

        Schema::table('alumnos', function (Blueprint $table) {
            $table->dropColumn('foto_url');
        });
    }
};
