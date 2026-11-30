<?php

namespace App\Services;

use App\Models\Auditoria;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

/**
 * Validación de credenciales compartida por el sistema web y la API móvil.
 * RF-SEG-01, RF-SEG-03, RN-18.
 */
class AutenticacionService
{
    public const MAX_INTENTOS = 5;
    public const MINUTOS_BLOQUEO = 15;

    public function validar(string $email, string $password): User
    {
        $user = User::with('rol.permisos')->where('email', $email)->first();

        if (! $user) {
            throw ValidationException::withMessages(['email' => 'Las credenciales no son válidas.']);
        }

        if ($user->estado !== 'activo') {
            throw ValidationException::withMessages(['email' => 'La cuenta está desactivada. Comuníquese con el administrador.']);
        }

        if ($user->bloqueado_hasta && $user->bloqueado_hasta->isFuture()) {
            $min = (int) ceil(now()->diffInSeconds($user->bloqueado_hasta) / 60);
            throw ValidationException::withMessages(['email' => "Cuenta bloqueada temporalmente. Intente nuevamente en {$min} minuto(s)."]);
        }

        if (! Hash::check($password, $user->password)) {
            $user->intentos_fallidos = $user->intentos_fallidos + 1;
            $mensaje = 'Las credenciales no son válidas.';
            if ($user->intentos_fallidos >= self::MAX_INTENTOS) {
                $user->bloqueado_hasta = now()->addMinutes(self::MINUTOS_BLOQUEO);
                $user->intentos_fallidos = 0;
                $mensaje = 'Se superó el número de intentos. La cuenta quedó bloqueada por '.self::MINUTOS_BLOQUEO.' minutos.';
                Auditoria::registrar('bloqueo', 'seguridad', $user, 'Bloqueo por intentos fallidos', $user->id);
            }
            $user->save();
            throw ValidationException::withMessages(['email' => $mensaje]);
        }

        $user->forceFill([
            'intentos_fallidos' => 0,
            'bloqueado_hasta' => null,
            'ultimo_acceso' => now(),
        ])->save();

        return $user;
    }
}
