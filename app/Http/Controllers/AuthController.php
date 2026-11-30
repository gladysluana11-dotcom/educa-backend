<?php

namespace App\Http\Controllers;

use App\Models\Auditoria;
use App\Models\Rol;
use App\Services\AutenticacionService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

/**
 * CU-01 Iniciar sesión (web). RF-SEG-01, RF-SEG-03, RF-SEG-04.
 */
class AuthController extends Controller
{
    public function formulario()
    {
        return view('auth.login');
    }

    public function login(Request $request, AutenticacionService $servicio)
    {
        $datos = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        $usuario = $servicio->validar($datos['email'], $datos['password']);

        if ($usuario->esRol(Rol::APODERADO)) {
            throw ValidationException::withMessages(['email' => 'Los apoderados acceden mediante la aplicación móvil del colegio.']);
        }

        Auth::login($usuario, $request->boolean('recordar'));
        $request->session()->regenerate();
        Auditoria::registrar('login', 'seguridad', $usuario, 'Inicio de sesión web');

        return redirect()->intended(route('sistema.dashboard'));
    }

    public function logout(Request $request)
    {
        Auditoria::registrar('logout', 'seguridad', $request->user(), 'Cierre de sesión web');
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
