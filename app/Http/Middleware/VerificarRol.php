<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Restringe rutas de la API móvil por rol. Uso: ->middleware('rol:Apoderado')
 */
class VerificarRol
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $usuario = $request->user();

        if (! $usuario || ! $usuario->esRol(...$roles)) {
            abort(403, 'Su rol no tiene acceso a esta opción.');
        }
        if ($usuario->estado !== 'activo') {
            abort(403, 'La cuenta está desactivada.');
        }

        return $next($request);
    }
}
