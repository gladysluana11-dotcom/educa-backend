<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DetallePago extends Model
{
    protected $table = 'detalle_pagos';

    protected $fillable = ['pago_id', 'cuota_id', 'monto_aplicado'];

    protected function casts(): array
    {
        return ['monto_aplicado' => 'decimal:2'];
    }

    public function pago()
    {
        return $this->belongsTo(Pago::class, 'pago_id');
    }

    public function cuota()
    {
        return $this->belongsTo(Cuota::class, 'cuota_id');
    }
}
