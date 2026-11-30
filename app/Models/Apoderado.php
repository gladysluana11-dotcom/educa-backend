<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Apoderado extends Model
{
    protected $table = 'apoderados';

    protected $fillable = ['user_id', 'dni', 'nombres', 'apellidos', 'telefono', 'email', 'direccion', 'ocupacion'];

    public function usuario()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function alumnos()
    {
        return $this->belongsToMany(Alumno::class, 'alumno_apoderado', 'apoderado_id', 'alumno_id')
            ->withPivot('parentesco', 'es_responsable_pago');
    }

    public function getNombreCompletoAttribute(): string
    {
        return "{$this->apellidos}, {$this->nombres}";
    }
}
