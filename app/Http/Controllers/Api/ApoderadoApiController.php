<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Alumno;
use App\Models\AsistenciaAlumno;
use App\Models\Pago;
use Illuminate\Http\Request;

/**
 * API: portal del apoderado. CU-22. RF-APO-01..03, RF-ASA-03, RN-19.
 */
class ApoderadoApiController extends Controller
{
    public function hijos(Request $request)
    {
        $apoderado = $request->user()->apoderado;
        $hijos = $apoderado ? $apoderado->alumnos()->orderBy('nombres')->get() : collect();

        $data = $hijos->map(function (Alumno $a) {
            $m = $a->matriculaVigente();
            $deuda = $m ? round($m->cuotas()->conSaldo()->get()->sum(fn ($c) => $c->saldo), 2) : 0.0;

            return [
                'id' => $a->id,
                'codigo' => $a->codigo,
                'nombre' => $a->nombres.' '.$a->apellidos,
                'estado' => $a->estado,
                'parentesco' => $a->pivot->parentesco,
                'seccion' => $m?->seccion?->nombre_completo,
                'matricula_estado' => $m?->estado,
                'saldo_pendiente' => $deuda,
            ];
        })->values();

        return response()->json(['ok' => true, 'mensaje' => '', 'data' => $data]);
    }

    public function estadoCuenta(Request $request, Alumno $alumno)
    {
        $this->verificarHijo($request, $alumno);
        $m = $alumno->matriculaVigente();
        $cuotas = $m ? $m->cuotas()->where('estado', '!=', 'anulada')->get() : collect();

        $data = [
            'alumno' => $alumno->nombres.' '.$alumno->apellidos,
            'seccion' => $m?->seccion?->nombre_completo,
            'total_pendiente' => round($cuotas->sum(fn ($c) => in_array($c->estado, ['pendiente', 'parcial'], true) ? $c->saldo : 0), 2),
            'total_vencido' => round($cuotas->sum(fn ($c) => $c->estado_visible === 'vencida' ? $c->saldo : 0), 2),
            'cuotas' => $cuotas->map(fn ($c) => [
                'id' => $c->id,
                'descripcion' => $c->descripcion,
                'vencimiento' => $c->fecha_vencimiento->toDateString(),
                'monto' => (float) $c->monto,
                'descuento' => (float) $c->descuento,
                'pagado' => (float) $c->monto_pagado,
                'saldo' => $c->saldo,
                'estado' => $c->estado_visible,
            ])->values(),
        ];

        return response()->json(['ok' => true, 'mensaje' => '', 'data' => $data]);
    }

    public function pagos(Request $request, Alumno $alumno)
    {
        $this->verificarHijo($request, $alumno);
        $pagos = Pago::with('detalles.cuota')->where('alumno_id', $alumno->id)->orderByDesc('fecha')->limit(50)->get();

        $data = $pagos->map(fn ($p) => [
            'id' => $p->id,
            'recibo' => $p->numero_recibo,
            'fecha' => $p->fecha->toDateString(),
            'monto' => (float) $p->monto_total,
            'medio' => $p->medio,
            'estado' => $p->estado,
            'conceptos' => $p->detalles->map(fn ($d) => $d->cuota->descripcion)->implode(', '),
        ])->values();

        return response()->json(['ok' => true, 'mensaje' => '', 'data' => $data]);
    }

    public function asistencias(Request $request, Alumno $alumno)
    {
        $this->verificarHijo($request, $alumno);
        $m = $alumno->matriculaVigente();
        $registros = $m
            ? AsistenciaAlumno::where('matricula_id', $m->id)->orderByDesc('fecha')->limit(60)->get()
            : collect();

        $data = [
            'resumen' => [
                'presente' => $registros->where('estado', 'presente')->count(),
                'tarde' => $registros->where('estado', 'tarde')->count(),
                'falta' => $registros->where('estado', 'falta')->count(),
                'justificada' => $registros->where('estado', 'justificada')->count(),
            ],
            'registros' => $registros->map(fn ($r) => [
                'fecha' => $r->fecha->toDateString(),
                'estado' => $r->estado,
                'observacion' => $r->observacion,
            ])->values(),
        ];

        return response()->json(['ok' => true, 'mensaje' => '', 'data' => $data]);
    }

    /** RN-19: el apoderado solo consulta información de sus hijos. */
    private function verificarHijo(Request $request, Alumno $alumno): void
    {
        $apoderado = $request->user()->apoderado;
        $esHijo = $apoderado && $apoderado->alumnos()->where('alumnos.id', $alumno->id)->exists();
        abort_unless($esHijo, 403, 'RN-19: el alumno no está vinculado a su cuenta.');
    }
}
