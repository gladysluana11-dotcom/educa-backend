<?php

namespace App\Services;

use App\Models\Auditoria;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Validation\Rules\Password;

class PerfilService
{
    public function cambiarPassword(Request $request, string $guard = 'web'): User
    {
        $datos = $request->validate([
            'password_actual' => ['required', 'current_password:'.$guard],
            'password' => ['required', 'confirmed', Password::min(8)->letters()->numbers()],
        ]);

        $usuario = $request->user();
        $usuario->password = $datos['password'];
        $usuario->save();
        Auditoria::registrar('cambiar_password', 'seguridad', $usuario);

        return $usuario;
    }
}
