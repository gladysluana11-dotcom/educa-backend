<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Matricula extends Model
{
    /** Estados que ocupan vacante y cuentan como matrícula vigente (RN-04, RN-05). */
    public const VIGENTES = ['pre_matricula', 'confirmada'];

    protected $table = 'matriculas';

    protected $fillable = [
        'codigo', 'alumno_id', 'anio_escolar_id', 'seccion_id', 'user_id',
        'fecha', 'tipo', 'estado', 'observacion', 'documento_url',
    ];

    protected function casts(): array
    {
        return ['fecha' => 'date'];
    }

    public function alumno()
    {
        return $this->belongsTo(Alumno::class, 'alumno_id');
    }

    public function anioEscolar()
    {
        return $this->belongsTo(AnioEscolar::class, 'anio_escolar_id');
    }

    public function seccion()
    {
        return $this->belongsTo(Seccion::class, 'seccion_id');
    }

    public function usuario()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function cuotas()
    {
        return $this->hasMany(Cuota::class, 'matricula_id')->orderBy('fecha_vencimiento');
    }

    public function asistencias()
    {
        return $this->hasMany(AsistenciaAlumno::class, 'matricula_id');
    }
}
