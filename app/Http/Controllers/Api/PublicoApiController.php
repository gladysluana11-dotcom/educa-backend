<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Colegio;
use App\Models\Comunicado;

/**
 * API pública (sin autenticación): datos institucionales y comunicados públicos. RF-COM-03.
 */
class PublicoApiController extends Controller
{
    public function colegio()
    {
        $c = Colegio::actual();

        return response()->json(['ok' => true, 'mensaje' => '', 'data' => [
            'nombre' => $c->nombre, 'direccion' => $c->direccion, 'distrito' => $c->distrito,
            'telefono' => $c->telefono, 'email' => $c->email, 'lema' => $c->lema,
        ]]);
    }

    public function comunicados()
    {
        $data = Comunicado::visiblesPara(['publico', 'todos'])->limit(20)->get()->map(fn ($c) => [
            'id' => $c->id, 'titulo' => $c->titulo, 'contenido' => $c->contenido,
            'fecha' => $c->fecha_publicacion?->format('Y-m-d H:i'),
        ])->values();

        return response()->json(['ok' => true, 'mensaje' => '', 'data' => $data]);
    }
}
