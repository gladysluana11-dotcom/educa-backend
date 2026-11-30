<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SolicitudAdmision extends Model
{
    public const ESTADOS = ['nueva', 'contactada', 'aceptada', 'rechazada'];

    protected $table = 'solicitudes_admision';

    protected $fillable = [
        'apoderado_nombre', 'apoderado_dni', 'telefono', 'email', 'alumno_nombre',
        'alumno_fecha_nacimiento', 'nivel_id', 'grado_interes', 'estado',
    ];

    protected function casts(): array
    {
        return ['alumno_fecha_nacimiento' => 'date'];
    }

    public function nivel()
    {
        return $this->belongsTo(Nivel::class, 'nivel_id');
    }
}
