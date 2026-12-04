<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Alumno extends Model
{
    protected $table = 'alumnos';

    protected $fillable = [
        'codigo', 'dni', 'nombres', 'apellidos', 'fecha_nacimiento',
        'sexo', 'direccion', 'telefono', 'estado', 'foto_url',
    ];

    protected function casts(): array
    {
        return ['fecha_nacimiento' => 'date'];
    }

    public function apoderados()
    {
        return $this->belongsToMany(Apoderado::class, 'alumno_apoderado', 'alumno_id', 'apoderado_id')
            ->withPivot('parentesco', 'es_responsable_pago');
    }

    public function matriculas()
    {
        return $this->hasMany(Matricula::class, 'alumno_id')->orderByDesc('anio_escolar_id');
    }

    public function pagos()
    {
        return $this->hasMany(Pago::class, 'alumno_id')->orderByDesc('fecha');
    }

    /** Matrícula vigente del año escolar activo, si existe. */
    public function matriculaVigente(): ?Matricula
    {
        $anio = AnioEscolar::activo();
        if (! $anio) {
            return null;
        }

        return $this->matriculas()
            ->where('anio_escolar_id', $anio->id)
            ->whereIn('estado', Matricula::VIGENTES)
            ->with('seccion.grado.nivel')
            ->first();
    }

    public function getNombreCompletoAttribute(): string
    {
        return "{$this->apellidos}, {$this->nombres}";
    }
}
