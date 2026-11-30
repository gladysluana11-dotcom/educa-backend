<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Docente extends Model
{
    protected $table = 'docentes';

    protected $fillable = ['user_id', 'dni', 'nombres', 'apellidos', 'especialidad', 'telefono', 'email', 'estado'];

    public function usuario()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function asignaciones()
    {
        return $this->hasMany(Asignacion::class, 'docente_id');
    }

    public function asistencias()
    {
        return $this->hasMany(AsistenciaDocente::class, 'docente_id');
    }

    public function getNombreCompletoAttribute(): string
    {
        return "{$this->apellidos}, {$this->nombres}";
    }
}
