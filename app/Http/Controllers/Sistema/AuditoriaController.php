<?php

namespace App\Http\Controllers\Sistema;

use App\Http\Controllers\Controller;
use App\Models\Auditoria;
use Illuminate\Http\Request;

/**
 * CU-05 Consultar auditoría. RF-SEG-07.
 */
class AuditoriaController extends Controller
{
    public function index(Request $request)
    {
        $registros = Auditoria::with('usuario')
            ->when($request->filled('modulo'), fn ($q) => $q->where('modulo', $request->modulo))
            ->when($request->filled('desde'), fn ($q) => $q->whereDate('created_at', '>=', $request->desde))
            ->when($request->filled('hasta'), fn ($q) => $q->whereDate('created_at', '<=', $request->hasta))
            ->orderByDesc('id')
            ->paginate(25)
            ->withQueryString();

        $modulos = Auditoria::select('modulo')->distinct()->orderBy('modulo')->pluck('modulo');

        return view('sistema.auditoria.index', compact('registros', 'modulos'));
    }
}
