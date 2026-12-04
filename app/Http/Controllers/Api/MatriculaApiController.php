<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Api\Concerns\RespondeJson;
use App\Http\Controllers\Controller;
use App\Models\AnioEscolar;
use App\Models\Matricula;
use App\Models\Seccion;
use App\Rules\CloudinarySecureUrl;
use App\Services\MatriculaService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** API: matrículas (CU-09, CU-10). RF-MAT-01..07. */
class MatriculaApiController extends Controller
{
    use RespondeJson;

    public function __construct(private MatriculaService $servicio) {}

    public static function fila(Matricula $m): array
    {
        return [
            'id' => $m->id, 'codigo' => $m->codigo, 'fecha' => $m->fecha->toDateString(), 'tipo' => $m->tipo,
            'estado' => $m->estado, 'observacion' => $m->observacion, 'documento_url' => $m->documento_url,
            'alumno' => ['id' => $m->alumno->id, 'codigo' => $m->alumno->codigo, 'dni' => $m->alumno->dni, 'nombre' => $m->alumno->nombre_completo],
            'seccion' => ['id' => $m->seccion->id, 'nombre' => $m->seccion->nombre_completo],
        ];
    }

    public function index(Request $request)
    {
        $anioId = $request->integer('anio_escolar_id') ?: AnioEscolar::activo()?->id;

        $p = Matricula::with('alumno', 'seccion.grado.nivel')
            ->where('anio_escolar_id', $anioId ?? 0)
            ->when($request->filled('estado'), fn ($q) => $q->where('estado', $request->estado))
            ->when($request->filled('seccion_id'), fn ($q) => $q->where('seccion_id', $request->seccion_id))
            ->when($request->filled('q'), fn ($q) => $q->whereHas('alumno', fn ($a) => $a
                ->where('apellidos', 'like', '%'.$request->q.'%')->orWhere('dni', $request->q)))
            ->orderByDesc('id')->paginate(20);

        return $this->paginado($p, fn ($m) => self::fila($m));
    }

    public function show(Matricula $matricula)
    {
        $matricula->load('alumno.apoderados', 'seccion.grado.nivel', 'anioEscolar', 'cuotas');
        $otrasSecciones = Seccion::with('grado.nivel')
            ->where('grado_id', $matricula->seccion->grado_id)
            ->where('anio_escolar_id', $matricula->anio_escolar_id)
            ->where('id', '!=', $matricula->seccion_id)
            ->orderBy('nombre')
            ->get()
            ->map(fn ($seccion) => [
                'id' => $seccion->id,
                'nombre' => $seccion->nombre_completo,
                'vacantes' => $seccion->vacantesDisponibles(),
            ])->values();

        return $this->ok(self::fila($matricula) + [
            'anio' => $matricula->anioEscolar->anio,
            'anio_escolar_id' => $matricula->anio_escolar_id,
            'turno' => $matricula->seccion->turno,
            'fecha_nacimiento' => $matricula->alumno->fecha_nacimiento?->toDateString(),
            'apoderados' => $matricula->alumno->apoderados->map(fn ($apoderado) => [
                'nombre' => $apoderado->nombre_completo,
                'parentesco' => $apoderado->pivot->parentesco,
                'telefono' => $apoderado->telefono,
            ])->values(),
            'observacion' => $matricula->observacion,
            'secciones_disponibles' => $otrasSecciones,
            'cuotas' => $matricula->cuotas->map(fn ($c) => PagoApiController::cuota($c))->values(),
        ]);
    }

    public function store(Request $request)
    {
        $datos = $request->validate([
            'alumno_id' => ['required', 'exists:alumnos,id'],
            'seccion_id' => ['required', 'exists:secciones,id'],
            'fecha' => ['required', 'date'],
            'tipo' => ['required', Rule::in(['nueva', 'ratificacion', 'traslado'])],
            'observacion' => ['nullable', 'max:255'],
            'documento_url' => ['nullable', 'string', 'max:2048', new CloudinarySecureUrl],
            'confirmar_ahora' => ['nullable', 'boolean'],
        ]);

        $m = $this->servicio->registrar($datos, $request->user());
        $mensaje = "Prematrícula {$m->codigo} registrada.";
        if ($request->boolean('confirmar_ahora')) {
            $n = $this->servicio->confirmar($m);
            $mensaje = "Matrícula {$m->codigo} confirmada. Se generaron {$n} cuotas.";
        }

        return $this->ok(self::fila($m->refresh()->load('alumno', 'seccion.grado.nivel')), $mensaje, null, 201);
    }

    public function confirmar(Matricula $matricula)
    {
        $n = $this->servicio->confirmar($matricula);

        return $this->ok(null, "Matrícula confirmada. Se generaron {$n} cuotas.");
    }

    public function retirar(Request $request, Matricula $matricula)
    {
        $request->validate(['motivo' => ['required', 'min:5', 'max:255']]);
        $n = $this->servicio->retirar($matricula, $request->motivo);

        return $this->ok(null, "Alumno retirado. Se anularon {$n} cuotas futuras sin pagos.");
    }

    public function anular(Request $request, Matricula $matricula)
    {
        $request->validate(['motivo' => ['required', 'min:5', 'max:255']]);
        $this->servicio->anular($matricula, $request->motivo);

        return $this->ok(null, 'Prematrícula anulada.');
    }

    public function cambiarSeccion(Request $request, Matricula $matricula)
    {
        $request->validate(['seccion_id' => ['required', 'exists:secciones,id']]);
        $this->servicio->cambiarSeccion($matricula, (int) $request->seccion_id);

        return $this->ok(null, 'Sección actualizada.');
    }
}
