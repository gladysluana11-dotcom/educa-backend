<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Nivel extends Model
{
    protected $table = 'niveles';

    protected $fillable = ['nombre', 'orden'];

    public function grados()
    {
        return $this->hasMany(Grado::class, 'nivel_id')->orderBy('orden');
    }

    public function cursos()
    {
        return $this->hasMany(Curso::class, 'nivel_id');
    }
}
