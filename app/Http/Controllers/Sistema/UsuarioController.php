<?php

namespace App\Http\Controllers\Sistema;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\UsuarioService;
use Illuminate\Http\Request;

/**
 * CU-04 Administrar usuarios. RF-SEG-06.
 */
class UsuarioController extends Controller
{
    public function __construct(private UsuarioService $usuarios) {}

    public function index(Request $request)
    {
        return view('sistema.usuarios.index', ['usuarios' => $this->usuarios->listar($request), 'roles' => $this->usuarios->roles()]);
    }

    public function create()
    {
        return view('sistema.usuarios.form', ['usuario' => new User(['estado' => 'activo']), 'roles' => $this->usuarios->roles()]);
    }

    public function store(Request $request)
    {
        $this->usuarios->crear($request);

        return redirect()->route('sistema.usuarios.index')->with('ok', 'Usuario registrado.');
    }

    public function edit(User $usuario)
    {
        return view('sistema.usuarios.form', ['usuario' => $usuario, 'roles' => $this->usuarios->roles()]);
    }

    public function update(Request $request, User $usuario)
    {
        $this->usuarios->actualizar($request, $usuario);

        return redirect()->route('sistema.usuarios.index')->with('ok', 'Usuario actualizado.');
    }
}
