<?php

namespace App\Http\Controllers\Sistema;

use App\Http\Controllers\Controller;
use App\Models\Alumno;
use App\Models\Cuota;
use App\Models\Pago;
use App\Services\PagoService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * CU-12 Registrar pago, CU-13 Anular pago, CU-14 Consultar estado de cuenta.
 * RF-PAG-01..05, RF-PEN-03.
 */
class PagoController extends Controller
{
    public function __construct(private PagoService $servicio)
    {
    }

    public function index(Request $request)
    {
        $pagos = Pago::with('alumno', 'usuario')
            ->when($request->filled('desde'), fn ($q) => $q->whereDate('fecha', '>=', $request->desde))
            ->when($request->filled('hasta'), fn ($q) => $q->whereDate('fecha', '<=', $request->hasta))
            ->when($request->filled('medio'), fn ($q) => $q->where('medio', $request->medio))
            ->when($request->filled('estado'), fn ($q) => $q->where('estado', $request->estado))
            ->when($request->filled('q'), fn ($q) => $q->where(fn ($w) => $w->where('numero_recibo', $request->q)
                ->orWhereHas('alumno', fn ($a) => $a->where('apellidos', 'like', '%'.$request->q.'%')->orWhere('dni', $request->q))))
            ->orderByDesc('id')
            ->paginate(20)
            ->withQueryString();

        return view('sistema.pagos.index', ['pagos' => $pagos, 'medios' => Pago::MEDIOS]);
    }

    public function create(Request $request)
    {
        $alumno = $request->filled('alumno_id') ? Alumno::find($request->alumno_id) : null;
        $resultados = (! $alumno && $request->filled('q'))
            ? Alumno::where(fn ($w) => $w->where('apellidos', 'like', '%'.$request->q.'%')
                ->orWhere('dni', $request->q)->orWhere('codigo', $request->q))->limit(15)->get()
            : collect();

        $cuotas = $alumno
            ? Cuota::with('matricula.anioEscolar')
                ->whereHas('matricula', fn ($m) => $m->where('alumno_id', $alumno->id))
                ->conSaldo()
                ->orderBy('fecha_vencimiento')
                ->get()
            : collect();

        return view('sistema.pagos.create', ['alumno' => $alumno, 'resultados' => $resultados, 'cuotas' => $cuotas, 'medios' => Pago::MEDIOS]);
    }

    public function store(Request $request)
    {
        $datos = $request->validate([
            'alumno_id' => ['required', 'exists:alumnos,id'],
            'fecha' => ['required', 'date', 'before_or_equal:today'],
            'medio' => ['required', Rule::in(Pago::MEDIOS)],
            'numero_operacion' => ['nullable', 'max:50'],
            'observacion' => ['nullable', 'max:255'],
            'aplicaciones' => ['required', 'array'],
            'aplicaciones.*' => ['nullable', 'numeric', 'min:0'],
        ]);

        $pago = $this->servicio->registrar($datos, $request->user());

        return redirect()->route('sistema.pagos.show', $pago)->with('ok', "Pago registrado. Recibo {$pago->numero_recibo}.");
    }

    public function show(Pago $pago)
    {
        $pago->load('alumno', 'usuario', 'anuladoPor', 'detalles.cuota');

        return view('sistema.pagos.show', compact('pago'));
    }

    public function anular(Request $request, Pago $pago)
    {
        $request->validate(['motivo' => ['required', 'min:5', 'max:255']]);
        $this->servicio->anular($pago, $request->motivo, $request->user());

        return back()->with('ok', 'Pago anulado y saldos revertidos.');
    }

    /** RF-PEN-03: estado de cuenta del alumno (cronograma, pagos y saldos). */
    public function estadoCuenta(Alumno $alumno)
    {
        $alumno->load(['matriculas' => fn ($q) => $q->whereIn('estado', ['confirmada', 'retirada'])
            ->with('anioEscolar', 'seccion.grado.nivel', 'cuotas')]);
        $pagos = Pago::where('alumno_id', $alumno->id)->orderByDesc('fecha')->orderByDesc('id')->get();

        return view('sistema.alumnos.estado_cuenta', compact('alumno', 'pagos'));
    }
}
