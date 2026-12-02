<?php

namespace App\Http\Controllers\Sistema;

use App\Http\Controllers\Controller;
use App\Models\MensajeContacto;
use App\Models\SolicitudAdmision;
use App\Services\WebGestionService;
use Illuminate\Http\Request;

/**
 * CU-21 Atender solicitudes de la página web. RF-WEB-04.
 */
class WebGestionController extends Controller
{
    public function __construct(private WebGestionService $gestion) {}

    public function mensajes()
    {
        return view('sistema.web.mensajes', ['mensajes' => $this->gestion->mensajes()]);
    }

    public function marcarLeido(MensajeContacto $mensaje)
    {
        $this->gestion->marcarLeido($mensaje);

        return back()->with('ok', 'Mensaje marcado como leído.');
    }

    public function admisiones(Request $request)
    {
        $solicitudes = $this->gestion->admisiones($request);

        return view('sistema.web.admisiones', ['solicitudes' => $solicitudes, 'estados' => SolicitudAdmision::ESTADOS]);
    }

    public function actualizarAdmision(Request $request, SolicitudAdmision $solicitud)
    {
        $this->gestion->actualizarAdmision($request, $solicitud);

        return back()->with('ok', 'Solicitud actualizada.');
    }
}
