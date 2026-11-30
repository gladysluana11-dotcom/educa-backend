<?php

namespace App\Services;

use App\Models\Alumno;
use App\Models\AnioEscolar;
use App\Models\AsistenciaAlumno;
use App\Models\AsistenciaDocente;
use App\Models\Cuota;
use App\Models\Docente;
use App\Models\Matricula;
use App\Models\Pago;
use App\Models\UnidadDidactica;

/**
 * Indicadores del dashboard (RF-REP-01), compartidos por el sistema web y la app móvil.
 */
class IndicadoresService
{
    public function resumen(): array
    {
        $anio = AnioEscolar::activo();
        $hoy = today()->toDateString();

        $asistHoy = AsistenciaAlumno::whereDate('fecha', $hoy)->count();
        $presentesHoy = AsistenciaAlumno::whereDate('fecha', $hoy)->whereIn('estado', ['presente', 'tarde'])->count();

        return [
            'anio_escolar' => $anio?->anio,
            'alumnos_activos' => Alumno::where('estado', 'activo')->count(),
            'matriculados' => $anio ? Matricula::where('anio_escolar_id', $anio->id)->where('estado', 'confirmada')->count() : 0,
            'prematriculas' => $anio ? Matricula::where('anio_escolar_id', $anio->id)->where('estado', 'pre_matricula')->count() : 0,
            'ingresos_mes' => round((float) Pago::where('estado', 'registrado')
                ->whereYear('fecha', now()->year)->whereMonth('fecha', now()->month)->sum('monto_total'), 2),
            'ingresos_hoy' => round((float) Pago::where('estado', 'registrado')->whereDate('fecha', $hoy)->sum('monto_total'), 2),
            'deuda_vencida' => round((float) Cuota::vencidas()->selectRaw('COALESCE(SUM(monto - descuento - monto_pagado),0) AS t')->value('t'), 2),
            'alumnos_con_deuda' => Cuota::vencidas()->join('matriculas', 'matriculas.id', '=', 'cuotas.matricula_id')
                ->distinct()->count('matriculas.alumno_id'),
            'asistencia_hoy_pct' => $asistHoy > 0 ? round($presentesHoy * 100 / $asistHoy, 1) : null,
            'docentes_activos' => Docente::where('estado', 'activo')->count(),
            'docentes_marcaron_hoy' => AsistenciaDocente::whereDate('fecha', $hoy)->whereNotNull('hora_entrada')->count(),
            'unidades_retrasadas' => UnidadDidactica::where('porcentaje_avance', '<', 100)->whereDate('fecha_fin', '<', $hoy)->count(),
        ];
    }

    /** Ingresos por mes del año indicado (RF-REP-04). */
    public function ingresosMensuales(int $anio): array
    {
        $filas = Pago::where('estado', 'registrado')
            ->whereYear('fecha', $anio)
            ->selectRaw('MONTH(fecha) AS mes, COUNT(*) AS cantidad, SUM(monto_total) AS total')
            ->groupBy('mes')
            ->get()
            ->keyBy('mes');

        $res = [];
        foreach (MatriculaService::MESES as $num => $nombre) {
            $fila = $filas->get($num);
            $res[] = ['mes' => $nombre, 'cantidad' => (int) ($fila->cantidad ?? 0), 'total' => round((float) ($fila->total ?? 0), 2)];
        }

        return $res;
    }
}
