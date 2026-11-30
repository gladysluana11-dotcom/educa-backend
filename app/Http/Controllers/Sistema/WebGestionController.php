<?php

namespace App\Http\Controllers\Sistema;

use App\Http\Controllers\Controller;
use App\Models\Auditoria;
use App\Models\MensajeContacto;
use App\Models\SolicitudAdmision;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * CU-21 Atender solicitudes de la página web. RF-WEB-04.
 */
class WebGestionController extends Controller
{
    public function mensajes()
    {
        return view('sistema.web.mensajes', ['mensajes' => MensajeContacto::orderBy('leido')->orderByDesc('id')->paginate(20)]);
    }

    public function marcarLeido(MensajeContacto $mensaje)
    {
        $mensaje->update(['leido' => true]);

        return back()->with('ok', 'Mensaje marcado como leído.');
    }

    public function admisiones(Request $request)
    {
        $solicitudes = SolicitudAdmision::with('nivel')
            ->when($request->filled('estado'), fn ($q) => $q->where('estado', $request->estado))
            ->orderByDesc('id')->paginate(20)->withQueryString();

        return view('sistema.web.admisiones', ['solicitudes' => $solicitudes, 'estados' => SolicitudAdmision::ESTADOS]);
    }

    public function actualizarAdmision(Request $request, SolicitudAdmision $solicitud)
    {
        $request->validate(['estado' => ['required', Rule::in(SolicitudAdmision::ESTADOS)]]);
        $solicitud->update(['estado' => $request->estado]);
        Auditoria::registrar('actualizar', 'web', $solicitud, 'Estado: '.$request->estado);

        return back()->with('ok', 'Solicitud actualizada.');
    }
}
