<?php

namespace App\Services;

use App\Models\Auditoria;
use App\Models\MensajeContacto;
use App\Models\SolicitudAdmision;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class WebGestionService
{
    public function mensajes(): LengthAwarePaginator
    {
        return MensajeContacto::orderBy('leido')->orderByDesc('id')->paginate(20);
    }

    public function marcarLeido(MensajeContacto $mensaje): MensajeContacto
    {
        $mensaje->update(['leido' => true]);

        return $mensaje->refresh();
    }

    public function admisiones(Request $request): LengthAwarePaginator
    {
        $request->validate([
            'estado' => ['nullable', Rule::in(SolicitudAdmision::ESTADOS)],
            'page' => ['nullable', 'integer', 'min:1'],
        ]);

        return SolicitudAdmision::with('nivel')
            ->when($request->filled('estado'), fn ($q) => $q->where('estado', $request->estado))
            ->orderByDesc('id')->paginate(20)->withQueryString();
    }

    public function actualizarAdmision(Request $request, SolicitudAdmision $solicitud): SolicitudAdmision
    {
        $datos = $request->validate(['estado' => ['required', Rule::in(SolicitudAdmision::ESTADOS)]]);
        $solicitud->update(['estado' => $datos['estado']]);
        Auditoria::registrar('actualizar', 'web', $solicitud, 'Estado: '.$datos['estado']);

        return $solicitud->refresh()->load('nivel');
    }
}
