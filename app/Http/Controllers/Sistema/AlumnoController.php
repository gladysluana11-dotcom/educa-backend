<?php

namespace App\Http\Controllers\Sistema;

use App\Http\Controllers\Controller;
use App\Http\Requests\CrearAccesoApoderadoRequest;
use App\Http\Requests\StoreAlumnoRequest;
use App\Http\Requests\UpdateAlumnoRequest;
use App\Http\Requests\VincularApoderadoRequest;
use App\Models\Alumno;
use App\Models\AnioEscolar;
use App\Models\Apoderado;
use App\Models\Seccion;
use App\Services\AlumnoService;
use Illuminate\Http\Request;

/**
 * CU-07 Registrar alumno, CU-08 Consultar alumno. RF-ALU-01..07, RN-01, RN-02, RN-03.
 */
class AlumnoController extends Controller
{
    public const PARENTESCOS = AlumnoService::PARENTESCOS;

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

    public function store(StoreAlumnoRequest $request, AlumnoService $servicio)
    {
        $alumno = $servicio->crear($request->validated());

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

    public function update(UpdateAlumnoRequest $request, Alumno $alumno, AlumnoService $servicio)
    {
        $servicio->actualizar($alumno, $request->validated());

        return redirect()->route('sistema.alumnos.show', $alumno)->with('ok', 'Datos del alumno actualizados.');
    }

    public function agregarApoderado(VincularApoderadoRequest $request, Alumno $alumno, AlumnoService $servicio)
    {
        $servicio->vincular($alumno, $request->validated());

        return back()->with('ok', 'Apoderado vinculado.');
    }

    public function quitarApoderado(Alumno $alumno, Apoderado $apoderado, AlumnoService $servicio)
    {
        $servicio->desvincular($alumno, $apoderado);

        return back()->with('ok', 'Apoderado desvinculado.');
    }

    /** RF-ALU-07: crea la cuenta de la app móvil para el apoderado (contraseña inicial = DNI). */
    public function crearAcceso(CrearAccesoApoderadoRequest $request, Apoderado $apoderado, AlumnoService $servicio)
    {
        $servicio->crearAcceso($apoderado, $request->validated('email'));

        return back()->with('ok', "Acceso móvil creado: {$request->email} / contraseña inicial: DNI del apoderado.");
    }
}
