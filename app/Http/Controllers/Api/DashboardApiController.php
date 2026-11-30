<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AnioEscolar;
use App\Models\Cuota;
use App\Services\IndicadoresService;

/** API: indicadores para la Dirección. RF-REP-01. Incluye el desglose de pensiones para el gráfico de dona. */
class DashboardApiController extends Controller
{
    public function resumen(IndicadoresService $indicadores)
    {
        return response()->json([
            'ok' => true,
            'mensaje' => '',
            'data' => $indicadores->resumen() + [
                'ingresos_mensuales' => $indicadores->ingresosMensuales(now()->year),
                'pensiones' => $this->pensiones(),
            ],
        ]);
    }

    /** Control de pensiones del año activo: pagado, por vencer y vencido (S/). */
    private function pensiones(): array
    {
        $base = fn () => Cuota::query()
            ->whereHas('matricula', fn ($m) => $m->where('anio_escolar_id', AnioEscolar::activo()?->id ?? 0));
        $saldo = fn ($q) => round((float) $q->selectRaw('COALESCE(SUM(monto - descuento - monto_pagado),0) AS t')->value('t'), 2);

        return [
            'pagado' => round((float) $base()->where('estado', '!=', 'anulada')->sum('monto_pagado'), 2),
            'por_vencer' => $saldo($base()->conSaldo()->whereDate('fecha_vencimiento', '>=', today())),
            'vencido' => $saldo($base()->vencidas()),
        ];
    }
}
