<?php

namespace App\Http\Controllers\Sistema;

use App\Http\Controllers\Controller;
use App\Models\AsistenciaDocente;
use App\Models\Comunicado;
use App\Services\IndicadoresService;
use App\Services\PerfilService;
use Illuminate\Http\Request;

/**
 * CU-02 Consultar dashboard (RF-REP-01) y CU-03 Cambiar contraseña (RF-SEG-05).
 */
class DashboardController extends Controller
{
    public function index(Request $request, IndicadoresService $indicadores)
    {
        $usuario = $request->user();
        $resumen = $usuario->tienePermiso('dashboard.ver') ? $indicadores->resumen() : null;
        $ingresos = $resumen ? $indicadores->ingresosMensuales(now()->year) : [];
        $miAsistencia = $usuario->docente
            ? AsistenciaDocente::where('docente_id', $usuario->docente->id)->whereDate('fecha', today())->first()
            : null;
        $comunicados = Comunicado::visiblesPara(['todos', 'docentes'])->limit(5)->get();

        return view('sistema.dashboard', compact('usuario', 'resumen', 'ingresos', 'miAsistencia', 'comunicados'));
    }

    public function perfil(Request $request)
    {
        return view('sistema.perfil', ['usuario' => $request->user()]);
    }

    public function cambiarPassword(Request $request, PerfilService $perfil)
    {
        $perfil->cambiarPassword($request);

        return back()->with('ok', 'La contraseña se actualizó correctamente.');
    }
}
