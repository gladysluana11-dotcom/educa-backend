<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * RN-16 / RF-SEG-02: exige que el usuario tenga al menos uno de los permisos indicados.
 * Uso: ->middleware('permiso:alumnos.ver,pagos.ver')
 */
class VerificarPermiso
{
    public function handle(Request $request, Closure $next, string ...$permisos): Response
    {
        $usuario = $request->user();

        foreach ($permisos as $permiso) {
            if ($usuario && $usuario->tienePermiso($permiso)) {
                return $next($request);
            }
        }

        abort(403, 'No tiene permiso para acceder a esta opción.');
    }
}
