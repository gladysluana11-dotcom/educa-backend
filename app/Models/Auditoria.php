<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Request;

class Auditoria extends Model
{
    public const UPDATED_AT = null;

    protected $table = 'auditorias';

    protected $fillable = ['user_id', 'accion', 'modulo', 'entidad', 'entidad_id', 'detalle', 'ip'];

    protected function casts(): array
    {
        return ['created_at' => 'datetime'];
    }

    public function usuario()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /** RN-17: registra una operación crítica. */
    public static function registrar(string $accion, string $modulo, ?Model $entidad = null, ?string $detalle = null, ?int $userId = null): void
    {
        static::create([
            'user_id' => $userId ?? Auth::id(),
            'accion' => $accion,
            'modulo' => $modulo,
            'entidad' => $entidad ? class_basename($entidad) : null,
            'entidad_id' => $entidad?->getKey(),
            'detalle' => $detalle,
            'ip' => Request::ip(),
        ]);
    }
}
