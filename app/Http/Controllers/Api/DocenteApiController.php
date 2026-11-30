<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AnioEscolar;
use App\Models\Asignacion;
use App\Models\AsistenciaAlumno;
use App\Models\AsistenciaDocente;
use App\Models\Seccion;
use App\Models\UnidadDidactica;
use App\Services\AcademicoService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * API: funciones del docente en la app móvil. CU-16, CU-17, CU-18.
 * RF-ASA-01, RF-ASD-01, RF-ASD-02, RF-AVA-02, RF-AVA-03, RN-14.
 */
class DocenteApiController extends Controller
{
    public function __construct(private AcademicoService $servicio)
    {
    }

    public function asignaciones(Request $request)
    {
        $docente = $request->user()->docente;
        $anio = AnioEscolar::activo();
        $asignaciones = Asignacion::with('curso', 'seccion.grado.nivel', 'unidades')
            ->where('docente_id', $docente?->id ?? 0)
            ->whereHas('seccion', fn ($q) => $q->where('anio_escolar_id', $anio?->id ?? 0))
            ->get();

        $data = $asignaciones->map(fn ($a) => [
            'id' => $a->id,
            'curso' => $a->curso->nombre,
            'seccion_id' => $a->seccion_id,
            'seccion' => $a->seccion->nombre_completo,
            'unidades' => $a->unidades->count(),
            'avance_promedio' => $a->unidades->count() ? round($a->unidades->avg(fn ($u) => (float) $u->porcentaje_avance), 1) : 0.0,
        ])->values();

        return response()->json(['ok' => true, 'mensaje' => '', 'data' => $data]);
    }

    public function listaAsistencia(Request $request, Seccion $seccion)
    {
        abort_unless($this->servicio->puedeUsarSeccion($request->user(), $seccion), 403, 'RN-14: no tiene asignada esta sección.');
        $request->validate(['fecha' => ['nullable', 'date']]);
        $fecha = $request->input('fecha', today()->toDateString());

        return response()->json(['ok' => true, 'mensaje' => '', 'data' => [
            'seccion' => $seccion->nombre_completo,
            'fecha' => $fecha,
            'estados' => AsistenciaAlumno::ESTADOS,
            'alumnos' => $this->servicio->listaAsistencia($seccion, $fecha)->values(),
        ]]);
    }

    public function guardarAsistencia(Request $request, Seccion $seccion)
    {
        $d = $request->validate([
            'fecha' => ['required', 'date'],
            'registros' => ['required', 'array', 'min:1'],
            'registros.*.matricula_id' => ['required', 'integer'],
            'registros.*.estado' => ['required', Rule::in(AsistenciaAlumno::ESTADOS)],
            'registros.*.observacion' => ['nullable', 'max:200'],
        ]);
        $porMatricula = [];
        foreach ($d['registros'] as $r) {
            $porMatricula[$r['matricula_id']] = ['estado' => $r['estado'], 'observacion' => $r['observacion'] ?? null];
        }
        $n = $this->servicio->registrarAsistenciaAlumnos($seccion, $d['fecha'], $porMatricula, $request->user());

        return response()->json(['ok' => true, 'mensaje' => "Asistencia guardada ({$n} alumnos).", 'data' => ['registrados' => $n]]);
    }

    public function marcar(Request $request)
    {
        $request->validate(['tipo' => ['required', Rule::in(['entrada', 'salida'])]]);
        $docente = $request->user()->docente;
        abort_unless($docente, 403, 'Su usuario no está vinculado a un docente.');
        $r = $this->servicio->marcarDocente($docente, $request->tipo, 'movil');

        return response()->json([
            'ok' => true,
            'mensaje' => $request->tipo === 'entrada' ? "Entrada registrada ({$r->estado})." : 'Salida registrada.',
            'data' => self::marcacion($r),
        ]);
    }

    public function miAsistencia(Request $request)
    {
        $docente = $request->user()->docente;
        $registros = AsistenciaDocente::where('docente_id', $docente?->id ?? 0)->orderByDesc('fecha')->limit(30)->get();
        $hoy = $registros->first(fn ($r) => $r->fecha->isToday());

        return response()->json(['ok' => true, 'mensaje' => '', 'data' => [
            'hoy' => $hoy ? self::marcacion($hoy) : null,
            'historial' => $registros->map(fn ($r) => self::marcacion($r))->values(),
        ]]);
    }

    public function unidades(Request $request, Asignacion $asignacion)
    {
        abort_unless((int) $asignacion->docente_id === (int) ($request->user()->docente?->id ?? 0), 403, 'RN-14: la asignación no le pertenece.');
        $asignacion->load('curso', 'seccion.grado.nivel', 'unidades.avances');

        return response()->json(['ok' => true, 'mensaje' => '', 'data' => [
            'curso' => $asignacion->curso->nombre,
            'seccion' => $asignacion->seccion->nombre_completo,
            'unidades' => $asignacion->unidades->map(fn ($u) => [
                'id' => $u->id,
                'numero' => $u->numero,
                'titulo' => $u->titulo,
                'fecha_inicio' => $u->fecha_inicio->toDateString(),
                'fecha_fin' => $u->fecha_fin->toDateString(),
                'porcentaje' => (float) $u->porcentaje_avance,
                'estado' => $u->estado,
                'retrasada' => $u->retrasada,
                'avances' => $u->avances->take(5)->map(fn ($a) => [
                    'fecha' => $a->fecha->toDateString(),
                    'porcentaje' => (float) $a->porcentaje,
                    'actividades' => $a->actividades,
                ])->values(),
            ])->values(),
        ]]);
    }

    public function registrarAvance(Request $request, UnidadDidactica $unidad)
    {
        $d = $request->validate([
            'porcentaje' => ['required', 'numeric', 'min:0', 'max:100'],
            'actividades' => ['required', 'string', 'min:5', 'max:2000'],
            'observaciones' => ['nullable', 'string', 'max:255'],
        ]);
        $avance = $this->servicio->registrarAvance($unidad, $d, $request->user());

        return response()->json(['ok' => true, 'mensaje' => 'Avance registrado.', 'data' => [
            'id' => $avance->id,
            'porcentaje' => (float) $avance->porcentaje,
        ]], 201);
    }

    private static function marcacion(AsistenciaDocente $r): array
    {
        return [
            'fecha' => $r->fecha->toDateString(),
            'entrada' => $r->hora_entrada ? substr($r->hora_entrada, 0, 5) : null,
            'salida' => $r->hora_salida ? substr($r->hora_salida, 0, 5) : null,
            'estado' => $r->estado,
            'origen' => $r->origen,
        ];
    }
}
