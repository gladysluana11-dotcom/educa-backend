<?php

namespace App\Http\Controllers\Sistema;

use App\Http\Controllers\Controller;
use App\Models\Auditoria;
use App\Models\Rol;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

/**
 * CU-04 Administrar usuarios. RF-SEG-06.
 */
class UsuarioController extends Controller
{
    public function index(Request $request)
    {
        $usuarios = User::with('rol')
            ->when($request->filled('q'), fn ($q) => $q->where(function ($w) use ($request) {
                $w->where('name', 'like', '%'.$request->q.'%')->orWhere('email', 'like', '%'.$request->q.'%');
            }))
            ->when($request->filled('rol_id'), fn ($q) => $q->where('rol_id', $request->rol_id))
            ->orderBy('name')
            ->paginate(15)
            ->withQueryString();

        return view('sistema.usuarios.index', ['usuarios' => $usuarios, 'roles' => Rol::orderBy('nombre')->get()]);
    }

    public function create()
    {
        return view('sistema.usuarios.form', ['usuario' => new User(['estado' => 'activo']), 'roles' => Rol::orderBy('nombre')->get()]);
    }

    public function store(Request $request)
    {
        $datos = $this->validar($request);
        $usuario = User::create($datos);
        Auditoria::registrar('crear', 'usuarios', $usuario, $usuario->email);

        return redirect()->route('sistema.usuarios.index')->with('ok', 'Usuario registrado.');
    }

    public function edit(User $usuario)
    {
        return view('sistema.usuarios.form', ['usuario' => $usuario, 'roles' => Rol::orderBy('nombre')->get()]);
    }

    public function update(Request $request, User $usuario)
    {
        $datos = $this->validar($request, $usuario);
        if (empty($datos['password'])) {
            unset($datos['password']);
        }
        if ((int) $usuario->id === (int) $request->user()->id && $datos['estado'] !== 'activo') {
            return back()->withErrors(['estado' => 'No puede desactivar su propia cuenta.']);
        }
        if ($request->boolean('desbloquear')) {
            $datos['bloqueado_hasta'] = null;
            $datos['intentos_fallidos'] = 0;
        }
        $usuario->update($datos);
        Auditoria::registrar('actualizar', 'usuarios', $usuario, $usuario->email);

        return redirect()->route('sistema.usuarios.index')->with('ok', 'Usuario actualizado.');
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
