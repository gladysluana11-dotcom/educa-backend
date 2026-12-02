<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Api\Concerns\RespondeJson;
use App\Http\Controllers\Controller;
use App\Models\AnioEscolar;
use App\Models\ConceptoPago;
use App\Models\Nivel;
use App\Models\Pago;
use App\Models\Seccion;
use Illuminate\Http\Request;

/** Listas para los formularios del frontend (años, secciones con vacantes, niveles, conceptos, medios de pago). */
class CatalogoApiController extends Controller
{
    use RespondeJson;

    public function index(Request $request)
    {
        $anio = AnioEscolar::activo();
        $anioId = $request->integer('anio_escolar_id') ?: $anio?->id;
        $secciones = Seccion::with('grado.nivel')->where('anio_escolar_id', $anioId ?? 0)->get()
            ->sortBy(fn ($s) => $s->grado->nivel->orden.'-'.$s->grado->orden.'-'.$s->nombre)
            ->map(fn ($s) => ['id' => $s->id, 'nombre' => $s->nombre_completo, 'vacantes' => $s->vacantesDisponibles()])
            ->values();

        return $this->ok([
            'anio_activo' => $anio ? ['id' => $anio->id, 'anio' => $anio->anio] : null,
            'anios' => AnioEscolar::orderByDesc('anio')->get(['id', 'anio', 'estado']),
            'secciones' => $secciones,
            'niveles' => Nivel::orderBy('orden')->get(['id', 'nombre']),
            'conceptos' => ConceptoPago::where('activo', true)->orderBy('nombre')->get(['id', 'nombre', 'tipo']),
            'medios_pago' => Pago::MEDIOS,
        ]);
    }
}
