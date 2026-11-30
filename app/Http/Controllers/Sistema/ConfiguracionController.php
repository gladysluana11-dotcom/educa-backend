<?php

namespace App\Http\Controllers\Sistema;

use App\Http\Controllers\Controller;
use App\Models\AnioEscolar;
use App\Models\Asignacion;
use App\Models\Auditoria;
use App\Models\Colegio;
use App\Models\Curso;
use App\Models\Docente;
use App\Models\Grado;
use App\Models\Nivel;
use App\Models\Seccion;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

/**
 * CU-06 Configurar institución y estructura académica. RF-CFG-01..04, RF-CFG-06, RN-21.
 */
class ConfiguracionController extends Controller
{
    public function colegio()
    {
        return view('sistema.configuracion.colegio', ['colegio' => Colegio::actual()]);
    }

    public function actualizarColegio(Request $request)
    {
        $datos = $request->validate([
            'nombre' => ['required', 'max:150'],
            'ruc' => ['nullable', 'digits:11'],
            'codigo_modular' => ['nullable', 'max:20'],
            'direccion' => ['nullable', 'max:200'],
            'distrito' => ['nullable', 'max:80'],
            'telefono' => ['nullable', 'max:20'],
            'email' => ['nullable', 'email', 'max:150'],
            'director' => ['nullable', 'max:150'],
            'lema' => ['nullable', 'max:200'],
            'mision' => ['nullable', 'max:2000'],
            'vision' => ['nullable', 'max:2000'],
            'hora_ingreso_docente' => ['required', 'date_format:H:i'],
            'tolerancia_minutos' => ['required', 'integer', 'min:0', 'max:120'],
        ]);
        $colegio = Colegio::actual();
        $colegio->update($datos);
        Auditoria::registrar('actualizar', 'configuracion', $colegio, 'Datos institucionales');

        return back()->with('ok', 'Datos institucionales actualizados.');
    }

    // ---------------- Años escolares ----------------
    public function anios()
    {
        return view('sistema.configuracion.anios', ['anios' => AnioEscolar::orderByDesc('anio')->get()]);
    }

    public function guardarAnio(Request $request)
    {
        $datos = $request->validate([
            'anio' => ['required', 'integer', 'min:2020', 'max:2100', 'unique:anios_escolares,anio'],
            'fecha_inicio' => ['required', 'date'],
            'fecha_fin' => ['required', 'date', 'after:fecha_inicio'],
        ]);
        $anio = AnioEscolar::create($datos + ['estado' => 'planificado']);
        Auditoria::registrar('crear', 'configuracion', $anio, "Año {$anio->anio}");

        return back()->with('ok', 'Año escolar registrado.');
    }

    /** RN-21: solo un año escolar activo. */
    public function activarAnio(AnioEscolar $anio)
    {
        DB::transaction(function () use ($anio) {
            AnioEscolar::where('estado', 'activo')->where('id', '!=', $anio->id)->update(['estado' => 'cerrado']);
            $anio->update(['estado' => 'activo']);
        });
        Auditoria::registrar('activar', 'configuracion', $anio, "Año {$anio->anio}");

        return back()->with('ok', "El año {$anio->anio} es ahora el año escolar activo.");
    }

    public function cerrarAnio(AnioEscolar $anio)
    {
        $anio->update(['estado' => 'cerrado']);
        Auditoria::registrar('cerrar', 'configuracion', $anio, "Año {$anio->anio}");

        return back()->with('ok', "El año {$anio->anio} fue cerrado.");
    }

    // ---------------- Grados y secciones ----------------
    public function estructura(Request $request)
    {
        $anios = AnioEscolar::orderByDesc('anio')->get();
        $anioId = $request->integer('anio_escolar_id') ?: (AnioEscolar::activo()?->id ?? $anios->first()?->id);
        $niveles = Nivel::with(['grados.secciones' => fn ($q) => $q->where('anio_escolar_id', $anioId)->withCount([
            'matriculas as ocupadas' => fn ($m) => $m->whereIn('estado', ['pre_matricula', 'confirmada']),
        ])])->orderBy('orden')->get();

        return view('sistema.configuracion.estructura', compact('anios', 'anioId', 'niveles'));
    }

    public function guardarGrado(Request $request)
    {
        $datos = $request->validate([
            'nivel_id' => ['required', 'exists:niveles,id'],
            'nombre' => ['required', 'max:40', Rule::unique('grados')->where('nivel_id', $request->nivel_id)],
            'orden' => ['required', 'integer', 'min:1', 'max:20'],
        ]);
        Grado::create($datos);

        return back()->with('ok', 'Grado registrado.');
    }

    public function guardarSeccion(Request $request)
    {
        $datos = $request->validate([
            'grado_id' => ['required', 'exists:grados,id'],
            'anio_escolar_id' => ['required', 'exists:anios_escolares,id'],
            'nombre' => ['required', 'max:5', Rule::unique('secciones')->where('grado_id', $request->grado_id)->where('anio_escolar_id', $request->anio_escolar_id)],
            'vacantes' => ['required', 'integer', 'min:1', 'max:60'],
            'turno' => ['required', Rule::in(['manana', 'tarde'])],
        ]);
        $seccion = Seccion::create($datos);
        Auditoria::registrar('crear', 'configuracion', $seccion, 'Sección '.$seccion->nombre);

        return back()->with('ok', 'Sección registrada.');
    }

    public function actualizarSeccion(Request $request, Seccion $seccion)
    {
        $ocupadas = $seccion->matriculas()->whereIn('estado', ['pre_matricula', 'confirmada'])->count();
        $datos = $request->validate([
            'vacantes' => ['required', 'integer', 'min:'.max(1, $ocupadas), 'max:60'],
            'turno' => ['required', Rule::in(['manana', 'tarde'])],
        ], ['vacantes.min' => "Las vacantes no pueden ser menores a las matrículas vigentes ({$ocupadas})."]);
        $seccion->update($datos);

        return back()->with('ok', 'Sección actualizada.');
    }

    // ---------------- Cursos ----------------
    public function cursos()
    {
        return view('sistema.configuracion.cursos', [
            'niveles' => Nivel::with(['cursos' => fn ($q) => $q->orderBy('nombre')])->orderBy('orden')->get(),
        ]);
    }

    public function guardarCurso(Request $request)
    {
        $datos = $request->validate([
            'nivel_id' => ['required', 'exists:niveles,id'],
            'nombre' => ['required', 'max:80', Rule::unique('cursos')->where('nivel_id', $request->nivel_id)],
            'horas_semanales' => ['required', 'integer', 'min:1', 'max:20'],
        ]);
        Curso::create($datos);

        return back()->with('ok', 'Curso registrado.');
    }

    public function eliminarCurso(Curso $curso)
    {
        if (Asignacion::where('curso_id', $curso->id)->exists()) {
            return back()->withErrors(['curso' => 'No se puede eliminar: el curso tiene docentes asignados.']);
        }
        $curso->delete();

        return back()->with('ok', 'Curso eliminado.');
    }

    // ---------------- Asignaciones docentes ----------------
    public function asignaciones(Request $request)
    {
        $anio = AnioEscolar::activo();
        $asignaciones = Asignacion::with('docente', 'curso', 'seccion.grado.nivel')
            ->whereHas('seccion', fn ($q) => $q->where('anio_escolar_id', $anio?->id ?? 0))
            ->get()
            ->sortBy(fn ($a) => $a->seccion->grado->nivel->orden.'-'.$a->seccion->grado->orden.'-'.$a->seccion->nombre.'-'.$a->curso->nombre);
        $secciones = Seccion::with('grado.nivel')->where('anio_escolar_id', $anio?->id ?? 0)->get()
            ->sortBy(fn ($s) => $s->grado->nivel->orden.'-'.$s->grado->orden.'-'.$s->nombre);

        return view('sistema.configuracion.asignaciones', [
            'anio' => $anio,
            'asignaciones' => $asignaciones,
            'secciones' => $secciones,
            'docentes' => Docente::where('estado', 'activo')->orderBy('apellidos')->get(),
            'cursos' => Curso::with('nivel')->orderBy('nivel_id')->orderBy('nombre')->get(),
        ]);
    }

    public function guardarAsignacion(Request $request)
    {
        $datos = $request->validate([
            'docente_id' => ['required', 'exists:docentes,id'],
            'curso_id' => ['required', 'exists:cursos,id'],
            'seccion_id' => ['required', 'exists:secciones,id', Rule::unique('asignaciones')->where('curso_id', $request->curso_id)],
        ], ['seccion_id.unique' => 'El curso ya tiene un docente asignado en esa sección.']);

        $seccion = Seccion::with('grado')->find($datos['seccion_id']);
        $curso = Curso::find($datos['curso_id']);
        if ((int) $curso->nivel_id !== (int) $seccion->grado->nivel_id) {
            return back()->withErrors(['curso_id' => 'El curso no corresponde al nivel de la sección.'])->withInput();
        }

        $asignacion = Asignacion::create($datos);
        Auditoria::registrar('crear', 'configuracion', $asignacion, 'Asignación docente');

        return back()->with('ok', 'Asignación registrada.');
    }

    public function eliminarAsignacion(Asignacion $asignacion)
    {
        if ($asignacion->unidades()->exists()) {
            return back()->withErrors(['asignacion' => 'No se puede eliminar: la asignación ya tiene unidades didácticas registradas.']);
        }
        $asignacion->delete();

        return back()->with('ok', 'Asignación eliminada.');
    }
}
