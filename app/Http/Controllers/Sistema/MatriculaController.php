<?php

namespace App\Http\Controllers\Sistema;

use App\Http\Controllers\Controller;
use App\Models\Alumno;
use App\Models\AnioEscolar;
use App\Models\Matricula;
use App\Models\Seccion;
use App\Services\MatriculaService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * CU-09 Registrar matrícula, CU-10 Gestionar estado de matrícula. RF-MAT-01..07.
 */
class MatriculaController extends Controller
{
    public function __construct(private MatriculaService $servicio)
    {
    }

    public function index(Request $request)
    {
        $anios = AnioEscolar::orderByDesc('anio')->get();
        $anioId = $request->integer('anio_escolar_id') ?: (AnioEscolar::activo()?->id ?? $anios->first()?->id);

        $matriculas = Matricula::with('alumno', 'seccion.grado.nivel')
            ->where('anio_escolar_id', $anioId)
            ->when($request->filled('estado'), fn ($q) => $q->where('estado', $request->estado))
            ->when($request->filled('seccion_id'), fn ($q) => $q->where('seccion_id', $request->seccion_id))
            ->when($request->filled('q'), fn ($q) => $q->whereHas('alumno', fn ($a) => $a
                ->where('apellidos', 'like', '%'.$request->q.'%')->orWhere('dni', $request->q)))
            ->orderByDesc('id')
            ->paginate(20)
            ->withQueryString();

        $secciones = $this->secciones($anioId);

        return view('sistema.matriculas.index', compact('matriculas', 'anios', 'anioId', 'secciones'));
    }

    public function create(Request $request)
    {
        $anio = AnioEscolar::activo();
        $alumno = $request->filled('alumno_id') ? Alumno::find($request->alumno_id) : null;
        $resultados = $request->filled('q')
            ? Alumno::where('estado', 'activo')->where(fn ($w) => $w->where('apellidos', 'like', '%'.$request->q.'%')
                ->orWhere('dni', $request->q)->orWhere('codigo', $request->q))->limit(15)->get()
            : collect();
        $anios = AnioEscolar::whereIn('estado', ['activo', 'planificado'])->orderBy('anio')->get();
        $secciones = collect();
        foreach ($anios as $a) {
            $secciones = $secciones->merge($this->secciones($a->id));
        }

        return view('sistema.matriculas.create', compact('anio', 'alumno', 'resultados', 'secciones'));
    }

    public function store(Request $request)
    {
        $datos = $request->validate([
            'alumno_id' => ['required', 'exists:alumnos,id'],
            'seccion_id' => ['required', 'exists:secciones,id'],
            'fecha' => ['required', 'date'],
            'tipo' => ['required', Rule::in(['nueva', 'ratificacion', 'traslado'])],
            'observacion' => ['nullable', 'max:255'],
        ]);

        $matricula = $this->servicio->registrar($datos, $request->user());
        if ($request->boolean('confirmar_ahora')) {
            $n = $this->servicio->confirmar($matricula);

            return redirect()->route('sistema.matriculas.show', $matricula)->with('ok', "Matrícula {$matricula->codigo} confirmada. Se generaron {$n} cuotas.");
        }

        return redirect()->route('sistema.matriculas.show', $matricula)->with('ok', "Prematrícula {$matricula->codigo} registrada.");
    }

    public function show(Matricula $matricula)
    {
        $matricula->load('alumno.apoderados', 'seccion.grado.nivel', 'anioEscolar', 'usuario', 'cuotas');
        $otrasSecciones = Seccion::where('grado_id', $matricula->seccion->grado_id)
            ->where('anio_escolar_id', $matricula->anio_escolar_id)
            ->where('id', '!=', $matricula->seccion_id)->get();

        return view('sistema.matriculas.show', compact('matricula', 'otrasSecciones'));
    }

    public function confirmar(Matricula $matricula)
    {
        $n = $this->servicio->confirmar($matricula);

        return back()->with('ok', "Matrícula confirmada. Se generaron {$n} cuotas.");
    }

    public function retirar(Request $request, Matricula $matricula)
    {
        $request->validate(['motivo' => ['required', 'min:5', 'max:255']]);
        $n = $this->servicio->retirar($matricula, $request->motivo);

        return back()->with('ok', "Alumno retirado. Se anularon {$n} cuotas futuras sin pagos.");
    }

    public function anular(Request $request, Matricula $matricula)
    {
        $request->validate(['motivo' => ['required', 'min:5', 'max:255']]);
        $this->servicio->anular($matricula, $request->motivo);

        return back()->with('ok', 'Prematrícula anulada.');
    }

    public function cambiarSeccion(Request $request, Matricula $matricula)
    {
        $request->validate(['seccion_id' => ['required', 'exists:secciones,id']]);
        $this->servicio->cambiarSeccion($matricula, (int) $request->seccion_id);

        return back()->with('ok', 'Sección actualizada.');
    }

    private function secciones(?int $anioId)
    {
        return Seccion::with('grado.nivel', 'anioEscolar')->where('anio_escolar_id', $anioId ?? 0)->get()
            ->sortBy(fn ($s) => $s->grado->nivel->orden.'-'.$s->grado->orden.'-'.$s->nombre)
            ->each(fn ($s) => $s->setAttribute('disponibles', $s->vacantesDisponibles()))
            ->values();
    }
}
