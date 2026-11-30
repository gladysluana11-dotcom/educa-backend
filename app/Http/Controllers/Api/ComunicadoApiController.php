<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Comunicado;
use App\Models\Rol;
use Illuminate\Http\Request;

/**
 * API: comunicados según el rol del usuario. RF-COM-02.
 */
class ComunicadoApiController extends Controller
{
    public function index(Request $request)
    {
        $u = $request->user();
        $destinos = match (true) {
            $u->esRol(Rol::APODERADO) => ['todos', 'publico', 'apoderados'],
            $u->esRol(Rol::DOCENTE) => ['todos', 'publico', 'docentes'],
            default => Comunicado::DESTINOS,
        };

        $data = Comunicado::visiblesPara($destinos)->limit(30)->get()->map(fn ($c) => [
            'id' => $c->id,
            'titulo' => $c->titulo,
            'contenido' => $c->contenido,
            'dirigido_a' => $c->dirigido_a,
            'fecha' => $c->fecha_publicacion?->format('Y-m-d H:i'),
        ])->values();

        return response()->json(['ok' => true, 'mensaje' => '', 'data' => $data]);
    }
}
