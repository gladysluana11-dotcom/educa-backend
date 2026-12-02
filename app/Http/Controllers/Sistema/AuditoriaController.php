<?php

namespace App\Http\Controllers\Sistema;

use App\Http\Controllers\Controller;
use App\Services\AuditoriaService;
use Illuminate\Http\Request;

/**
 * CU-05 Consultar auditoría. RF-SEG-07.
 */
class AuditoriaController extends Controller
{
    public function __construct(private AuditoriaService $auditoria) {}

    public function index(Request $request)
    {
        $registros = $this->auditoria->buscar($request);
        $modulos = $this->auditoria->modulos();

        return view('sistema.auditoria.index', compact('registros', 'modulos'));
    }
}
