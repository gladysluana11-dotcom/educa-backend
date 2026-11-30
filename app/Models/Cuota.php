<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class Cuota extends Model
{
    protected $table = 'cuotas';

    protected $fillable = [
        'matricula_id', 'concepto_id', 'descripcion', 'periodo', 'monto', 'descuento',
        'monto_pagado', 'fecha_vencimiento', 'estado', 'motivo_descuento',
    ];

    protected function casts(): array
    {
        return [
            'monto' => 'decimal:2',
            'descuento' => 'decimal:2',
            'monto_pagado' => 'decimal:2',
            'fecha_vencimiento' => 'date',
        ];
    }

    public function matricula()
    {
        return $this->belongsTo(Matricula::class, 'matricula_id');
    }

    public function concepto()
    {
        return $this->belongsTo(ConceptoPago::class, 'concepto_id');
    }

    public function detalles()
    {
        return $this->hasMany(DetallePago::class, 'cuota_id');
    }

    /** RN-07: saldo = monto - descuento - monto pagado. */
    public function getSaldoAttribute(): float
    {
        return round((float) $this->monto - (float) $this->descuento - (float) $this->monto_pagado, 2);
    }

    /** RN-08: una cuota con saldo y fecha de vencimiento pasada se muestra como "vencida". */
    public function getEstadoVisibleAttribute(): string
    {
        if (in_array($this->estado, ['pendiente', 'parcial'], true) && $this->fecha_vencimiento->lt(today())) {
            return 'vencida';
        }

        return $this->estado;
    }

    /** Recalcula el estado almacenado a partir de los importes. */
    public function recalcularEstado(): void
    {
        if ($this->estado === 'anulada') {
            return;
        }
        $saldo = $this->saldo;
        if ($saldo <= 0) {
            $this->estado = 'pagada';
        } elseif ((float) $this->monto_pagado > 0) {
            $this->estado = 'parcial';
        } else {
            $this->estado = 'pendiente';
        }
    }

    public function scopeConSaldo(Builder $q): Builder
    {
        return $q->whereIn('cuotas.estado', ['pendiente', 'parcial']);
    }

    public function scopeVencidas(Builder $q): Builder
    {
        return $q->conSaldo()->whereDate('cuotas.fecha_vencimiento', '<', today());
    }
}
