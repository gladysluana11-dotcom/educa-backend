<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use HasApiTokens, Notifiable;

    protected $fillable = [
        'rol_id', 'name', 'email', 'password', 'estado',
        'intentos_fallidos', 'bloqueado_hasta', 'ultimo_acceso',
    ];

    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'bloqueado_hasta' => 'datetime',
            'ultimo_acceso' => 'datetime',
        ];
    }

    public function rol()
    {
        return $this->belongsTo(Rol::class, 'rol_id');
    }

    public function docente()
    {
        return $this->hasOne(Docente::class);
    }

    public function apoderado()
    {
        return $this->hasOne(Apoderado::class);
    }

    /** RN-16: acceso autorizado según permisos del rol. El Administrador tiene todos. */
    public function tienePermiso(string $clave): bool
    {
        if (! $this->rol) {
            return false;
        }
        if ($this->rol->nombre === Rol::ADMINISTRADOR) {
            return true;
        }

        return $this->rol->permisos->contains('clave', $clave);
    }

    public function esRol(string ...$roles): bool
    {
        return $this->rol && in_array($this->rol->nombre, $roles, true);
    }

    public function permisosClaves(): array
    {
        if ($this->esRol(Rol::ADMINISTRADOR)) {
            return Permiso::pluck('clave')->all();
        }

        return $this->rol ? $this->rol->permisos->pluck('clave')->all() : [];
    }
}
