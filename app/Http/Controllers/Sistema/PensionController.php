<?php

namespace App\Http\Controllers\Sistema;

use App\Http\Controllers\Controller;
use App\Models\AnioEscolar;
use App\Models\Auditoria;
use App\Models\ConceptoPago;
use App\Models\Cuota;
use App\Models\Nivel;
use App\Models\Tarifa;
use App\Services\PagoService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * CU-11 Configurar pensiones. RF-PEN-01, RF-PEN-02, RF-PEN-04.
 */
class PensionController extends Controller
{
    public function conceptos()
    {
        return view('sistema.pensiones.conceptos', ['conceptos' => ConceptoPago::orderBy('nombre')->get()]);
    }

    public function guardarConcepto(Request $request)
    {
        $datos = $request->validate([
            'nombre' => ['required', 'max:80', 'unique:conceptos_pago,nombre'],
            'tipo' => ['required', Rule::in(['matricula', 'pension', 'otro'])],
            'descripcion' => ['nullable', 'max:200'],
        ]);
        $concepto = ConceptoPago::create($datos + ['activo' => true]);
        Auditoria::registrar('crear', 'pensiones', $concepto, $concepto->nombre);

        return back()->with('ok', 'Concepto registrado.');
    }

    public function alternarConcepto(ConceptoPago $concepto)
    {
        $concepto->update(['activo' => ! $concepto->activo]);

        return back()->with('ok', 'Estado del concepto actualizado.');
    }

    public function tarifas(Request $request)
    {
        $anios = AnioEscolar::orderByDesc('anio')->get();
        $anioId = $request->integer('anio_escolar_id') ?: (AnioEscolar::activo()?->id ?? $anios->first()?->id);

        return view('sistema.pensiones.tarifas', [
            'anios' => $anios,
            'anioId' => $anioId,
            'tarifas' => Tarifa::with('nivel', 'concepto')->where('anio_escolar_id', $anioId)->orderBy('nivel_id')->get(),
            'niveles' => Nivel::orderBy('orden')->get(),
            'conceptos' => ConceptoPago::where('activo', true)->orderBy('nombre')->get(),
        ]);
    }

    /** Crea o actualiza la tarifa de un concepto para un nivel y año (afecta solo matrículas que se confirmen después). */
    public function guardarTarifa(Request $request)
    {
        $datos = $request->validate([
            'anio_escolar_id' => ['required', 'exists:anios_escolares,id'],
            'nivel_id' => ['required', 'exists:niveles,id'],
            'concepto_id' => ['required', 'exists:conceptos_pago,id'],
            'monto' => ['required', 'numeric', 'min:0.01', 'max:99999'],
            'numero_cuotas' => ['required', 'integer', 'min:1', 'max:12'],
            'mes_inicio' => ['required', 'integer', 'min:1', 'max:12'],
            'dia_vencimiento' => ['required', 'integer', 'min:1', 'max:31'],
        ]);
        if ($datos['mes_inicio'] + $datos['numero_cuotas'] - 1 > 12) {
            return back()->withErrors(['numero_cuotas' => 'Las cuotas no pueden pasar de diciembre del año escolar.'])->withInput();
        }

        $tarifa = Tarifa::updateOrCreate(
            ['anio_escolar_id' => $datos['anio_escolar_id'], 'nivel_id' => $datos['nivel_id'], 'concepto_id' => $datos['concepto_id']],
            $datos
        );
        Auditoria::registrar('guardar', 'pensiones', $tarifa, 'Tarifa S/ '.$tarifa->monto);

        return back()->with('ok', 'Tarifa guardada.');
    }

    public function eliminarTarifa(Tarifa $tarifa)
    {
        $tarifa->delete();
        Auditoria::registrar('eliminar', 'pensiones', $tarifa);

        return back()->with('ok', 'Tarifa eliminada.');
    }

    public function descuento(Request $request, Cuota $cuota, PagoService $servicio)
    {
        $d = $request->validate([
            'monto' => ['required', 'numeric', 'min:0.01'],
            'motivo' => ['required', 'min:5', 'max:200'],
        ]);
        $servicio->aplicarDescuento($cuota, (float) $d['monto'], $d['motivo']);

        return back()->with('ok', 'Descuento aplicado.');
    }
}
