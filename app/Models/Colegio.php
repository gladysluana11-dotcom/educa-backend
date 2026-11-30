<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Colegio extends Model
{
    protected $table = 'colegio';

    protected $fillable = [
        'nombre', 'ruc', 'codigo_modular', 'direccion', 'distrito', 'telefono', 'email',
        'director', 'lema', 'mision', 'vision', 'hora_ingreso_docente', 'tolerancia_minutos',
    ];

    /** Devuelve el único registro de configuración institucional. */
    public static function actual(): self
    {
        return static::query()->firstOrCreate([], ['nombre' => 'Colegio Salesian Innova']);
    }
}
