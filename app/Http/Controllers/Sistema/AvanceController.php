<?php

namespace App\Http\Controllers\Sistema;

use App\Http\Controllers\Controller;
use App\Models\AnioEscolar;
use App\Models\Asignacion;
use App\Models\Rol;
use App\Models\UnidadDidactica;
use App\Services\AcademicoService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * CU-18 Registrar avance de unidades didácticas. RF-AVA-01..04, RN-13, RN-14.
 */
class AvanceController extends Controller
{
    public function index(Request $request)
    {
        $usuario = $request->user();
        $anio = AnioEscolar::activo();
        $asignaciones = Asignacion::with('docente', 'curso', 'seccion.grado.nivel', 'unidades')
            ->whereHas('seccion', fn ($q) => $q->where('anio_escolar_id', $anio?->id ?? 0))
            ->when($usuario->esRol(Rol::DOCENTE), fn ($q) => $q->where('docente_id', $usuario->docente?->id ?? 0))
            ->get()
            ->sortBy(fn ($a) => $a->seccion->grado->nivel->orden.'-'.$a->seccion->grado->orden.'-'.$a->seccion->nombre.'-'.$a->curso->nombre);

        return view('sistema.avances.index', compact('asignaciones'));
    }

    public function show(Request $request, Asignacion $asignacion)
    {
        $this->autorizar($request, $asignacion);
        $asignacion->load('docente', 'curso', 'seccion.grado.nivel', 'unidades.avances.usuario');

        return view('sistema.avances.show', compact('asignacion'));
    }

    public function guardarUnidad(Request $request, Asignacion $asignacion)
    {
        $this->autorizar($request, $asignacion);
        $d = $request->validate([
            'numero' => ['required', 'integer', 'min:1', 'max:20', Rule::unique('unidades_didacticas')->where('asignacion_id', $asignacion->id)],
            'titulo' => ['required', 'max:150'],
            'fecha_inicio' => ['required', 'date'],
            'fecha_fin' => ['required', 'date', 'after_or_equal:fecha_inicio'],
        ]);
        $asignacion->unidades()->create($d + ['porcentaje_avance' => 0, 'estado' => 'pendiente']);

        return back()->with('ok', 'Unidad didáctica registrada.');
    }

    public function registrarAvance(Request $request, UnidadDidactica $unidad, AcademicoService $servicio)
    {
        $d = $request->validate([
            'porcentaje' => ['required', 'numeric', 'min:0', 'max:100'],
            'actividades' => ['required', 'min:5', 'max:2000'],
            'observaciones' => ['nullable', 'max:255'],
            'fecha' => ['nullable', 'date', 'before_or_equal:today'],
        ]);
        $servicio->registrarAvance($unidad, $d, $request->user());

        return back()->with('ok', 'Avance registrado.');
    }

    /** RN-14: un docente solo accede a sus propias asignaciones. */
    private function autorizar(Request $request, Asignacion $asignacion): void
    {
        $u = $request->user();
        if ($u->esRol(Rol::DOCENTE) && (int) $asignacion->docente_id !== (int) ($u->docente?->id ?? 0)) {
            abort(403, 'RN-14: la asignación no le pertenece.');
        }
    }
}
