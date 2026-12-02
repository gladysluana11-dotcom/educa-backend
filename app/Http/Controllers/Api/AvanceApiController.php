<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Api\Concerns\RespondeJson;
use App\Http\Controllers\Controller;
use App\Models\AnioEscolar;
use App\Models\Asignacion;
use App\Models\Rol;
use App\Models\UnidadDidactica;
use App\Services\AcademicoService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class AvanceApiController extends Controller
{
    use RespondeJson;

    public function __construct(private AcademicoService $academico) {}

    public function index(Request $request)
    {
        $usuario = $request->user();
        $anio = AnioEscolar::activo();
        $asignaciones = Asignacion::with('docente', 'curso', 'seccion.grado.nivel', 'unidades')
            ->whereHas('seccion', fn ($query) => $query->where('anio_escolar_id', $anio?->id ?? 0))
            ->when($usuario->esRol(Rol::DOCENTE), fn ($query) => $query->where('docente_id', $usuario->docente?->id ?? 0))
            ->get()
            ->sortBy(fn ($item) => $item->seccion->grado->nivel->orden.'-'.$item->seccion->grado->orden.'-'.$item->seccion->nombre.'-'.$item->curso->nombre)
            ->map(fn (Asignacion $item) => [
                'id' => $item->id,
                'seccion' => $item->seccion->nombre_completo,
                'curso' => $item->curso->nombre,
                'docente' => $item->docente->nombre_completo,
                'unidades' => $item->unidades->count(),
                'avance_promedio' => $item->unidades->count() ? round($item->unidades->avg(fn ($unit) => (float) $unit->porcentaje_avance), 1) : 0,
                'retrasadas' => $item->unidades->filter(fn ($unit) => $unit->retrasada)->count(),
            ])->values();

        return $this->ok(['anio' => $anio?->anio, 'asignaciones' => $asignaciones]);
    }

    public function show(Request $request, Asignacion $asignacion)
    {
        $this->autorizar($request, $asignacion);
        $asignacion->load('docente', 'curso', 'seccion.grado.nivel', 'unidades.avances.usuario');

        return $this->ok([
            'id' => $asignacion->id,
            'curso' => $asignacion->curso->nombre,
            'seccion' => $asignacion->seccion->nombre_completo,
            'docente' => $asignacion->docente->nombre_completo,
            'unidades' => $asignacion->unidades->map(fn (UnidadDidactica $unidad) => self::filaUnidad($unidad))->values(),
        ]);
    }

    public function guardarUnidad(Request $request, Asignacion $asignacion)
    {
        $this->autorizar($request, $asignacion);
        $datos = $request->validate([
            'numero' => ['required', 'integer', 'min:1', 'max:20', Rule::unique('unidades_didacticas')->where('asignacion_id', $asignacion->id)],
            'titulo' => ['required', 'string', 'max:150'],
            'fecha_inicio' => ['required', 'date'],
            'fecha_fin' => ['required', 'date', 'after_or_equal:fecha_inicio'],
        ]);
        $unidad = $this->academico->guardarUnidad($asignacion, $datos);

        return $this->ok(self::filaUnidad($unidad), 'Unidad didáctica registrada.', status: 201);
    }

    public function registrarAvance(Request $request, UnidadDidactica $unidad)
    {
        $datos = $request->validate([
            'porcentaje' => ['required', 'numeric', 'min:0', 'max:100'],
            'actividades' => ['required', 'string', 'min:5', 'max:2000'],
            'observaciones' => ['nullable', 'string', 'max:255'],
            'fecha' => ['nullable', 'date', 'before_or_equal:today'],
        ]);
        $this->autorizar($request, $unidad->asignacion);
        $avance = $this->academico->registrarAvance($unidad, $datos, $request->user());

        return $this->ok(['id' => $avance->id, 'porcentaje' => (float) $avance->porcentaje], 'Avance registrado.', status: 201);
    }

    private function autorizar(Request $request, Asignacion $asignacion): void
    {
        $usuario = $request->user();
        if ($usuario->esRol(Rol::DOCENTE) && (int) $asignacion->docente_id !== (int) ($usuario->docente?->id ?? 0)) {
            abort(403, 'RN-14: la asignación no le pertenece.');
        }
    }

    private static function filaUnidad(UnidadDidactica $unidad): array
    {
        return [
            'id' => $unidad->id,
            'numero' => $unidad->numero,
            'titulo' => $unidad->titulo,
            'fecha_inicio' => $unidad->fecha_inicio->toDateString(),
            'fecha_fin' => $unidad->fecha_fin->toDateString(),
            'porcentaje' => (float) $unidad->porcentaje_avance,
            'estado' => $unidad->estado,
            'retrasada' => $unidad->retrasada,
            'avances' => $unidad->relationLoaded('avances') ? $unidad->avances->map(fn ($avance) => [
                'id' => $avance->id,
                'fecha' => $avance->fecha->toDateString(),
                'porcentaje' => (float) $avance->porcentaje,
                'actividades' => $avance->actividades,
                'observaciones' => $avance->observaciones,
                'usuario' => $avance->usuario?->name,
            ])->values() : [],
        ];
    }
}
