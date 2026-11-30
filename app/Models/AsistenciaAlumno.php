<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AsistenciaAlumno extends Model
{
    public const ESTADOS = ['presente', 'tarde', 'falta', 'justificada'];

    protected $table = 'asistencias_alumno';

    protected $fillable = ['matricula_id', 'fecha', 'estado', 'observacion', 'user_id'];

    protected function casts(): array
    {
        return ['fecha' => 'date'];
    }

    public function matricula()
    {
        return $this->belongsTo(Matricula::class, 'matricula_id');
    }
}
