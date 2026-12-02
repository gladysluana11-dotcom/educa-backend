<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Api\Concerns\RespondeJson;
use App\Http\Controllers\Controller;
use App\Http\Controllers\Sistema\DeudaController;
use App\Models\AnioEscolar;
use App\Models\Auditoria;
use App\Models\ConceptoPago;
use App\Models\Cuota;
use App\Models\Tarifa;
use App\Services\PagoService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/** API: conceptos, tarifas, descuentos (CU-11) y deudas (CU-15). RF-PEN-01, RF-PEN-02, RF-PEN-04, RF-DEU-01. */
class PensionApiController extends Controller
{
    use RespondeJson;

    public function conceptos()
    {
        return $this->ok(ConceptoPago::orderBy('nombre')->get(['id', 'nombre', 'tipo', 'descripcion', 'activo']));
    }

    public function guardarConcepto(Request $request)
    {
        $datos = $request->validate([
            'nombre' => ['required', 'max:80', 'unique:conceptos_pago,nombre'],
            'tipo' => ['required', Rule::in(['matricula', 'pension', 'otro'])],
            'descripcion' => ['nullable', 'max:200'],
        ]);
        $c = ConceptoPago::create($datos + ['activo' => true]);
        Auditoria::registrar('crear', 'pensiones', $c, $c->nombre);

        return $this->ok($c, 'Concepto registrado.', null, 201);
    }

    public function alternarConcepto(ConceptoPago $concepto)
    {
        $concepto->update(['activo' => ! $concepto->activo]);

        return $this->ok($concepto, 'Estado del concepto actualizado.');
    }

    public function tarifas(Request $request)
    {
        $anioId = $request->integer('anio_escolar_id') ?: AnioEscolar::activo()?->id;

        return $this->ok(Tarifa::with('nivel', 'concepto')->where('anio_escolar_id', $anioId ?? 0)->orderBy('nivel_id')->get()
            ->map(fn ($t) => [
                'id' => $t->id, 'nivel' => $t->nivel->nombre, 'concepto' => $t->concepto->nombre, 'monto' => (float) $t->monto,
                'mes_inicio' => $t->mes_inicio, 'numero_cuotas' => $t->numero_cuotas,
                'dia_vencimiento' => $t->dia_vencimiento,
            ])->values());
    }

    public function guardarTarifa(Request $request)
    {
        $d = $request->validate([
            'anio_escolar_id' => ['required', 'exists:anios_escolares,id'],
            'nivel_id' => ['required', 'exists:niveles,id'],
            'concepto_id' => ['required', 'exists:conceptos_pago,id'],
            'monto' => ['required', 'numeric', 'min:0.01', 'max:99999'],
            'numero_cuotas' => ['required', 'integer', 'min:1', 'max:12'],
            'mes_inicio' => ['required', 'integer', 'min:1', 'max:12'],
            'dia_vencimiento' => ['required', 'integer', 'min:1', 'max:31'],
        ]);
        if ($d['mes_inicio'] + $d['numero_cuotas'] - 1 > 12) {
            throw ValidationException::withMessages(['numero_cuotas' => 'Las cuotas no pueden pasar de diciembre del año escolar.']);
        }
        $t = Tarifa::updateOrCreate(
            ['anio_escolar_id' => $d['anio_escolar_id'], 'nivel_id' => $d['nivel_id'], 'concepto_id' => $d['concepto_id']], $d
        );
        Auditoria::registrar('guardar', 'pensiones', $t, 'Tarifa S/ '.$t->monto);

        return $this->ok($t, 'Tarifa guardada.');
    }

    public function eliminarTarifa(Tarifa $tarifa)
    {
        $tarifa->delete();
        Auditoria::registrar('eliminar', 'pensiones', $tarifa);

        return $this->ok(null, 'Tarifa eliminada.');
    }

    public function descuento(Request $request, Cuota $cuota, PagoService $servicio)
    {
        $d = $request->validate(['monto' => ['required', 'numeric', 'min:0.01'], 'motivo' => ['required', 'min:5', 'max:200']]);
        $servicio->aplicarDescuento($cuota, (float) $d['monto'], $d['motivo']);

        return $this->ok(PagoApiController::cuota($cuota->refresh()), 'Descuento aplicado.');
    }

    /** Alumnos con cuotas vencidas + cuotas que vencen en los próximos 7 días. */
    public function deudas(Request $request)
    {
        $seccionId = $request->integer('seccion_id') ?: null;
        $deudores = DeudaController::deudores($seccionId)->map(fn ($d) => [
            'alumno' => ['id' => $d->alumno->id, 'codigo' => $d->alumno->codigo, 'nombre' => $d->alumno->nombre_completo],
            'seccion' => $d->seccion, 'apoderado' => $d->apoderado, 'telefono' => $d->telefono,
            'cuotas' => $d->cuotas, 'total' => $d->total, 'mas_antigua' => $d->mas_antigua?->toDateString(),
        ])->values();

        $porVencer = Cuota::with('matricula.alumno')->conSaldo()
            ->whereBetween('fecha_vencimiento', [today(), today()->addDays(7)])
            ->when($seccionId, fn ($q) => $q->whereHas('matricula', fn ($m) => $m->where('seccion_id', $seccionId)))
            ->orderBy('fecha_vencimiento')->get()
            ->map(fn ($c) => PagoApiController::cuota($c) + ['alumno' => $c->matricula->alumno->nombre_completo])->values();

        return $this->ok(['deudores' => $deudores, 'por_vencer' => $porVencer]);
    }
}
