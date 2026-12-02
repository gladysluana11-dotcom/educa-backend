<?php

namespace App\Services;

use App\Models\Asignacion;
use App\Models\AsistenciaAlumno;
use App\Models\AsistenciaDocente;
use App\Models\Auditoria;
use App\Models\AvanceUnidad;
use App\Models\Colegio;
use App\Models\Docente;
use App\Models\Matricula;
use App\Models\Rol;
use App\Models\Seccion;
use App\Models\UnidadDidactica;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Asistencia de alumnos y docentes, y avance de unidades didácticas.
 * RF-ASA-01, RF-ASD-01..03, RF-AVA-01..02, RN-13, RN-14, RN-15, RN-22.
 */
class AcademicoService
{
    /** Secciones en las que el usuario puede registrar asistencia (RN-14). */
    public function seccionesPermitidas(User $usuario): Collection
    {
        $query = Seccion::with('grado.nivel', 'anioEscolar')
            ->whereHas('anioEscolar', fn ($q) => $q->where('estado', 'activo'));

        if ($usuario->esRol(Rol::DOCENTE)) {
            $docenteId = $usuario->docente?->id ?? 0;
            $query->whereHas('asignaciones', fn ($q) => $q->where('docente_id', $docenteId));
        }

        return $query->get()->sortBy(fn ($s) => sprintf('%02d-%02d-%s', $s->grado->nivel->orden, $s->grado->orden, $s->nombre))->values();
    }

    public function puedeUsarSeccion(User $usuario, Seccion $seccion): bool
    {
        if (! $usuario->esRol(Rol::DOCENTE)) {
            return true;
        }

        return Asignacion::where('seccion_id', $seccion->id)
            ->where('docente_id', $usuario->docente?->id ?? 0)
            ->exists();
    }

    /** Matrículas confirmadas de la sección con la asistencia de la fecha indicada. */
    public function listaAsistencia(Seccion $seccion, string $fecha): Collection
    {
        $matriculas = Matricula::with('alumno')
            ->where('seccion_id', $seccion->id)
            ->where('estado', 'confirmada')
            ->get()
            ->sortBy(fn ($m) => $m->alumno->apellidos.' '.$m->alumno->nombres)
            ->values();

        $registros = AsistenciaAlumno::whereIn('matricula_id', $matriculas->pluck('id'))
            ->whereDate('fecha', $fecha)
            ->get()
            ->keyBy('matricula_id');

        return $matriculas->map(fn ($m) => [
            'matricula_id' => $m->id,
            'alumno_id' => $m->alumno_id,
            'codigo' => $m->alumno->codigo,
            'alumno' => $m->alumno->nombre_completo,
            'estado' => $registros->get($m->id)?->estado,
            'observacion' => $registros->get($m->id)?->observacion,
        ]);
    }

    /**
     * RF-ASA-01 / RN-15: registra o actualiza la asistencia del día.
     *
     * @param  array<int,array{estado:string,observacion?:string}>  $registros  indexado por matricula_id
     */
    public function registrarAsistenciaAlumnos(Seccion $seccion, string $fecha, array $registros, User $usuario): int
    {
        if (! $this->puedeUsarSeccion($usuario, $seccion)) {
            throw ValidationException::withMessages(['seccion_id' => 'RN-14: no tiene asignada esta sección.']);
        }
        if (Carbon::parse($fecha)->isAfter(today())) {
            throw ValidationException::withMessages(['fecha' => 'RN-15: no se puede registrar asistencia con fecha futura.']);
        }

        $validas = Matricula::where('seccion_id', $seccion->id)->where('estado', 'confirmada')->pluck('id')->map(fn ($id) => (int) $id)->all();

        return DB::transaction(function () use ($registros, $validas, $fecha, $usuario, $seccion) {
            $n = 0;
            foreach ($registros as $matriculaId => $dato) {
                $estado = is_array($dato) ? ($dato['estado'] ?? null) : $dato;
                if (! in_array((int) $matriculaId, $validas, true) || ! in_array($estado, AsistenciaAlumno::ESTADOS, true)) {
                    continue;
                }
                AsistenciaAlumno::updateOrCreate(
                    ['matricula_id' => (int) $matriculaId, 'fecha' => $fecha],
                    ['estado' => $estado, 'observacion' => is_array($dato) ? ($dato['observacion'] ?? null) : null, 'user_id' => $usuario->id]
                );
                $n++;
            }
            Auditoria::registrar('asistencia', 'asistencia_alumnos', $seccion, "Fecha {$fecha}: {$n} registros");

            return $n;
        });
    }

    /** RF-ASD-01 / RN-22: marcación de entrada o salida del docente. */
    public function marcarDocente(Docente $docente, string $tipo, string $origen = 'movil'): AsistenciaDocente
    {
        $hoy = today()->toDateString();
        $ahora = now()->format('H:i:s');
        $registro = AsistenciaDocente::where('docente_id', $docente->id)->whereDate('fecha', $hoy)->first();

        if ($tipo === 'entrada') {
            if ($registro && $registro->hora_entrada) {
                throw ValidationException::withMessages(['tipo' => 'La entrada de hoy ya fue registrada a las '.substr($registro->hora_entrada, 0, 5).'.']);
            }
            $colegio = Colegio::actual();
            $limite = Carbon::parse($hoy.' '.$colegio->hora_ingreso_docente)->addMinutes($colegio->tolerancia_minutos);
            $estado = now()->greaterThan($limite) ? 'tardanza' : 'puntual';

            $registro = AsistenciaDocente::updateOrCreate(
                ['docente_id' => $docente->id, 'fecha' => $hoy],
                ['hora_entrada' => $ahora, 'estado' => $estado, 'origen' => $origen]
            );
        } else {
            if (! $registro || ! $registro->hora_entrada) {
                throw ValidationException::withMessages(['tipo' => 'Primero debe registrar la entrada.']);
            }
            if ($registro->hora_salida) {
                throw ValidationException::withMessages(['tipo' => 'La salida de hoy ya fue registrada.']);
            }
            $registro->update(['hora_salida' => $ahora]);
        }

        return $registro->fresh();
    }

    public function registrarAsistenciaDocenteManual(array $datos): AsistenciaDocente
    {
        $registro = AsistenciaDocente::updateOrCreate(
            ['docente_id' => $datos['docente_id'], 'fecha' => $datos['fecha']],
            ['estado' => $datos['estado'], 'observacion' => $datos['observacion'] ?? null, 'origen' => 'web']
        );
        Auditoria::registrar('asistencia_docente', 'asistencia_docentes', $registro, "{$datos['fecha']}: {$datos['estado']}");

        return $registro;
    }

    public function guardarUnidad(Asignacion $asignacion, array $datos): UnidadDidactica
    {
        return $asignacion->unidades()->create($datos + ['porcentaje_avance' => 0, 'estado' => 'pendiente']);
    }

    /** RF-AVA-02 / RN-13 / RN-14: registra el avance de una unidad didáctica. */
    public function registrarAvance(UnidadDidactica $unidad, array $datos, User $usuario): AvanceUnidad
    {
        $unidad->loadMissing('asignacion');
        if ($usuario->esRol(Rol::DOCENTE) && (int) $unidad->asignacion->docente_id !== (int) ($usuario->docente?->id ?? 0)) {
            throw ValidationException::withMessages(['porcentaje' => 'RN-14: la unidad no pertenece a sus asignaciones.']);
        }

        $porcentaje = round((float) $datos['porcentaje'], 2);
        if ($porcentaje < 0 || $porcentaje > 100) {
            throw ValidationException::withMessages(['porcentaje' => 'RN-13: el porcentaje debe estar entre 0 y 100.']);
        }
        if ($porcentaje < (float) $unidad->porcentaje_avance) {
            throw ValidationException::withMessages(['porcentaje' => 'RN-13: el avance no puede ser menor al último registrado ('.$unidad->porcentaje_avance.' %).']);
        }

        return DB::transaction(function () use ($unidad, $datos, $usuario, $porcentaje) {
            $avance = AvanceUnidad::create([
                'unidad_id' => $unidad->id,
                'user_id' => $usuario->id,
                'fecha' => $datos['fecha'] ?? today()->toDateString(),
                'porcentaje' => $porcentaje,
                'actividades' => $datos['actividades'],
                'observaciones' => $datos['observaciones'] ?? null,
            ]);

            $unidad->update([
                'porcentaje_avance' => $porcentaje,
                'estado' => $porcentaje >= 100 ? 'culminada' : ($porcentaje > 0 ? 'en_proceso' : 'pendiente'),
            ]);

            return $avance;
        });
    }
}
