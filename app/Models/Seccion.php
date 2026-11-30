<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Seccion extends Model
{
    protected $table = 'secciones';

    protected $fillable = ['grado_id', 'anio_escolar_id', 'nombre', 'vacantes', 'turno'];

    public function grado()
    {
        return $this->belongsTo(Grado::class, 'grado_id');
    }

    public function anioEscolar()
    {
        return $this->belongsTo(AnioEscolar::class, 'anio_escolar_id');
    }

    public function matriculas()
    {
        return $this->hasMany(Matricula::class, 'seccion_id');
    }

    public function asignaciones()
    {
        return $this->hasMany(Asignacion::class, 'seccion_id');
    }

    /** RN-05: vacantes = capacidad - matrículas vigentes. */
    public function vacantesDisponibles(): int
    {
        $ocupadas = $this->matriculas()->whereIn('estado', Matricula::VIGENTES)->count();

        return max(0, $this->vacantes - $ocupadas);
    }

    public function getNombreCompletoAttribute(): string
    {
        $grado = $this->grado;

        return $grado ? "{$grado->nombre} {$this->nombre} - {$grado->nivel->nombre}" : $this->nombre;
    }
}
