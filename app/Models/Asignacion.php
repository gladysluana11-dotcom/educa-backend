<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Asignacion extends Model
{
    protected $table = 'asignaciones';

    protected $fillable = ['docente_id', 'curso_id', 'seccion_id'];

    public function docente()
    {
        return $this->belongsTo(Docente::class, 'docente_id');
    }

    public function curso()
    {
        return $this->belongsTo(Curso::class, 'curso_id');
    }

    public function seccion()
    {
        return $this->belongsTo(Seccion::class, 'seccion_id');
    }

    public function unidades()
    {
        return $this->hasMany(UnidadDidactica::class, 'asignacion_id')->orderBy('numero');
    }
}
