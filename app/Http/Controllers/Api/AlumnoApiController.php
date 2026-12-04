<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Api\Concerns\RespondeJson;
use App\Http\Controllers\Controller;
use App\Http\Requests\CrearAccesoApoderadoRequest;
use App\Http\Requests\StoreAlumnoRequest;
use App\Http\Requests\UpdateAlumnoRequest;
use App\Http\Requests\VincularApoderadoRequest;
use App\Models\Alumno;
use App\Models\AnioEscolar;
use App\Models\Apoderado;
use App\Services\AlumnoService;
use Illuminate\Http\Request;

/**
 * API de alumnos y apoderados. Conserva validaciones y operaciones de AlumnoController.
 */
class AlumnoApiController extends Controller
{
    use RespondeJson;

    public function index(Request $request)
    {
        $anioId = AnioEscolar::activo()?->id;
        $p = Alumno::query()
            ->when($request->filled('q'), fn ($q) => $q->where(fn ($w) => $w
                ->where('apellidos', 'like', '%'.trim($request->q).'%')
                ->orWhere('nombres', 'like', '%'.trim($request->q).'%')
                ->orWhere('dni', trim($request->q))
                ->orWhere('codigo', trim($request->q))))
            ->when($request->filled('estado'), fn ($q) => $q->where('estado', $request->estado))
            ->when($request->filled('seccion_id'), fn ($q) => $q->whereHas('matriculas', fn ($m) => $m
                ->where('seccion_id', $request->seccion_id)->whereIn('estado', ['pre_matricula', 'confirmada'])))
            ->with(['matriculas' => fn ($q) => $q->where('anio_escolar_id', $anioId ?? 0)
                ->whereIn('estado', ['pre_matricula', 'confirmada'])->with('seccion.grado.nivel')])
            ->orderBy('apellidos')->orderBy('nombres')->paginate(20);

        return $this->paginado($p, fn ($alumno) => $this->fila($alumno));
    }

    public function show(Alumno $alumno)
    {
        $alumno->load([
            'apoderados.usuario',
            'matriculas.seccion.grado.nivel',
            'matriculas.anioEscolar',
            'matriculas.cuotas',
        ]);
        $anioId = AnioEscolar::activo()?->id;
        $matriculaActual = $anioId ? $alumno->matriculas->firstWhere('anio_escolar_id', $anioId) : null;

        return $this->ok([
            'id' => $alumno->id,
            'codigo' => $alumno->codigo,
            'dni' => $alumno->dni,
            'nombres' => $alumno->nombres,
            'apellidos' => $alumno->apellidos,
            'nombre' => $alumno->nombre_completo,
            'fecha_nacimiento' => $alumno->fecha_nacimiento?->toDateString(),
            'sexo' => $alumno->sexo,
            'direccion' => $alumno->direccion,
            'telefono' => $alumno->telefono,
            'foto_url' => $alumno->foto_url,
            'estado' => $alumno->estado,
            'matricula_actual' => $matriculaActual ? [
                'id' => $matriculaActual->id,
                'codigo' => $matriculaActual->codigo,
                'anio' => $matriculaActual->anioEscolar->anio,
                'seccion' => $matriculaActual->seccion->nombre_completo,
                'estado' => $matriculaActual->estado,
            ] : null,
            'apoderados' => $alumno->apoderados->map(fn ($apoderado) => [
                'id' => $apoderado->id,
                'dni' => $apoderado->dni,
                'nombre' => $apoderado->nombre_completo,
                'nombres' => $apoderado->nombres,
                'apellidos' => $apoderado->apellidos,
                'parentesco' => $apoderado->pivot->parentesco,
                'telefono' => $apoderado->telefono,
                'email' => $apoderado->email,
                'es_responsable_pago' => (bool) $apoderado->pivot->es_responsable_pago,
                'acceso' => $apoderado->usuario?->email,
            ])->values(),
            'matriculas' => $alumno->matriculas->map(fn ($matricula) => [
                'id' => $matricula->id,
                'codigo' => $matricula->codigo,
                'anio' => $matricula->anioEscolar?->anio,
                'seccion' => $matricula->seccion->nombre_completo,
                'estado' => $matricula->estado,
                'fecha' => $matricula->fecha->toDateString(),
                'cuotas' => $matricula->cuotas->map(fn ($cuota) => PagoApiController::cuota($cuota))->values(),
            ])->values(),
        ]);
    }

    public function store(StoreAlumnoRequest $request, AlumnoService $servicio)
    {
        $alumno = $servicio->crear($request->validated());
        $alumno->load(['matriculas' => fn ($q) => $q->where('anio_escolar_id', AnioEscolar::activo()?->id ?? 0)]);

        return $this->ok($this->fila($alumno), "Alumno registrado con código {$alumno->codigo}.", null, 201);
    }

    public function update(UpdateAlumnoRequest $request, Alumno $alumno, AlumnoService $servicio)
    {
        $alumno = $servicio->actualizar($alumno, $request->validated());

        return $this->ok(['id' => $alumno->id, 'estado' => $alumno->estado, 'foto_url' => $alumno->foto_url], 'Datos del alumno actualizados.');
    }

    public function agregarApoderado(VincularApoderadoRequest $request, Alumno $alumno, AlumnoService $servicio)
    {
        $servicio->vincular($alumno, $request->validated());

        return $this->ok($this->apoderados($alumno), 'Apoderado vinculado.', null, 201);
    }

    public function quitarApoderado(Alumno $alumno, Apoderado $apoderado, AlumnoService $servicio)
    {
        abort_unless($alumno->apoderados()->whereKey($apoderado->id)->exists(), 404);
        $servicio->desvincular($alumno, $apoderado);

        return $this->ok($this->apoderados($alumno), 'Apoderado desvinculado.');
    }

    public function crearAcceso(CrearAccesoApoderadoRequest $request, Apoderado $apoderado, AlumnoService $servicio)
    {
        $usuario = $servicio->crearAcceso($apoderado, $request->validated('email'));

        return $this->ok(['email' => $usuario->email], "Acceso móvil creado: {$usuario->email} / contraseña inicial: DNI del apoderado.", null, 201);
    }

    private function fila(Alumno $alumno): array
    {
        $matricula = $alumno->matriculas->first();

        return [
            'id' => $alumno->id,
            'codigo' => $alumno->codigo,
            'dni' => $alumno->dni,
            'nombre' => $alumno->nombre_completo,
            'nombres' => $alumno->nombres,
            'apellidos' => $alumno->apellidos,
            'estado' => $alumno->estado,
            'foto_url' => $alumno->foto_url,
            'seccion' => $matricula?->seccion?->nombre_completo,
            'matricula_estado' => $matricula?->estado,
        ];
    }

    private function apoderados(Alumno $alumno)
    {
        return $alumno->load('apoderados.usuario')->apoderados->map(fn ($apoderado) => [
            'id' => $apoderado->id, 'dni' => $apoderado->dni,
            'nombre' => $apoderado->nombre_completo, 'parentesco' => $apoderado->pivot->parentesco,
            'telefono' => $apoderado->telefono, 'email' => $apoderado->email,
            'es_responsable_pago' => (bool) $apoderado->pivot->es_responsable_pago,
            'acceso' => $apoderado->usuario?->email,
        ])->values();
    }
}
