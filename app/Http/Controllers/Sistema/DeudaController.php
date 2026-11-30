<?php

namespace App\Http\Controllers\Sistema;

use App\Http\Controllers\Controller;
use App\Models\AnioEscolar;
use App\Models\Cuota;
use App\Models\Seccion;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

/**
 * CU-15 Consultar deudas. RF-DEU-01, RF-DEU-02.
 */
class DeudaController extends Controller
{
    public function index(Request $request)
    {
        $anio = AnioEscolar::activo();
        $seccionId = $request->integer('seccion_id') ?: null;
        $deudores = self::deudores($seccionId);
        $porVencer = Cuota::with('matricula.alumno', 'matricula.seccion.grado')
            ->conSaldo()
            ->whereBetween('fecha_vencimiento', [today(), today()->addDays(7)])
            ->when($seccionId, fn ($q) => $q->whereHas('matricula', fn ($m) => $m->where('seccion_id', $seccionId)))
            ->orderBy('fecha_vencimiento')
            ->get();
        $secciones = Seccion::with('grado.nivel')->where('anio_escolar_id', $anio?->id ?? 0)->get()
            ->sortBy(fn ($s) => $s->grado->nivel->orden.'-'.$s->grado->orden.'-'.$s->nombre);

        return view('sistema.deudas.index', compact('deudores', 'porVencer', 'secciones', 'seccionId'));
    }

    /** Alumnos con cuotas vencidas agrupados (reutilizado por el reporte de deudas). */
    public static function deudores(?int $seccionId = null): Collection
    {
        return Cuota::with('matricula.alumno.apoderados', 'matricula.seccion.grado.nivel')
            ->vencidas()
            ->when($seccionId, fn ($q) => $q->whereHas('matricula', fn ($m) => $m->where('seccion_id', $seccionId)))
            ->get()
            ->groupBy(fn ($c) => $c->matricula->alumno_id)
            ->map(function ($cuotas) {
                $m = $cuotas->first()->matricula;
                $resp = $m->alumno->apoderados->firstWhere('pivot.es_responsable_pago', true) ?? $m->alumno->apoderados->first();

                return (object) [
                    'alumno' => $m->alumno,
                    'seccion' => $m->seccion->nombre_completo,
                    'apoderado' => $resp?->nombre_completo,
                    'telefono' => $resp?->telefono,
                    'cuotas' => $cuotas->count(),
                    'total' => round($cuotas->sum(fn ($c) => $c->saldo), 2),
                    'mas_antigua' => $cuotas->min('fecha_vencimiento'),
                ];
            })
            ->sortByDesc('total')
            ->values();
    }
}
