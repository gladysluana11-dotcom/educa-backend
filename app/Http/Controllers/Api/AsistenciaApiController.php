<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Api\Concerns\RespondeJson;
use App\Http\Controllers\Controller;
use App\Models\AsistenciaAlumno;
use App\Models\AsistenciaDocente;
use App\Models\Docente;
use App\Models\Seccion;
use App\Services\AcademicoService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class AsistenciaApiController extends Controller
{
    use RespondeJson;

    public function __construct(private AcademicoService $academico) {}

    public function alumnos(Request $request)
    {
        $datos = $request->validate([
            'seccion_id' => ['nullable', 'integer', 'exists:secciones,id'],
            'fecha' => ['nullable', 'date', 'before_or_equal:today'],
        ]);
        $fecha = $datos['fecha'] ?? today()->toDateString();
        $secciones = $this->academico->seccionesPermitidas($request->user());
        $seccion = isset($datos['seccion_id']) ? $secciones->firstWhere('id', (int) $datos['seccion_id']) : null;
        $lista = $seccion ? $this->academico->listaAsistencia($seccion, $fecha) : collect();

        return $this->ok([
            'secciones' => $secciones->map(fn (Seccion $item) => ['id' => $item->id, 'nombre' => $item->nombre_completo])->values(),
            'seccion_id' => $seccion?->id,
            'seccion' => $seccion?->nombre_completo,
            'fecha' => $fecha,
            'estados' => AsistenciaAlumno::ESTADOS,
            'alumnos' => $lista->values(),
            'puede_registrar' => $request->user()->tienePermiso('asistencia.registrar'),
        ]);
    }

    public function guardarAlumnos(Request $request)
    {
        $datos = $request->validate([
            'seccion_id' => ['required', 'exists:secciones,id'],
            'fecha' => ['required', 'date', 'before_or_equal:today'],
            'asistencia' => ['required', 'array'],
            'asistencia.*.estado' => ['nullable', Rule::in(AsistenciaAlumno::ESTADOS)],
            'asistencia.*.observacion' => ['nullable', 'max:200'],
        ]);
        $seccion = Seccion::findOrFail($datos['seccion_id']);
        $cantidad = $this->academico->registrarAsistenciaAlumnos(
            $seccion,
            $datos['fecha'],
            $datos['asistencia'],
            $request->user()
        );

        return $this->ok(['registrados' => $cantidad], "Asistencia guardada ({$cantidad} alumnos).");
    }

    public function docentes(Request $request)
    {
        $datos = $request->validate(['fecha' => ['nullable', 'date', 'before_or_equal:today']]);
        $fecha = $datos['fecha'] ?? today()->toDateString();
        $registros = AsistenciaDocente::whereDate('fecha', $fecha)->get()->keyBy('docente_id');
        $docentes = Docente::where('estado', 'activo')->orderBy('apellidos')->get();

        return $this->ok([
            'fecha' => $fecha,
            'estados' => AsistenciaDocente::ESTADOS,
            'docentes' => $docentes->map(fn (Docente $docente) => [
                'id' => $docente->id,
                'nombre' => $docente->nombre_completo,
                'registro' => ($registro = $registros->get($docente->id)) ? self::marcacion($registro) : null,
            ])->values(),
        ]);
    }

    public function guardarDocente(Request $request)
    {
        $datos = $request->validate([
            'docente_id' => ['required', 'exists:docentes,id'],
            'fecha' => ['required', 'date', 'before_or_equal:today'],
            'estado' => ['required', Rule::in(AsistenciaDocente::ESTADOS)],
            'observacion' => ['nullable', 'max:200'],
        ]);
        $registro = $this->academico->registrarAsistenciaDocenteManual($datos);

        return $this->ok(self::marcacion($registro), 'Asistencia del docente actualizada.');
    }

    public function miAsistencia(Request $request)
    {
        $docente = $request->user()->docente;
        abort_unless($docente, 403, 'Su usuario no está vinculado a un docente.');
        $registros = AsistenciaDocente::where('docente_id', $docente->id)->orderByDesc('fecha')->limit(30)->get();
        $hoy = $registros->first(fn ($registro) => $registro->fecha->isToday());

        return $this->ok([
            'hoy' => $hoy ? self::marcacion($hoy) : null,
            'historial' => $registros->map(fn ($registro) => self::marcacion($registro))->values(),
        ]);
    }

    public function marcar(Request $request)
    {
        $datos = $request->validate(['tipo' => ['required', Rule::in(['entrada', 'salida'])]]);
        $docente = $request->user()->docente;
        abort_unless($docente, 403, 'Su usuario no está vinculado a un docente.');
        $registro = $this->academico->marcarDocente($docente, $datos['tipo'], 'web');
        $mensaje = $datos['tipo'] === 'entrada'
            ? 'Entrada registrada a las '.substr($registro->hora_entrada, 0, 5).' ('.$registro->estado.').'
            : 'Salida registrada a las '.substr($registro->hora_salida, 0, 5).'.';

        return $this->ok(self::marcacion($registro), $mensaje);
    }

    private static function marcacion(AsistenciaDocente $registro): array
    {
        return [
            'fecha' => $registro->fecha->toDateString(),
            'entrada' => $registro->hora_entrada ? substr($registro->hora_entrada, 0, 5) : null,
            'salida' => $registro->hora_salida ? substr($registro->hora_salida, 0, 5) : null,
            'estado' => $registro->estado,
            'origen' => $registro->origen,
            'observacion' => $registro->observacion,
        ];
    }
}
