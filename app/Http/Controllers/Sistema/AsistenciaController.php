<?php

namespace App\Http\Controllers\Sistema;

use App\Http\Controllers\Controller;
use App\Models\AsistenciaAlumno;
use App\Models\AsistenciaDocente;
use App\Models\Auditoria;
use App\Models\Docente;
use App\Models\Seccion;
use App\Services\AcademicoService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * CU-16 Registrar asistencia de alumnos, CU-17 Registrar asistencia docente.
 * RF-ASA-01, RF-ASA-02, RF-ASD-01, RF-ASD-03, RF-ASD-04.
 */
class AsistenciaController extends Controller
{
    public function __construct(private AcademicoService $servicio)
    {
    }

    public function alumnos(Request $request)
    {
        $usuario = $request->user();
        $secciones = $this->servicio->seccionesPermitidas($usuario);
        $fecha = $request->input('fecha', today()->toDateString());
        $seccion = $request->filled('seccion_id') ? $secciones->firstWhere('id', (int) $request->seccion_id) : null;
        $lista = $seccion ? $this->servicio->listaAsistencia($seccion, $fecha) : collect();

        return view('sistema.asistencia.alumnos', [
            'secciones' => $secciones,
            'seccion' => $seccion,
            'fecha' => $fecha,
            'lista' => $lista,
            'estados' => AsistenciaAlumno::ESTADOS,
            'puedeRegistrar' => $usuario->tienePermiso('asistencia.registrar'),
        ]);
    }

    public function guardarAlumnos(Request $request)
    {
        $datos = $request->validate([
            'seccion_id' => ['required', 'exists:secciones,id'],
            'fecha' => ['required', 'date'],
            'asistencia' => ['required', 'array'],
            'asistencia.*.estado' => ['nullable', Rule::in(AsistenciaAlumno::ESTADOS)],
            'asistencia.*.observacion' => ['nullable', 'max:200'],
        ]);
        $seccion = Seccion::findOrFail($datos['seccion_id']);
        $n = $this->servicio->registrarAsistenciaAlumnos($seccion, $datos['fecha'], $datos['asistencia'], $request->user());

        return redirect()->route('sistema.asistencia.alumnos', ['seccion_id' => $seccion->id, 'fecha' => $datos['fecha']])
            ->with('ok', "Asistencia guardada ({$n} alumnos).");
    }

    public function docentes(Request $request)
    {
        $fecha = $request->input('fecha', today()->toDateString());
        $registros = AsistenciaDocente::whereDate('fecha', $fecha)->get()->keyBy('docente_id');
        $docentes = Docente::where('estado', 'activo')->orderBy('apellidos')->get();

        return view('sistema.asistencia.docentes', [
            'fecha' => $fecha,
            'docentes' => $docentes,
            'registros' => $registros,
            'estados' => AsistenciaDocente::ESTADOS,
        ]);
    }

    /** RF-ASD-03: registro manual de falta o justificación por la dirección/secretaría. */
    public function guardarDocente(Request $request)
    {
        $d = $request->validate([
            'docente_id' => ['required', 'exists:docentes,id'],
            'fecha' => ['required', 'date', 'before_or_equal:today'],
            'estado' => ['required', Rule::in(AsistenciaDocente::ESTADOS)],
            'observacion' => ['nullable', 'max:200'],
        ]);
        $registro = AsistenciaDocente::updateOrCreate(
            ['docente_id' => $d['docente_id'], 'fecha' => $d['fecha']],
            ['estado' => $d['estado'], 'observacion' => $d['observacion'] ?? null, 'origen' => 'web']
        );
        Auditoria::registrar('asistencia_docente', 'asistencia_docentes', $registro, "{$d['fecha']}: {$d['estado']}");

        return back()->with('ok', 'Asistencia del docente actualizada.');
    }

    /** RF-ASD-01: marcación del propio docente desde el sistema web. */
    public function marcar(Request $request)
    {
        $request->validate(['tipo' => ['required', Rule::in(['entrada', 'salida'])]]);
        $docente = $request->user()->docente;
        if (! $docente) {
            return back()->withErrors(['tipo' => 'Su usuario no está vinculado a un docente.']);
        }
        $r = $this->servicio->marcarDocente($docente, $request->tipo, 'web');

        return back()->with('ok', $request->tipo === 'entrada'
            ? 'Entrada registrada a las '.substr($r->hora_entrada, 0, 5).' ('.$r->estado.').'
            : 'Salida registrada a las '.substr($r->hora_salida, 0, 5).'.');
    }
}
