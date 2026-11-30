<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AvanceUnidad extends Model
{
    protected $table = 'avances_unidad';

    protected $fillable = ['unidad_id', 'user_id', 'fecha', 'porcentaje', 'actividades', 'observaciones'];

    protected function casts(): array
    {
        return ['fecha' => 'date', 'porcentaje' => 'decimal:2'];
    }

    public function unidad()
    {
        return $this->belongsTo(UnidadDidactica::class, 'unidad_id');
    }

    public function usuario()
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
