<?php

namespace App\Services;

use App\Models\MensajeContacto;
use App\Models\SolicitudAdmision;

class PublicoService
{
    public function enviarAdmision(array $datos): SolicitudAdmision
    {
        unset($datos['acepta']);

        return SolicitudAdmision::create($datos + ['estado' => 'nueva']);
    }

    public function enviarContacto(array $datos): MensajeContacto
    {
        return MensajeContacto::create($datos + ['leido' => false]);
    }
}
