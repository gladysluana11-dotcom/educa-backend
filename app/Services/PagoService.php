<?php

namespace App\Services;

use App\Models\Auditoria;
use App\Models\Cuota;
use App\Models\DetallePago;
use App\Models\Pago;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Registro y anulación de pagos. RF-PAG-01..04, RN-07, RN-09, RN-10, RN-11, RN-12.
 * Los cálculos se realizan en céntimos (enteros) para evitar errores de redondeo.
 */
class PagoService
{
    /**
     * @param  array{alumno_id:int, fecha:string, medio:string, numero_operacion:?string, observacion:?string, aplicaciones:array<int,float|string>}  $datos
     */
    public function registrar(array $datos, User $usuario): Pago
    {
        $aplicaciones = collect($datos['aplicaciones'] ?? [])
            ->map(fn ($m) => (int) round(((float) $m) * 100))
            ->filter(fn ($c) => $c > 0);

        if ($aplicaciones->isEmpty()) {
            throw ValidationException::withMessages(['aplicaciones' => 'Indique el monto a pagar en al menos una cuota.']);
        }

        if ($datos['medio'] !== 'efectivo' && empty($datos['numero_operacion'])) {
            throw ValidationException::withMessages(['numero_operacion' => 'RN-10: el número de operación es obligatorio para pagos que no son en efectivo.']);
        }

        return DB::transaction(function () use ($datos, $aplicaciones, $usuario) {
            $cuotas = Cuota::with('matricula')
                ->whereIn('id', $aplicaciones->keys())
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            $totalCent = 0;
            foreach ($aplicaciones as $cuotaId => $cent) {
                $cuota = $cuotas->get($cuotaId);
                if (! $cuota || (int) $cuota->matricula->alumno_id !== (int) $datos['alumno_id']) {
                    throw ValidationException::withMessages(['aplicaciones' => "La cuota {$cuotaId} no pertenece al alumno seleccionado."]);
                }
                if (! in_array($cuota->estado, ['pendiente', 'parcial'], true)) {
                    throw ValidationException::withMessages(['aplicaciones' => "La cuota \"{$cuota->descripcion}\" no admite pagos (estado {$cuota->estado})."]);
                }
                $saldoCent = (int) round($cuota->saldo * 100);
                if ($cent > $saldoCent) {
                    throw ValidationException::withMessages(['aplicaciones' => "RN-09: el monto aplicado a \"{$cuota->descripcion}\" supera su saldo (S/ ".number_format($saldoCent / 100, 2).').']);
                }
                $totalCent += $cent;
            }

            $pago = Pago::create([
                'alumno_id' => $datos['alumno_id'],
                'user_id' => $usuario->id,
                'fecha' => $datos['fecha'],
                'monto_total' => $totalCent / 100,
                'medio' => $datos['medio'],
                'numero_operacion' => $datos['numero_operacion'] ?? null,
                'observacion' => $datos['observacion'] ?? null,
                'comprobante_url' => $datos['comprobante_url'] ?? null,
                'estado' => 'registrado',
            ]);
            $pago->numero_recibo = sprintf('R%06d', $pago->id);
            $pago->save();

            foreach ($aplicaciones as $cuotaId => $cent) {
                $cuota = $cuotas->get($cuotaId);
                DetallePago::create(['pago_id' => $pago->id, 'cuota_id' => $cuota->id, 'monto_aplicado' => $cent / 100]);
                $cuota->monto_pagado = ((int) round(((float) $cuota->monto_pagado) * 100) + $cent) / 100;
                $cuota->recalcularEstado();
                $cuota->save();
            }

            Auditoria::registrar('registrar', 'pagos', $pago, "Recibo {$pago->numero_recibo} por S/ ".number_format($totalCent / 100, 2));

            return $pago;
        });
    }

    /** RN-11: la anulación exige motivo, revierte los montos aplicados y conserva el registro. */
    public function anular(Pago $pago, string $motivo, User $usuario): void
    {
        if ($pago->estado !== 'registrado') {
            throw ValidationException::withMessages(['motivo' => 'El pago ya se encuentra anulado.']);
        }

        DB::transaction(function () use ($pago, $motivo, $usuario) {
            $pago->load('detalles');
            foreach ($pago->detalles as $detalle) {
                $cuota = Cuota::lockForUpdate()->findOrFail($detalle->cuota_id);
                $nuevoCent = (int) round(((float) $cuota->monto_pagado) * 100) - (int) round(((float) $detalle->monto_aplicado) * 100);
                $cuota->monto_pagado = max(0, $nuevoCent) / 100;
                $cuota->recalcularEstado();
                $cuota->save();
            }

            $pago->update([
                'estado' => 'anulado',
                'motivo_anulacion' => $motivo,
                'anulado_por' => $usuario->id,
                'anulado_en' => now(),
            ]);
            Auditoria::registrar('anular', 'pagos', $pago, "Recibo {$pago->numero_recibo}. Motivo: {$motivo}");
        });
    }

    /** RF-PEN-04: descuento o exoneración autorizada sobre el saldo de una cuota. */
    public function aplicarDescuento(Cuota $cuota, float $monto, string $motivo): void
    {
        if (! in_array($cuota->estado, ['pendiente', 'parcial'], true)) {
            throw ValidationException::withMessages(['monto' => 'Solo se aplican descuentos a cuotas con saldo.']);
        }
        $cent = (int) round($monto * 100);
        $saldoCent = (int) round($cuota->saldo * 100);
        if ($cent <= 0 || $cent > $saldoCent) {
            throw ValidationException::withMessages(['monto' => 'El descuento debe ser mayor a cero y no superar el saldo de la cuota.']);
        }

        $cuota->descuento = ((int) round(((float) $cuota->descuento) * 100) + $cent) / 100;
        $cuota->motivo_descuento = $motivo;
        $cuota->recalcularEstado();
        $cuota->save();
        Auditoria::registrar('descuento', 'pensiones', $cuota, 'S/ '.number_format($monto, 2)." - {$motivo}");
    }
}
