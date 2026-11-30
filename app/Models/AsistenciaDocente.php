<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AsistenciaDocente extends Model
{
    public const ESTADOS = ['puntual', 'tardanza', 'falta', 'justificada'];

    protected $table = 'asistencias_docente';

    protected $fillable = ['docente_id', 'fecha', 'hora_entrada', 'hora_salida', 'estado', 'origen', 'observacion'];

    protected function casts(): array
    {
        return ['fecha' => 'date'];
    }

    public function docente()
    {
        return $this->belongsTo(Docente::class, 'docente_id');
    }
}
