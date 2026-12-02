<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Api\Concerns\RespondeJson;
use App\Http\Controllers\Controller;
use App\Models\MensajeContacto;
use App\Models\SolicitudAdmision;
use App\Services\WebGestionService;
use Illuminate\Http\Request;

class WebGestionApiController extends Controller
{
    use RespondeJson;

    public function __construct(private WebGestionService $gestion) {}

    public function mensajes()
    {
        return $this->paginado($this->gestion->mensajes(), fn (MensajeContacto $mensaje) => [
            'id' => $mensaje->id,
            'fecha' => $mensaje->created_at?->toIso8601String(),
            'nombre' => $mensaje->nombre,
            'email' => $mensaje->email,
            'telefono' => $mensaje->telefono,
            'asunto' => $mensaje->asunto,
            'mensaje' => $mensaje->mensaje,
            'leido' => $mensaje->leido,
        ]);
    }

    public function marcarLeido(MensajeContacto $mensaje)
    {
        $mensaje = $this->gestion->marcarLeido($mensaje);

        return $this->ok(['id' => $mensaje->id, 'leido' => $mensaje->leido], 'Mensaje marcado como leído.');
    }

    public function admisiones(Request $request)
    {
        return $this->paginado($this->gestion->admisiones($request), fn (SolicitudAdmision $solicitud) => [
            'id' => $solicitud->id,
            'fecha' => $solicitud->created_at?->toIso8601String(),
            'alumno' => $solicitud->alumno_nombre,
            'fecha_nacimiento' => $solicitud->alumno_fecha_nacimiento?->toDateString(),
            'nivel' => $solicitud->nivel?->nombre,
            'grado_interes' => $solicitud->grado_interes,
            'apoderado' => $solicitud->apoderado_nombre,
            'apoderado_dni' => $solicitud->apoderado_dni,
            'telefono' => $solicitud->telefono,
            'email' => $solicitud->email,
            'estado' => $solicitud->estado,
        ]);
    }

    public function actualizarAdmision(Request $request, SolicitudAdmision $solicitud)
    {
        $solicitud = $this->gestion->actualizarAdmision($request, $solicitud);

        return $this->ok(['id' => $solicitud->id, 'estado' => $solicitud->estado], 'Solicitud actualizada.');
    }
}
