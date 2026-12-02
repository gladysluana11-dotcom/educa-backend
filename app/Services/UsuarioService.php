<?php

namespace App\Services;

use App\Models\Auditoria;
use App\Models\Rol;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;

class UsuarioService
{
    public function listar(Request $request): LengthAwarePaginator
    {
        $request->validate([
            'q' => ['nullable', 'string', 'max:150'],
            'rol_id' => ['nullable', 'integer', 'exists:roles,id'],
            'page' => ['nullable', 'integer', 'min:1'],
        ]);

        return User::with('rol')
            ->when($request->filled('q'), fn ($q) => $q->where(function ($w) use ($request) {
                $w->where('name', 'like', '%'.$request->q.'%')->orWhere('email', 'like', '%'.$request->q.'%');
            }))
            ->when($request->filled('rol_id'), fn ($q) => $q->where('rol_id', $request->rol_id))
            ->orderBy('name')
            ->paginate(15)
            ->withQueryString();
    }

    public function roles()
    {
        return Rol::orderBy('nombre')->get();
    }

    public function crear(Request $request): User
    {
        $usuario = User::create($this->validar($request));
        Auditoria::registrar('crear', 'usuarios', $usuario, $usuario->email);

        return $usuario->load('rol');
    }

    public function actualizar(Request $request, User $usuario): User
    {
        $datos = $this->validar($request, $usuario);
        if (empty($datos['password'])) {
            unset($datos['password']);
        }
        if ((int) $usuario->id === (int) $request->user()->id && $datos['estado'] !== 'activo') {
            throw ValidationException::withMessages(['estado' => 'No puede desactivar su propia cuenta.']);
        }
        if ($request->boolean('desbloquear')) {
            $datos['bloqueado_hasta'] = null;
            $datos['intentos_fallidos'] = 0;
        }
        $usuario->update($datos);
        Auditoria::registrar('actualizar', 'usuarios', $usuario, $usuario->email);

        return $usuario->refresh()->load('rol');
    }

    private function validar(Request $request, ?User $usuario = null): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'email' => ['required', 'email', 'max:150', Rule::unique('users', 'email')->ignore($usuario?->id)],
            'rol_id' => ['required', 'exists:roles,id'],
            'estado' => ['required', Rule::in(['activo', 'inactivo'])],
            'password' => [$usuario ? 'nullable' : 'required', 'confirmed', Password::min(8)->letters()->numbers()],
        ]);
    }
}
