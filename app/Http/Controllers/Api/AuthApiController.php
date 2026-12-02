<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Auditoria;
use App\Models\User;
use App\Services\AutenticacionService;
use Illuminate\Http\Request;

/**
 * API: CU-01 Iniciar sesión desde la app móvil. RF-SEG-01, RF-SEG-03.
 * Respuesta uniforme: { ok, mensaje, data } (RNF-16).
 */
class AuthApiController extends Controller
{
    public function login(Request $request, AutenticacionService $servicio)
    {
        $datos = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
            'dispositivo' => ['nullable', 'string', 'max:100'],
        ]);

        $usuario = $servicio->validar($datos['email'], $datos['password']);
        $token = $usuario->createToken($datos['dispositivo'] ?? 'app-movil')->plainTextToken;
        Auditoria::registrar('login', 'seguridad', $usuario, 'Inicio de sesión móvil', $usuario->id);

        return response()->json([
            'ok' => true,
            'mensaje' => 'Bienvenido(a), '.$usuario->name,
            'data' => ['token' => $token, 'usuario' => self::usuario($usuario)],
        ]);
    }

    public function me(Request $request)
    {
        return response()->json(['ok' => true, 'mensaje' => '', 'data' => self::usuario($request->user())]);
    }

    public function logout(Request $request)
    {
        $request->user()->currentAccessToken()->delete();

        return response()->json(['ok' => true, 'mensaje' => 'Sesión cerrada.', 'data' => null]);
    }

    public static function usuario(User $u): array
    {
        $u->loadMissing('rol.permisos', 'docente', 'apoderado');

        return [
            'id' => $u->id,
            'nombre' => $u->name,
            'email' => $u->email,
            'rol' => $u->rol->nombre,
            'permisos' => $u->permisosClaves(),
            'ultimo_acceso' => $u->ultimo_acceso?->format('d/m/Y H:i'),
            'docente_id' => $u->docente?->id,
            'apoderado_id' => $u->apoderado?->id,
        ];
    }
}
