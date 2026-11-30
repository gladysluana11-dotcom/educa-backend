<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class Comunicado extends Model
{
    public const DESTINOS = ['todos', 'publico', 'apoderados', 'docentes'];

    protected $table = 'comunicados';

    protected $fillable = ['user_id', 'titulo', 'contenido', 'dirigido_a', 'publicado', 'fecha_publicacion'];

    protected function casts(): array
    {
        return ['publicado' => 'boolean', 'fecha_publicacion' => 'datetime'];
    }

    public function autor()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /** Comunicados publicados visibles para los destinos indicados, del más reciente al más antiguo. */
    public function scopeVisiblesPara(Builder $q, array $destinos): Builder
    {
        return $q->where('publicado', true)->whereIn('dirigido_a', $destinos)->orderByDesc('fecha_publicacion');
    }
}
