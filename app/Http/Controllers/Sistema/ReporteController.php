<?php

namespace App\Http\Controllers\Sistema;

use App\Http\Controllers\Controller;
use App\Models\AnioEscolar;
use App\Models\Asignacion;
use App\Models\AsistenciaAlumno;
use App\Models\Matricula;
use App\Models\Pago;
use App\Models\Seccion;
use App\Services\IndicadoresService;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * CU-20 Generar reportes. RF-REP-02..08.
 * Cada reporte se muestra en pantalla (imprimible / Guardar como PDF) y se exporta a CSV compatible con Excel.
 */
class ReporteController extends Controller
{
    public const REPORTES = [
        'matriculados' => 'Alumnos matriculados por sección',
        'pagos' => 'Pagos por rango de fechas',
        'ingresos' => 'Ingresos mensuales',
        'deudas' => 'Alumnos con deuda vencida',
        'asistencia' => 'Resumen de asistencia de alumnos',
        'avance' => 'Avance de unidades didácticas',
    ];

    public function index()
    {
        return view('sistema.reportes.index', ['reportes' => self::REPORTES]);
    }

    public function ver(Request $request, string $tipo, IndicadoresService $indicadores)
    {
        $anio = AnioEscolar::activo();
        $secciones = Seccion::with('grado.nivel')->where('anio_escolar_id', $anio?->id ?? 0)->get()
            ->sortBy(fn ($s) => $s->grado->nivel->orden.'-'.$s->grado->orden.'-'.$s->nombre)->values();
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
            return $this->csv($tipo, $columnas, $filas);
        }

        return view('sistema.reportes.ver', [
            'tipo' => $tipo,
            'titulo' => self::REPORTES[$tipo],
            'columnas' => $columnas,
            'filas' => $filas,
            'totales' => $totales,
            'f' => $f,
            'secciones' => $secciones,
        ]);
    }

    protected function matriculados(?AnioEscolar $anio, array $f): array
    {
        $filas = Matricula::with('alumno', 'seccion.grado.nivel')
            ->where('anio_escolar_id', $anio?->id ?? 0)
            ->where('estado', 'confirmada')
            ->when($f['seccion_id'], fn ($q) => $q->where('seccion_id', $f['seccion_id']))
            ->get()
            ->sortBy(fn ($m) => $m->seccion->grado->nivel->orden.'-'.$m->seccion->grado->orden.'-'.$m->seccion->nombre.'-'.$m->alumno->apellidos)
            ->values()
            ->map(fn ($m, $i) => [$i + 1, $m->codigo, $m->alumno->codigo, $m->alumno->dni, $m->alumno->nombre_completo, $m->seccion->nombre_completo, $m->fecha->format('d/m/Y')])
            ->all();

        return [['N.º', 'Matrícula', 'Código', 'DNI', 'Alumno', 'Sección', 'Fecha'], $filas, ['Total matriculados' => count($filas)]];
    }

    protected function pagos(array $f): array
    {
        $pagos = Pago::with('alumno', 'usuario')
            ->whereBetween('fecha', [$f['desde'], $f['hasta']])
            ->orderBy('fecha')->orderBy('id')->get();
        $filas = $pagos->map(fn ($p) => [
            $p->numero_recibo, $p->fecha->format('d/m/Y'), $p->alumno->nombre_completo, ucfirst($p->medio),
            $p->numero_operacion, number_format((float) $p->monto_total, 2), $p->estado, $p->usuario->name,
        ])->all();
        $total = $pagos->where('estado', 'registrado')->sum(fn ($p) => (float) $p->monto_total);

        return [['Recibo', 'Fecha', 'Alumno', 'Medio', 'N.º operación', 'Monto (S/)', 'Estado', 'Registrado por'], $filas,
            ['Pagos válidos' => $pagos->where('estado', 'registrado')->count(), 'Total cobrado (S/)' => number_format($total, 2)]];
    }

    protected function ingresos(IndicadoresService $ind, array $f): array
    {
        $datos = $ind->ingresosMensuales($f['anio']);
        $filas = array_map(fn ($r) => [$r['mes'], $r['cantidad'], number_format($r['total'], 2)], $datos);

        return [['Mes', 'N.º pagos', 'Total (S/)'], $filas, ['Año' => $f['anio'], 'Total anual (S/)' => number_format(array_sum(array_column($datos, 'total')), 2)]];
    }

    protected function deudas(array $f): array
    {
        $deudores = DeudaController::deudores($f['seccion_id']);
        $filas = $deudores->map(fn ($d) => [
            $d->alumno->codigo, $d->alumno->nombre_completo, $d->seccion, $d->apoderado, $d->telefono,
            $d->cuotas, $d->mas_antigua?->format('d/m/Y'), number_format($d->total, 2),
        ])->all();

        return [['Código', 'Alumno', 'Sección', 'Apoderado', 'Teléfono', 'Cuotas vencidas', 'Vence desde', 'Deuda (S/)'], $filas,
            ['Alumnos con deuda' => $deudores->count(), 'Deuda vencida total (S/)' => number_format($deudores->sum('total'), 2)]];
    }

    protected function asistencia(array $f): array
    {
        if (! $f['seccion_id']) {
            return [['Seleccione una sección'], [], []];
        }
        $matriculas = Matricula::with('alumno')->where('seccion_id', $f['seccion_id'])->where('estado', 'confirmada')->get()
            ->sortBy(fn ($m) => $m->alumno->apellidos)->values();
        $conteos = AsistenciaAlumno::whereIn('matricula_id', $matriculas->pluck('id'))
            ->whereBetween('fecha', [$f['desde'], $f['hasta']])
            ->selectRaw('matricula_id, estado, COUNT(*) AS n')->groupBy('matricula_id', 'estado')->get()
            ->groupBy('matricula_id');

        $filas = $matriculas->map(function ($m) use ($conteos) {
            $c = $conteos->get($m->id, collect())->pluck('n', 'estado');
            $total = $c->sum();
            $asistio = (int) ($c['presente'] ?? 0) + (int) ($c['tarde'] ?? 0);

            return [$m->alumno->nombre_completo, (int) ($c['presente'] ?? 0), (int) ($c['tarde'] ?? 0),
                (int) ($c['falta'] ?? 0), (int) ($c['justificada'] ?? 0), $total > 0 ? round($asistio * 100 / $total, 1).' %' : '-'];
        })->all();

        return [['Alumno', 'Presente', 'Tarde', 'Falta', 'Justificada', '% asistencia'], $filas, ['Alumnos' => count($filas)]];
    }

    protected function avance(?AnioEscolar $anio, array $f): array
    {
        $asignaciones = Asignacion::with('docente', 'curso', 'seccion.grado.nivel', 'unidades')
            ->whereHas('seccion', fn ($q) => $q->where('anio_escolar_id', $anio?->id ?? 0))
            ->when($f['seccion_id'], fn ($q) => $q->where('seccion_id', $f['seccion_id']))
            ->get();

        $filas = $asignaciones->map(function ($a) {
            $u = $a->unidades;

            return [$a->seccion->nombre_completo, $a->curso->nombre, $a->docente->nombre_completo, $u->count(),
                $u->where('estado', 'culminada')->count(), $u->count() ? round($u->avg(fn ($x) => (float) $x->porcentaje_avance), 1).' %' : '-',
                $u->filter(fn ($x) => $x->retrasada)->count()];
        })->all();

        return [['Sección', 'Curso', 'Docente', 'Unidades', 'Culminadas', 'Avance promedio', 'Retrasadas'], $filas, ['Asignaciones' => count($filas)]];
    }

    private function csv(string $tipo, array $columnas, array $filas): StreamedResponse
    {
        $nombre = 'reporte_'.$tipo.'_'.now()->format('Ymd_His').'.csv';

        return response()->streamDownload(function () use ($columnas, $filas) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF"); // BOM UTF-8 para Excel
            fputcsv($out, $columnas, ';');
            foreach ($filas as $fila) {
                fputcsv($out, $fila, ';');
            }
            fclose($out);
        }, $nombre, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}
