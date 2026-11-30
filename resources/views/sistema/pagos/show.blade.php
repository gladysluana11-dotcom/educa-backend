@extends('layouts.sistema')
@section('titulo', 'Constancia de pago')
@section('contenido')
<div class="card" style="max-width:760px">
    <div style="display:flex;justify-content:space-between">
        <div>
            <h2>{{ $colegio->nombre }}</h2>
            <p class="muted">{{ $colegio->direccion }}, {{ $colegio->distrito }} {{ $colegio->ruc ? '· RUC '.$colegio->ruc : '' }}</p>
        </div>
        <div class="derecha">
            <h2>CONSTANCIA DE PAGO</h2>
            <p><strong>N.º {{ $pago->numero_recibo }}</strong></p>
            <span class="badge badge-{{ $pago->estado }}">{{ $pago->estado }}</span>
        </div>
    </div>
    <table>
        <tr><th style="width:170px">Alumno</th><td>{{ $pago->alumno->nombre_completo }} · {{ $pago->alumno->codigo }} · DNI {{ $pago->alumno->dni }}</td></tr>
        <tr><th>Fecha de pago</th><td>{{ $pago->fecha->format('d/m/Y') }}</td></tr>
        <tr><th>Medio</th><td>{{ ucfirst($pago->medio) }} {{ $pago->numero_operacion ? '· Operación '.$pago->numero_operacion : '' }}</td></tr>
        <tr><th>Registrado por</th><td>{{ $pago->usuario->name }} · {{ $pago->created_at->format('d/m/Y H:i') }}</td></tr>
        @if($pago->observacion)<tr><th>Observación</th><td>{{ $pago->observacion }}</td></tr>@endif
    </table>
    <h3 style="margin-top:14px">Detalle</h3>
    <table>
        <thead><tr><th>Concepto</th><th class="num">Importe (S/)</th></tr></thead>
        <tbody>
        @foreach($pago->detalles as $d)
            <tr><td>{{ $d->cuota->descripcion }}</td><td class="num">{{ number_format($d->monto_aplicado, 2) }}</td></tr>
        @endforeach
        </tbody>
        <tfoot><tr><th class="num">TOTAL</th><th class="num">S/ {{ number_format($pago->monto_total, 2) }}</th></tr></tfoot>
    </table>
    @if($pago->estado === 'anulado')
        <div class="alerta alerta-error" style="margin-top:12px">Anulado el {{ $pago->anulado_en?->format('d/m/Y H:i') }} por {{ $pago->anuladoPor?->name }}. Motivo: {{ $pago->motivo_anulacion }}</div>
    @endif
    <p class="muted" style="margin-top:14px">Documento interno de control. No reemplaza al comprobante de pago electrónico emitido conforme a la normativa de SUNAT.</p>
    <div class="acciones no-imprimir">
        <button class="btn btn-sec" onclick="window.print()">Imprimir / PDF</button>
        <a class="btn btn-sec" href="{{ route('sistema.alumnos.estado-cuenta', $pago->alumno) }}">Estado de cuenta</a>
        @if($pago->estado === 'registrado' && auth()->user()->tienePermiso('pagos.anular'))
            <form method="POST" action="{{ route('sistema.pagos.anular', $pago) }}" class="acciones" onsubmit="return confirm('¿Anular este pago? Se revertirán los saldos.')">
                @csrf
                <input name="motivo" placeholder="Motivo de anulación" required>
                <button class="btn btn-peligro">Anular pago</button>
            </form>
        @endif
    </div>
</div>
@endsection
