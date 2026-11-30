<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Curso extends Model
{
    protected $table = 'cursos';

    protected $fillable = ['nivel_id', 'nombre', 'horas_semanales'];

    public function nivel()
    {
        return $this->belongsTo(Nivel::class, 'nivel_id');
    }
}
