<?php

namespace App\Http\Controllers\Sistema;

use App\Http\Controllers\Controller;
use App\Models\AsistenciaDocente;
use App\Models\Auditoria;
use App\Models\Comunicado;
use App\Services\IndicadoresService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;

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

    public function cambiarPassword(Request $request)
    {
        $request->validate([
            'password_actual' => ['required', 'current_password'],
            'password' => ['required', 'confirmed', Password::min(8)->letters()->numbers()],
        ]);

        $usuario = $request->user();
        $usuario->password = $request->input('password');
        $usuario->save();
        Auditoria::registrar('cambiar_password', 'seguridad', $usuario);

        return back()->with('ok', 'La contraseña se actualizó correctamente.');
    }
}
