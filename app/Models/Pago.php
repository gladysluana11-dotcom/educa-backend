<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Pago extends Model
{
    public const MEDIOS = ['efectivo', 'transferencia', 'deposito', 'yape', 'plin', 'tarjeta'];

    protected $table = 'pagos';

    protected $fillable = [
        'numero_recibo', 'alumno_id', 'user_id', 'fecha', 'monto_total', 'medio', 'numero_operacion',
        'observacion', 'estado', 'motivo_anulacion', 'anulado_por', 'anulado_en', 'comprobante_url',
    ];

    protected function casts(): array
    {
        return [
            'fecha' => 'date',
            'monto_total' => 'decimal:2',
            'anulado_en' => 'datetime',
        ];
    }

    public function alumno()
    {
        return $this->belongsTo(Alumno::class, 'alumno_id');
    }

    public function usuario()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function anuladoPor()
    {
        return $this->belongsTo(User::class, 'anulado_por');
    }

    public function detalles()
    {
        return $this->hasMany(DetallePago::class, 'pago_id');
    }
}
