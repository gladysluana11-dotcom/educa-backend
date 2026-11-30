<?php

namespace App\Http\Controllers\Sistema;

use App\Http\Controllers\Controller;
use App\Models\Alumno;
use App\Models\AnioEscolar;
use App\Models\Apoderado;
use App\Models\Auditoria;
use App\Models\Rol;
use App\Models\Seccion;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

/**
 * CU-07 Registrar alumno, CU-08 Consultar alumno. RF-ALU-01..07, RN-01, RN-02, RN-03.
 */
class AlumnoController extends Controller
{
    public const PARENTESCOS = ['Padre', 'Madre', 'Tutor', 'Abuelo(a)', 'Tío(a)', 'Hermano(a)', 'Otro'];

    public function index(Request $request)
    {
        $anio = AnioEscolar::activo();
        $alumnos = Alumno::query()
            ->when($request->filled('q'), function ($q) use ($request) {
                $t = trim($request->q);
                $q->where(fn ($w) => $w->where('apellidos', 'like', "%{$t}%")
                    ->orWhere('nombres', 'like', "%{$t}%")
                    ->orWhere('dni', $t)
                    ->orWhere('codigo', $t));
            })
            ->when($request->filled('estado'), fn ($q) => $q->where('estado', $request->estado))
            ->when($request->filled('seccion_id'), fn ($q) => $q->whereHas('matriculas', fn ($m) => $m
                ->where('seccion_id', $request->seccion_id)->whereIn('estado', ['pre_matricula', 'confirmada'])))
            ->with(['matriculas' => fn ($m) => $m->where('anio_escolar_id', $anio?->id ?? 0)
                ->whereIn('estado', ['pre_matricula', 'confirmada'])->with('seccion.grado.nivel')])
            ->orderBy('apellidos')->orderBy('nombres')
            ->paginate(20)
            ->withQueryString();

        $secciones = Seccion::with('grado.nivel')->where('anio_escolar_id', $anio?->id ?? 0)->get()
            ->sortBy(fn ($s) => $s->grado->nivel->orden.'-'.$s->grado->orden.'-'.$s->nombre);

        return view('sistema.alumnos.index', compact('alumnos', 'secciones'));
    }

    public function create()
    {
        return view('sistema.alumnos.form', ['alumno' => new Alumno(['estado' => 'activo']), 'parentescos' => self::PARENTESCOS]);
    }

    public function store(Request $request)
    {
        $datos = $this->validarAlumno($request);
        $apo = $request->validate([
            'apo_dni' => ['required', 'digits:8'],
            'apo_nombres' => ['required', 'max:80'],
            'apo_apellidos' => ['required', 'max:80'],
            'apo_telefono' => ['required', 'max:15'],
            'apo_email' => ['nullable', 'email', 'max:150'],
            'apo_parentesco' => ['required', Rule::in(self::PARENTESCOS)],
        ]);

        $alumno = DB::transaction(function () use ($datos, $apo) {
            $alumno = Alumno::create($datos + ['estado' => 'activo']);
            // RN-01: código único generado por el sistema.
            $alumno->codigo = sprintf('A%d%05d', now()->year, $alumno->id);
            $alumno->save();

            $apoderado = Apoderado::firstOrCreate(
                ['dni' => $apo['apo_dni']],
                [
                    'nombres' => $apo['apo_nombres'],
                    'apellidos' => $apo['apo_apellidos'],
                    'telefono' => $apo['apo_telefono'],
                    'email' => $apo['apo_email'],
                ]
            );
            $alumno->apoderados()->attach($apoderado->id, ['parentesco' => $apo['apo_parentesco'], 'es_responsable_pago' => true]);

            return $alumno;
        });
        Auditoria::registrar('crear', 'alumnos', $alumno, $alumno->codigo.' '.$alumno->nombre_completo);

        return redirect()->route('sistema.alumnos.show', $alumno)->with('ok', "Alumno registrado con código {$alumno->codigo}.");
    }

    public function show(Alumno $alumno)
    {
        $alumno->load(['apoderados.usuario', 'matriculas.seccion.grado.nivel', 'matriculas.anioEscolar']);

        return view('sistema.alumnos.show', ['alumno' => $alumno, 'parentescos' => self::PARENTESCOS]);
    }

    public function edit(Alumno $alumno)
    {
        return view('sistema.alumnos.form', ['alumno' => $alumno, 'parentescos' => self::PARENTESCOS]);
    }

    public function update(Request $request, Alumno $alumno)
    {
        $datos = $this->validarAlumno($request, $alumno);
        $datos += $request->validate(['estado' => ['required', Rule::in(['activo', 'retirado', 'egresado', 'inactivo'])]]);
        $alumno->update($datos);
        Auditoria::registrar('actualizar', 'alumnos', $alumno, $alumno->codigo);

        return redirect()->route('sistema.alumnos.show', $alumno)->with('ok', 'Datos del alumno actualizados.');
    }

    public function agregarApoderado(Request $request, Alumno $alumno)
    {
        $d = $request->validate([
            'dni' => ['required', 'digits:8'],
            'nombres' => ['required', 'max:80'],
            'apellidos' => ['required', 'max:80'],
            'telefono' => ['required', 'max:15'],
            'email' => ['nullable', 'email', 'max:150'],
            'parentesco' => ['required', Rule::in(self::PARENTESCOS)],
            'es_responsable_pago' => ['nullable', 'boolean'],
        ]);

        $apoderado = Apoderado::firstOrCreate(
            ['dni' => $d['dni']],
            ['nombres' => $d['nombres'], 'apellidos' => $d['apellidos'], 'telefono' => $d['telefono'], 'email' => $d['email'] ?? null]
        );
        if ($alumno->apoderados()->where('apoderados.id', $apoderado->id)->exists()) {
            return back()->withErrors(['dni' => 'El apoderado ya está vinculado a este alumno.']);
        }
        $alumno->apoderados()->attach($apoderado->id, [
            'parentesco' => $d['parentesco'],
            'es_responsable_pago' => $request->boolean('es_responsable_pago'),
        ]);
        Auditoria::registrar('vincular_apoderado', 'alumnos', $alumno, 'Apoderado DNI '.$apoderado->dni);

        return back()->with('ok', 'Apoderado vinculado.');
    }

    public function quitarApoderado(Alumno $alumno, Apoderado $apoderado)
    {
        if ($alumno->apoderados()->count() <= 1) {
            return back()->withErrors(['apoderado' => 'El alumno debe tener al menos un apoderado.']);
        }
        $alumno->apoderados()->detach($apoderado->id);
        Auditoria::registrar('desvincular_apoderado', 'alumnos', $alumno, 'Apoderado DNI '.$apoderado->dni);

        return back()->with('ok', 'Apoderado desvinculado.');
    }

    /** RF-ALU-07: crea la cuenta de la app móvil para el apoderado (contraseña inicial = DNI). */
    public function crearAcceso(Request $request, Apoderado $apoderado)
    {
        $request->validate(['email' => ['required', 'email', 'max:150', 'unique:users,email']]);
        if ($apoderado->user_id) {
            return back()->withErrors(['email' => 'El apoderado ya tiene una cuenta de acceso.']);
        }

        DB::transaction(function () use ($apoderado, $request) {
            $usuario = User::create([
                'rol_id' => Rol::where('nombre', Rol::APODERADO)->value('id'),
                'name' => $apoderado->nombres.' '.$apoderado->apellidos,
                'email' => $request->email,
                'password' => $apoderado->dni,
                'estado' => 'activo',
            ]);
            $apoderado->update(['user_id' => $usuario->id, 'email' => $request->email]);
            Auditoria::registrar('crear_acceso', 'alumnos', $apoderado, $request->email);
        });

        return back()->with('ok', "Acceso móvil creado: {$request->email} / contraseña inicial: DNI del apoderado.");
    }

    private function validarAlumno(Request $request, ?Alumno $alumno = null): array
    {
        return $request->validate([
            // RN-02: DNI único de 8 dígitos.
            'dni' => ['required', 'digits:8', Rule::unique('alumnos', 'dni')->ignore($alumno?->id)],
            'nombres' => ['required', 'max:80'],
            'apellidos' => ['required', 'max:80'],
            'fecha_nacimiento' => ['required', 'date', 'before:today', 'after:1990-01-01'],
            'sexo' => ['required', Rule::in(['M', 'F'])],
            'direccion' => ['nullable', 'max:200'],
            'telefono' => ['nullable', 'max:15'],
        ], ['dni.unique' => 'RN-02: ya existe un alumno registrado con ese DNI.']);
    }
}
