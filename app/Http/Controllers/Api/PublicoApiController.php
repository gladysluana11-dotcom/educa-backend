<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\MensajeContactoRequest;
use App\Http\Requests\SolicitudAdmisionRequest;
use App\Models\Colegio;
use App\Models\Comunicado;
use App\Models\Nivel;
use App\Services\PublicoService;
use Illuminate\Http\JsonResponse;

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
            'codigo_modular' => $c->codigo_modular, 'director' => $c->director,
            'mision' => $c->mision, 'vision' => $c->vision,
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

    public function niveles(): JsonResponse
    {
        $data = Nivel::with(['grados', 'cursos'])->orderBy('orden')->get()->map(fn ($nivel) => [
            'id' => $nivel->id,
            'nombre' => $nivel->nombre,
            'grados' => $nivel->grados->map(fn ($grado) => ['id' => $grado->id, 'nombre' => $grado->nombre])->values(),
            'cursos' => $nivel->cursos->map(fn ($curso) => ['id' => $curso->id, 'nombre' => $curso->nombre])->values(),
        ])->values();

        return response()->json(['ok' => true, 'mensaje' => '', 'data' => $data]);
    }

    public function comunicado(Comunicado $comunicado): JsonResponse
    {
        abort_unless(
            $comunicado->publicado && in_array($comunicado->dirigido_a, ['publico', 'todos'], true),
            404
        );

        return response()->json(['ok' => true, 'mensaje' => '', 'data' => [
            'id' => $comunicado->id,
            'titulo' => $comunicado->titulo,
            'contenido' => $comunicado->contenido,
            'fecha' => $comunicado->fecha_publicacion?->format('Y-m-d H:i'),
        ]]);
    }

    public function enviarAdmision(SolicitudAdmisionRequest $request, PublicoService $publico): JsonResponse
    {
        $solicitud = $publico->enviarAdmision($request->validated());

        return response()->json([
            'ok' => true,
            'mensaje' => 'Su solicitud fue enviada. La secretaría del colegio se comunicará con usted.',
            'data' => ['id' => $solicitud->id],
        ], 201);
    }

    public function enviarContacto(MensajeContactoRequest $request, PublicoService $publico): JsonResponse
    {
        $mensaje = $publico->enviarContacto($request->validated());

        return response()->json([
            'ok' => true,
            'mensaje' => 'Gracias por escribirnos. Le responderemos a la brevedad.',
            'data' => ['id' => $mensaje->id],
        ], 201);
    }
}
