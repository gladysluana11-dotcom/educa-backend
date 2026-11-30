<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class UnidadDidactica extends Model
{
    protected $table = 'unidades_didacticas';

    protected $fillable = ['asignacion_id', 'numero', 'titulo', 'fecha_inicio', 'fecha_fin', 'porcentaje_avance', 'estado'];

    protected function casts(): array
    {
        return [
            'fecha_inicio' => 'date',
            'fecha_fin' => 'date',
            'porcentaje_avance' => 'decimal:2',
        ];
    }

    public function asignacion()
    {
        return $this->belongsTo(Asignacion::class, 'asignacion_id');
    }

    public function avances()
    {
        return $this->hasMany(AvanceUnidad::class, 'unidad_id')->orderByDesc('fecha')->orderByDesc('id');
    }

    /** RF-AVA-04: alerta de retraso cuando venció la fecha fin y no llegó al 100 %. */
    public function getRetrasadaAttribute(): bool
    {
        return (float) $this->porcentaje_avance < 100 && $this->fecha_fin->lt(today());
    }
}
