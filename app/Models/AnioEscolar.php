<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AnioEscolar extends Model
{
    protected $table = 'anios_escolares';

    protected $fillable = ['anio', 'fecha_inicio', 'fecha_fin', 'estado'];

    protected function casts(): array
    {
        return ['fecha_inicio' => 'date', 'fecha_fin' => 'date'];
    }

    public function secciones()
    {
        return $this->hasMany(Seccion::class, 'anio_escolar_id');
    }

    public function matriculas()
    {
        return $this->hasMany(Matricula::class, 'anio_escolar_id');
    }

    /** Año escolar en estado "activo" (RN-21: solo uno a la vez). */
    public static function activo(): ?self
    {
        return static::where('estado', 'activo')->first();
    }
}
