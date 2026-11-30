<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Tarifa extends Model
{
    protected $table = 'tarifas';

    protected $fillable = ['anio_escolar_id', 'nivel_id', 'concepto_id', 'monto', 'numero_cuotas', 'mes_inicio', 'dia_vencimiento'];

    protected function casts(): array
    {
        return ['monto' => 'decimal:2'];
    }

    public function anioEscolar()
    {
        return $this->belongsTo(AnioEscolar::class, 'anio_escolar_id');
    }

    public function nivel()
    {
        return $this->belongsTo(Nivel::class, 'nivel_id');
    }

    public function concepto()
    {
        return $this->belongsTo(ConceptoPago::class, 'concepto_id');
    }
}
