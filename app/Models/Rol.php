<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Rol extends Model
{
    public const ADMINISTRADOR = 'Administrador';
    public const DIRECTOR = 'Director';
    public const SECRETARIA = 'Secretaria';
    public const TESORERO = 'Tesorero';
    public const DOCENTE = 'Docente';
    public const APODERADO = 'Apoderado';

    protected $table = 'roles';

    protected $fillable = ['nombre', 'descripcion'];

    public function permisos()
    {
        return $this->belongsToMany(Permiso::class, 'permiso_rol', 'rol_id', 'permiso_id');
    }

    public function usuarios()
    {
        return $this->hasMany(User::class, 'rol_id');
    }
}
