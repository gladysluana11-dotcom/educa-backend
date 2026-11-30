<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Sistema\ReporteController;
use App\Models\AnioEscolar;
use App\Services\IndicadoresService;
use Illuminate\Http\Request;

/** API: reportes (CU-20). Reutiliza los constructores de ReporteController y responde JSON o CSV. */
class ReporteApiController extends ReporteController
{
    public function lista()
    {
        return response()->json(['ok' => true, 'mensaje' => '', 'data' => collect(self::REPORTES)
            ->map(fn ($titulo, $tipo) => ['tipo' => $tipo, 'titulo' => $titulo])->values()]);
    }

    public function datos(Request $request, string $tipo, IndicadoresService $indicadores)
    {
        $anio = AnioEscolar::activo();
        $f = [
            'seccion_id' => $request->integer('seccion_id') ?: null,
            'desde' => $request->input('desde', now()->startOfMonth()->toDateString()),
            'hasta' => $request->input('hasta', today()->toDateString()),
            'anio' => $request->integer('anio') ?: now()->year,
        ];

        [$columnas, $filas, $totales] = match ($tipo) {
            'matriculados' => $this->matriculados($anio, $f),
            'pagos' => $this->pagos($f),
            'ingresos' => $this->ingresos($indicadores, $f),
            'deudas' => $this->deudas($f),
            'asistencia' => $this->asistencia($f),
            'avance' => $this->avance($anio, $f),
        };

        if ($request->input('exportar') === 'csv') {
            return response()->streamDownload(function () use ($columnas, $filas) {
                $out = fopen('php://output', 'w');
                fwrite($out, "\xEF\xBB\xBF");
                fputcsv($out, $columnas, ';');
                foreach ($filas as $fila) {
                    fputcsv($out, $fila, ';');
                }
                fclose($out);
            }, 'reporte_'.$tipo.'_'.now()->format('Ymd_His').'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
        }

        return response()->json(['ok' => true, 'mensaje' => '', 'data' => [
            'tipo' => $tipo, 'titulo' => self::REPORTES[$tipo], 'columnas' => $columnas, 'filas' => $filas,
            'totales' => (object) $totales, 'filtros' => $f,
        ]]);
    }
}
