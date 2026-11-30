<?php

namespace App\Http\Controllers\Sistema;

use App\Http\Controllers\Controller;
use App\Models\Auditoria;
use App\Models\Docente;
use App\Models\Rol;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

/**
 * Gestión de docentes y su cuenta de acceso. RF-CFG-05.
 */
class DocenteController extends Controller
{
    public function index(Request $request)
    {
        $docentes = Docente::with('usuario')
            ->when($request->filled('q'), fn ($q) => $q->where(function ($w) use ($request) {
                $w->where('apellidos', 'like', '%'.$request->q.'%')
                    ->orWhere('nombres', 'like', '%'.$request->q.'%')
                    ->orWhere('dni', $request->q);
            }))
            ->withCount('asignaciones')
            ->orderBy('apellidos')
            ->paginate(15)
            ->withQueryString();

        return view('sistema.docentes.index', compact('docentes'));
    }

    public function create()
    {
        return view('sistema.docentes.form', ['docente' => new Docente(['estado' => 'activo'])]);
    }

    public function store(Request $request)
    {
        $datos = $this->validar($request);

        $docente = DB::transaction(function () use ($datos, $request) {
            $userId = null;
            if ($request->boolean('crear_acceso')) {
                $usuario = User::create([
                    'rol_id' => Rol::where('nombre', Rol::DOCENTE)->value('id'),
                    'name' => $datos['nombres'].' '.$datos['apellidos'],
                    'email' => $datos['email'],
                    'password' => $datos['dni'],
                    'estado' => 'activo',
                ]);
                $userId = $usuario->id;
            }

            return Docente::create($datos + ['user_id' => $userId]);
        });
        Auditoria::registrar('crear', 'docentes', $docente, $docente->nombre_completo);

        $mensaje = 'Docente registrado.';
        if ($docente->user_id) {
            $mensaje .= ' Cuenta creada: usuario '.$docente->email.', contraseña inicial = DNI (debe cambiarla al ingresar).';
        }

        return redirect()->route('sistema.docentes.index')->with('ok', $mensaje);
    }

    public function edit(Docente $docente)
    {
        return view('sistema.docentes.form', compact('docente'));
    }

    public function update(Request $request, Docente $docente)
    {
        $datos = $this->validar($request, $docente);
        $docente->update($datos);
        if ($docente->usuario) {
            $docente->usuario->update([
                'name' => $docente->nombres.' '.$docente->apellidos,
                'estado' => $docente->estado,
            ]);
        }
        Auditoria::registrar('actualizar', 'docentes', $docente, $docente->nombre_completo);

        return redirect()->route('sistema.docentes.index')->with('ok', 'Docente actualizado.');
    }

    private function validar(Request $request, ?Docente $docente = null): array
    {
        $reglasEmail = ['nullable', 'email', 'max:150'];
        if (! $docente && $request->boolean('crear_acceso')) {
            $reglasEmail = ['required', 'email', 'max:150', 'unique:users,email'];
        }

        return $request->validate([
            'dni' => ['required', 'digits:8', Rule::unique('docentes', 'dni')->ignore($docente?->id)],
            'nombres' => ['required', 'max:80'],
            'apellidos' => ['required', 'max:80'],
            'especialidad' => ['nullable', 'max:100'],
            'telefono' => ['nullable', 'max:15'],
            'email' => $reglasEmail,
            'estado' => ['required', Rule::in(['activo', 'inactivo'])],
        ]);
    }
}
