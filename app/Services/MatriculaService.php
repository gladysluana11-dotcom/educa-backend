<?php

namespace App\Services;

use App\Models\Alumno;
use App\Models\Auditoria;
use App\Models\Cuota;
use App\Models\Matricula;
use App\Models\Seccion;
use App\Models\Tarifa;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Lógica de matrícula. RF-MAT-01..06, RN-04, RN-05, RN-06, RN-23, RN-24.
 */
class MatriculaService
{
    public const MESES = [1 => 'Enero', 'Febrero', 'Marzo', 'Abril', 'Mayo', 'Junio', 'Julio', 'Agosto', 'Septiembre', 'Octubre', 'Noviembre', 'Diciembre'];

    public function registrar(array $datos, User $usuario): Matricula
    {
        return DB::transaction(function () use ($datos, $usuario) {
            $alumno = Alumno::lockForUpdate()->findOrFail($datos['alumno_id']);
            if ($alumno->estado !== 'activo') {
                throw ValidationException::withMessages(['alumno_id' => 'Solo se pueden matricular alumnos en estado activo.']);
            }

            $seccion = Seccion::with('grado', 'anioEscolar')->lockForUpdate()->findOrFail($datos['seccion_id']);
            if ($seccion->anioEscolar->estado === 'cerrado') {
                throw ValidationException::withMessages(['seccion_id' => 'El año escolar de la sección está cerrado.']);
            }

            $existe = Matricula::where('alumno_id', $alumno->id)
                ->where('anio_escolar_id', $seccion->anio_escolar_id)
                ->whereIn('estado', Matricula::VIGENTES)
                ->exists();
            if ($existe) {
                throw ValidationException::withMessages(['alumno_id' => 'RN-04: el alumno ya tiene una matrícula vigente en este año escolar.']);
            }

            if ($seccion->vacantesDisponibles() <= 0) {
                throw ValidationException::withMessages(['seccion_id' => 'RN-05: la sección seleccionada no tiene vacantes disponibles.']);
            }

            $matricula = Matricula::create([
                'alumno_id' => $alumno->id,
                'anio_escolar_id' => $seccion->anio_escolar_id,
                'seccion_id' => $seccion->id,
                'user_id' => $usuario->id,
                'fecha' => $datos['fecha'] ?? today(),
                'tipo' => $datos['tipo'] ?? 'nueva',
                'estado' => 'pre_matricula',
                'observacion' => $datos['observacion'] ?? null,
                'documento_url' => $datos['documento_url'] ?? null,
            ]);
            $matricula->codigo = sprintf('M%d-%05d', $seccion->anioEscolar->anio, $matricula->id);
            $matricula->save();

            Auditoria::registrar('crear', 'matriculas', $matricula, "Prematrícula {$matricula->codigo}");

            return $matricula;
        });
    }

    /** Confirma la matrícula y genera el cronograma de cuotas (RN-06). Devuelve la cantidad de cuotas generadas. */
    public function confirmar(Matricula $matricula): int
    {
        if ($matricula->estado !== 'pre_matricula') {
            throw ValidationException::withMessages(['estado' => 'Solo se puede confirmar una matrícula en estado prematrícula.']);
        }

        return DB::transaction(function () use ($matricula) {
            $matricula->load('seccion.grado', 'anioEscolar');
            $anio = $matricula->anioEscolar->anio;
            $tarifas = Tarifa::with('concepto')
                ->where('anio_escolar_id', $matricula->anio_escolar_id)
                ->where('nivel_id', $matricula->seccion->grado->nivel_id)
                ->get();

            if ($tarifas->isEmpty()) {
                throw ValidationException::withMessages(['estado' => 'No existen tarifas configuradas para el nivel y año de esta matrícula.']);
            }

            $generadas = 0;
            foreach ($tarifas as $tarifa) {
                for ($i = 0; $i < $tarifa->numero_cuotas; $i++) {
                    $mes = $tarifa->mes_inicio + $i;
                    if ($mes > 12) {
                        break;
                    }
                    $base = Carbon::create($anio, $mes, 1);
                    $dia = min($tarifa->dia_vencimiento, $base->daysInMonth);
                    $descripcion = $tarifa->concepto->nombre
                        .($tarifa->numero_cuotas > 1 ? ' '.self::MESES[$mes] : '')
                        .' '.$anio;

                    Cuota::create([
                        'matricula_id' => $matricula->id,
                        'concepto_id' => $tarifa->concepto_id,
                        'descripcion' => $descripcion,
                        'periodo' => $mes,
                        'monto' => $tarifa->monto,
                        'descuento' => 0,
                        'monto_pagado' => 0,
                        'fecha_vencimiento' => Carbon::create($anio, $mes, $dia),
                        'estado' => 'pendiente',
                    ]);
                    $generadas++;
                }
            }

            $matricula->update(['estado' => 'confirmada']);
            Auditoria::registrar('confirmar', 'matriculas', $matricula, "Confirmada con {$generadas} cuotas");

            return $generadas;
        });
    }

    /** RN-23: el retiro anula las cuotas futuras que no tienen pagos. */
    public function retirar(Matricula $matricula, string $motivo): int
    {
        if ($matricula->estado !== 'confirmada') {
            throw ValidationException::withMessages(['estado' => 'Solo se puede retirar una matrícula confirmada.']);
        }

        return DB::transaction(function () use ($matricula, $motivo) {
            $anuladas = Cuota::where('matricula_id', $matricula->id)
                ->where('estado', 'pendiente')
                ->where('monto_pagado', 0)
                ->whereDate('fecha_vencimiento', '>', today())
                ->update(['estado' => 'anulada']);

            $matricula->update(['estado' => 'retirada', 'observacion' => $motivo]);
            $matricula->alumno()->update(['estado' => 'retirado']);
            Auditoria::registrar('retirar', 'matriculas', $matricula, "Motivo: {$motivo}. Cuotas anuladas: {$anuladas}");

            return $anuladas;
        });
    }

    public function anular(Matricula $matricula, string $motivo): void
    {
        if ($matricula->estado !== 'pre_matricula') {
            throw ValidationException::withMessages(['estado' => 'Solo se puede anular una prematrícula (sin cuotas generadas).']);
        }
        $matricula->update(['estado' => 'anulada', 'observacion' => $motivo]);
        Auditoria::registrar('anular', 'matriculas', $matricula, "Motivo: {$motivo}");
    }

    /** RN-24: cambio de sección dentro del mismo grado y año escolar. */
    public function cambiarSeccion(Matricula $matricula, int $seccionId): void
    {
        DB::transaction(function () use ($matricula, $seccionId) {
            $nueva = Seccion::lockForUpdate()->findOrFail($seccionId);
            $actual = $matricula->seccion;

            if (! in_array($matricula->estado, Matricula::VIGENTES, true)) {
                throw ValidationException::withMessages(['seccion_id' => 'La matrícula no está vigente.']);
            }
            if ((int) $nueva->id === (int) $actual->id) {
                throw ValidationException::withMessages(['seccion_id' => 'Seleccione una sección diferente a la actual.']);
            }
            if ((int) $nueva->grado_id !== (int) $actual->grado_id || (int) $nueva->anio_escolar_id !== (int) $actual->anio_escolar_id) {
                throw ValidationException::withMessages(['seccion_id' => 'RN-24: solo se permite el cambio a otra sección del mismo grado y año.']);
            }
            if ($nueva->vacantesDisponibles() <= 0) {
                throw ValidationException::withMessages(['seccion_id' => 'RN-05: la sección destino no tiene vacantes.']);
            }

            $matricula->update(['seccion_id' => $nueva->id]);
            Auditoria::registrar('cambiar_seccion', 'matriculas', $matricula, "De sección {$actual->id} a {$nueva->id}");
        });
    }
}
