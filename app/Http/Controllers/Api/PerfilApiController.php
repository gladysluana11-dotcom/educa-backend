<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Api\Concerns\RespondeJson;
use App\Http\Controllers\Controller;
use App\Services\PerfilService;
use Illuminate\Http\Request;

class PerfilApiController extends Controller
{
    use RespondeJson;

    public function cambiarPassword(Request $request, PerfilService $perfil)
    {
        $perfil->cambiarPassword($request, 'sanctum');

        return $this->ok(null, 'La contraseña se actualizó correctamente.');
    }
}
