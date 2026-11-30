<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Grado extends Model
{
    protected $table = 'grados';

    protected $fillable = ['nivel_id', 'nombre', 'orden'];

    public function nivel()
    {
        return $this->belongsTo(Nivel::class, 'nivel_id');
    }

    public function secciones()
    {
        return $this->hasMany(Seccion::class, 'grado_id');
    }
}
