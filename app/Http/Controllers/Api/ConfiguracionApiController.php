<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Api\Concerns\RespondeJson;
use App\Http\Controllers\Controller;
use App\Models\AnioEscolar;
use App\Models\Asignacion;
use App\Models\Auditoria;
use App\Models\Colegio;
use App\Models\Curso;
use App\Models\Docente;
use App\Models\Grado;
use App\Models\Nivel;
use App\Models\Rol;
use App\Models\Seccion;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class ConfiguracionApiController extends Controller
{
    use RespondeJson;

    public function colegio()
    {
        return $this->ok(Colegio::actual());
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

        return $this->ok($colegio->fresh(), 'Datos institucionales actualizados.');
    }

    public function anios()
    {
        return $this->ok(AnioEscolar::orderByDesc('anio')->get());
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

        return $this->ok($anio, 'Año escolar registrado.', null, 201);
    }

    public function activarAnio(AnioEscolar $anio)
    {
        DB::transaction(function () use ($anio) {
            AnioEscolar::where('estado', 'activo')->where('id', '!=', $anio->id)->update(['estado' => 'cerrado']);
            $anio->update(['estado' => 'activo']);
        });
        Auditoria::registrar('activar', 'configuracion', $anio, "Año {$anio->anio}");

        return $this->ok($anio->fresh(), "El año {$anio->anio} es ahora el año escolar activo.");
    }

    public function cerrarAnio(AnioEscolar $anio)
    {
        $anio->update(['estado' => 'cerrado']);
        Auditoria::registrar('cerrar', 'configuracion', $anio, "Año {$anio->anio}");

        return $this->ok($anio->fresh(), "El año {$anio->anio} fue cerrado.");
    }

    public function estructura(Request $request)
    {
        $anios = AnioEscolar::orderByDesc('anio')->get();
        $anioId = $request->integer('anio_escolar_id') ?: (AnioEscolar::activo()?->id ?? $anios->first()?->id);
        $niveles = Nivel::with(['grados.secciones' => fn ($query) => $query
            ->where('anio_escolar_id', $anioId ?? 0)
            ->withCount(['matriculas as ocupadas' => fn ($m) => $m->whereIn('estado', ['pre_matricula', 'confirmada'])])])
            ->orderBy('orden')->get();

        return $this->ok([
            'anios' => $anios,
            'anio_escolar_id' => $anioId,
            'niveles' => $niveles->map(fn ($nivel) => [
                'id' => $nivel->id, 'nombre' => $nivel->nombre,
                'grados' => $nivel->grados->map(fn ($grado) => [
                    'id' => $grado->id, 'nombre' => $grado->nombre, 'orden' => $grado->orden,
                    'secciones' => $grado->secciones->map(fn ($seccion) => [
                        'id' => $seccion->id, 'nombre' => $seccion->nombre,
                        'turno' => $seccion->turno, 'vacantes' => $seccion->vacantes,
                        'ocupadas' => $seccion->ocupadas,
                    ])->values(),
                ])->values(),
            ])->values(),
        ]);
    }

    public function guardarGrado(Request $request)
    {
        $datos = $request->validate([
            'nivel_id' => ['required', 'exists:niveles,id'],
            'nombre' => ['required', 'max:40', Rule::unique('grados')->where('nivel_id', $request->nivel_id)],
            'orden' => ['required', 'integer', 'min:1', 'max:20'],
        ]);
        $grado = Grado::create($datos);

        return $this->ok($grado, 'Grado registrado.', null, 201);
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

        return $this->ok($seccion, 'Sección registrada.', null, 201);
    }

    public function actualizarSeccion(Request $request, Seccion $seccion)
    {
        $ocupadas = $seccion->matriculas()->whereIn('estado', ['pre_matricula', 'confirmada'])->count();
        $datos = $request->validate([
            'vacantes' => ['required', 'integer', 'min:'.max(1, $ocupadas), 'max:60'],
            'turno' => ['required', Rule::in(['manana', 'tarde'])],
        ], ['vacantes.min' => "Las vacantes no pueden ser menores a las matrículas vigentes ({$ocupadas})."]);
        $seccion->update($datos);

        return $this->ok($seccion->fresh(), 'Sección actualizada.');
    }

    public function cursos()
    {
        return $this->ok(Nivel::with(['cursos' => fn ($query) => $query->orderBy('nombre')])->orderBy('orden')->get()
            ->map(fn ($nivel) => [
                'id' => $nivel->id, 'nombre' => $nivel->nombre,
                'cursos' => $nivel->cursos->map(fn ($curso) => [
                    'id' => $curso->id, 'nombre' => $curso->nombre, 'horas_semanales' => $curso->horas_semanales,
                ])->values(),
            ])->values());
    }

    public function guardarCurso(Request $request)
    {
        $datos = $request->validate([
            'nivel_id' => ['required', 'exists:niveles,id'],
            'nombre' => ['required', 'max:80', Rule::unique('cursos')->where('nivel_id', $request->nivel_id)],
            'horas_semanales' => ['required', 'integer', 'min:1', 'max:20'],
        ]);

        return $this->ok(Curso::create($datos), 'Curso registrado.', null, 201);
    }

    public function eliminarCurso(Curso $curso)
    {
        if (Asignacion::where('curso_id', $curso->id)->exists()) {
            throw ValidationException::withMessages(['curso' => 'No se puede eliminar: el curso tiene docentes asignados.']);
        }
        $curso->delete();

        return $this->ok(null, 'Curso eliminado.');
    }

    public function asignaciones()
    {
        $anio = AnioEscolar::activo();
        $asignaciones = Asignacion::with('docente', 'curso', 'seccion.grado.nivel')
            ->whereHas('seccion', fn ($query) => $query->where('anio_escolar_id', $anio?->id ?? 0))
            ->get()
            ->sortBy(fn ($item) => $item->seccion->grado->nivel->orden.'-'.$item->seccion->grado->orden.'-'.$item->seccion->nombre.'-'.$item->curso->nombre)
            ->values()
            ->map(fn ($item) => [
                'id' => $item->id, 'docente_id' => $item->docente_id,
                'docente' => $item->docente->nombre_completo, 'curso_id' => $item->curso_id,
                'curso' => $item->curso->nombre, 'seccion_id' => $item->seccion_id,
                'seccion' => $item->seccion->nombre_completo,
            ]);

        return $this->ok([
            'anio_activo' => $anio ? ['id' => $anio->id, 'anio' => $anio->anio] : null,
            'asignaciones' => $asignaciones,
            'secciones' => Seccion::with('grado.nivel')->where('anio_escolar_id', $anio?->id ?? 0)->get()
                ->map(fn ($section) => [
                    'id' => $section->id, 'nombre' => $section->nombre_completo,
                    'nivel_id' => $section->grado->nivel_id,
                ])->values(),
            'docentes' => Docente::where('estado', 'activo')->orderBy('apellidos')->get()
                ->map(fn ($docente) => ['id' => $docente->id, 'nombre' => $docente->nombre_completo])->values(),
            'cursos' => Curso::with('nivel')->orderBy('nivel_id')->orderBy('nombre')->get()
                ->map(fn ($curso) => ['id' => $curso->id, 'nivel_id' => $curso->nivel_id, 'nombre' => $curso->nivel->nombre.' · '.$curso->nombre])->values(),
        ]);
    }

    public function guardarAsignacion(Request $request)
    {
        $datos = $request->validate([
            'docente_id' => ['required', 'exists:docentes,id'],
            'curso_id' => ['required', 'exists:cursos,id'],
            'seccion_id' => ['required', 'exists:secciones,id', Rule::unique('asignaciones')->where('curso_id', $request->curso_id)],
        ], ['seccion_id.unique' => 'El curso ya tiene un docente asignado en esa sección.']);
        $seccion = Seccion::with('grado')->findOrFail($datos['seccion_id']);
        $curso = Curso::findOrFail($datos['curso_id']);
        if ((int) $curso->nivel_id !== (int) $seccion->grado->nivel_id) {
            throw ValidationException::withMessages(['curso_id' => 'El curso no corresponde al nivel de la sección.']);
        }
        $asignacion = Asignacion::create($datos);
        Auditoria::registrar('crear', 'configuracion', $asignacion, 'Asignación docente');

        return $this->ok(['id' => $asignacion->id], 'Asignación registrada.', null, 201);
    }

    public function eliminarAsignacion(Asignacion $asignacion)
    {
        if ($asignacion->unidades()->exists()) {
            throw ValidationException::withMessages(['asignacion' => 'No se puede eliminar: la asignación ya tiene unidades didácticas registradas.']);
        }
        $asignacion->delete();

        return $this->ok(null, 'Asignación eliminada.');
    }

    public function docentes(Request $request)
    {
        $p = Docente::with('usuario')->withCount('asignaciones')
            ->when($request->filled('q'), fn ($query) => $query->where(fn ($w) => $w
                ->where('apellidos', 'like', '%'.$request->q.'%')
                ->orWhere('nombres', 'like', '%'.$request->q.'%')
                ->orWhere('dni', $request->q)))
            ->orderBy('apellidos')->paginate(15);

        return $this->paginado($p, fn ($docente) => [
            'id' => $docente->id, 'dni' => $docente->dni, 'nombres' => $docente->nombres,
            'apellidos' => $docente->apellidos, 'nombre' => $docente->nombre_completo,
            'especialidad' => $docente->especialidad, 'telefono' => $docente->telefono,
            'email' => $docente->email, 'estado' => $docente->estado,
            'usuario_id' => $docente->user_id, 'asignaciones' => $docente->asignaciones_count,
        ]);
    }

    public function guardarDocente(Request $request)
    {
        $datos = $this->validarDocente($request);
        $crearAcceso = $request->boolean('crear_acceso');
        $docente = DB::transaction(function () use ($datos, $crearAcceso) {
            $userId = null;
            if ($crearAcceso) {
                $usuario = User::create([
                    'rol_id' => Rol::where('nombre', Rol::DOCENTE)->value('id'),
                    'name' => $datos['nombres'].' '.$datos['apellidos'],
                    'email' => $datos['email'],
                    'password' => $datos['dni'],
                    'estado' => 'activo',
                ]);
                $userId = $usuario->id;
            }

            return Docente::create($datos + ['user_id' => $userId]);
        });
        Auditoria::registrar('crear', 'docentes', $docente, $docente->nombre_completo);

        return $this->ok(['id' => $docente->id, 'email' => $docente->email, 'tiene_acceso' => (bool) $docente->user_id],
            $docente->user_id ? 'Docente registrado. El acceso inicial usa su DNI como contraseña; debe cambiarla al ingresar.' : 'Docente registrado.',
            null, 201);
    }

    public function actualizarDocente(Request $request, Docente $docente)
    {
        $datos = $this->validarDocente($request, $docente);
        $docente->update($datos);
        if ($docente->usuario) {
            $docente->usuario->update(['name' => $docente->nombres.' '.$docente->apellidos, 'estado' => $docente->estado]);
        }
        Auditoria::registrar('actualizar', 'docentes', $docente, $docente->nombre_completo);

        return $this->ok(['id' => $docente->id], 'Docente actualizado.');
    }

    private function validarDocente(Request $request, ?Docente $docente = null): array
    {
        $emailRules = ['nullable', 'email', 'max:150'];
        if (! $docente && $request->boolean('crear_acceso')) {
            $emailRules = ['required', 'email', 'max:150', 'unique:users,email'];
        }

        return $request->validate([
            'dni' => ['required', 'digits:8', Rule::unique('docentes', 'dni')->ignore($docente?->id)],
            'nombres' => ['required', 'max:80'],
            'apellidos' => ['required', 'max:80'],
            'especialidad' => ['nullable', 'max:100'],
            'telefono' => ['nullable', 'max:15'],
            'email' => $emailRules,
            'estado' => ['required', Rule::in(['activo', 'inactivo'])],
        ]);
    }
}
