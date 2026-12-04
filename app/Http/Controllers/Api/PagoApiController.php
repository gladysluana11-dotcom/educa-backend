<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Api\Concerns\RespondeJson;
use App\Http\Controllers\Controller;
use App\Models\Alumno;
use App\Models\Cuota;
use App\Models\Pago;
use App\Rules\CloudinarySecureUrl;
use App\Services\PagoService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** API: pagos y estado de cuenta (CU-12..14). RF-PAG-01..05, RF-PEN-03. */
class PagoApiController extends Controller
{
    use RespondeJson;

    public function __construct(private PagoService $servicio) {}

    public static function cuota(Cuota $c): array
    {
        return [
            'id' => $c->id, 'descripcion' => $c->descripcion, 'periodo' => $c->periodo,
            'monto' => (float) $c->monto, 'descuento' => (float) $c->descuento, 'monto_pagado' => (float) $c->monto_pagado,
            'saldo' => $c->saldo, 'fecha_vencimiento' => $c->fecha_vencimiento->toDateString(), 'estado' => $c->estado_visible,
        ];
    }

    public static function fila(Pago $p): array
    {
        return [
            'id' => $p->id, 'numero_recibo' => $p->numero_recibo, 'fecha' => $p->fecha->toDateString(),
            'alumno' => ['id' => $p->alumno->id, 'nombre' => $p->alumno->nombre_completo],
            'medio' => $p->medio, 'numero_operacion' => $p->numero_operacion,
            'monto_total' => (float) $p->monto_total, 'estado' => $p->estado,
            'comprobante_url' => $p->comprobante_url,
            'registrado_por' => $p->usuario?->name,
        ];
    }

    public function index(Request $request)
    {
        $p = Pago::with('alumno', 'usuario')
            ->when($request->filled('desde'), fn ($q) => $q->whereDate('fecha', '>=', $request->desde))
            ->when($request->filled('hasta'), fn ($q) => $q->whereDate('fecha', '<=', $request->hasta))
            ->when($request->filled('medio'), fn ($q) => $q->where('medio', $request->medio))
            ->when($request->filled('estado'), fn ($q) => $q->where('estado', $request->estado))
            ->when($request->filled('q'), fn ($q) => $q->where(fn ($w) => $w->where('numero_recibo', $request->q)
                ->orWhereHas('alumno', fn ($a) => $a->where('apellidos', 'like', '%'.$request->q.'%')->orWhere('dni', $request->q))))
            ->orderByDesc('id')->paginate(20);

        return $this->paginado($p, fn ($x) => self::fila($x));
    }

    public function show(Pago $pago)
    {
        $pago->load('alumno', 'usuario', 'detalles.cuota');

        return $this->ok(self::fila($pago) + [
            'observacion' => $pago->observacion,
            'motivo_anulacion' => $pago->motivo_anulacion,
            'detalles' => $pago->detalles->map(fn ($d) => [
                'cuota' => $d->cuota?->descripcion, 'monto_aplicado' => (float) $d->monto_aplicado,
            ])->values(),
        ]);
    }

    /** aplicaciones: { "<cuota_id>": monto, ... } */
    public function store(Request $request)
    {
        $datos = $request->validate([
            'alumno_id' => ['required', 'exists:alumnos,id'],
            'fecha' => ['required', 'date', 'before_or_equal:today'],
            'medio' => ['required', Rule::in(Pago::MEDIOS)],
            'comprobante_url' => ['nullable', 'string', 'max:2048', 'required_if:medio,yape,transferencia,deposito', new CloudinarySecureUrl],
            'numero_operacion' => ['nullable', 'max:50'],
            'observacion' => ['nullable', 'max:255'],
            'aplicaciones' => ['required', 'array'],
            'aplicaciones.*' => ['nullable', 'numeric', 'min:0'],
        ]);

        $pago = $this->servicio->registrar($datos, $request->user());

        return $this->ok(self::fila($pago->load('alumno', 'usuario')), "Pago registrado. Recibo {$pago->numero_recibo}.", null, 201);
    }

    public function anular(Request $request, Pago $pago)
    {
        $request->validate(['motivo' => ['required', 'min:5', 'max:255']]);
        $this->servicio->anular($pago, $request->motivo, $request->user());

        return $this->ok(null, 'Pago anulado y saldos revertidos.');
    }

    /** RF-PEN-03: cronograma, pagos y saldos del alumno. */
    public function estadoCuenta(Alumno $alumno)
    {
        $alumno->load(['matriculas' => fn ($q) => $q->whereIn('estado', ['confirmada', 'retirada'])
            ->with('anioEscolar', 'seccion.grado.nivel', 'cuotas')]);
        $pagos = Pago::with('alumno', 'usuario')->where('alumno_id', $alumno->id)->orderByDesc('fecha')->orderByDesc('id')->get();

        return $this->ok([
            'alumno' => ['id' => $alumno->id, 'codigo' => $alumno->codigo, 'dni' => $alumno->dni, 'nombre' => $alumno->nombre_completo],
            'matriculas' => $alumno->matriculas->map(fn ($m) => [
                'codigo' => $m->codigo, 'anio' => $m->anioEscolar->anio, 'seccion' => $m->seccion->nombre_completo, 'estado' => $m->estado,
                'cuotas' => $m->cuotas->map(fn ($c) => self::cuota($c))->values(),
            ])->values(),
            'pagos' => $pagos->map(fn ($p) => self::fila($p))->values(),
        ]);
    }
}
