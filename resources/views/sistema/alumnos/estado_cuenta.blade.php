@extends('layouts.sistema')
@section('titulo', 'Estado de cuenta')
@section('contenido')
<div class="card">
    <div style="display:flex;justify-content:space-between">
        <div>
            <h2>{{ $alumno->nombre_completo }}</h2>
            <p class="muted">Código {{ $alumno->codigo }} · DNI {{ $alumno->dni }} · Emitido el {{ now()->format('d/m/Y H:i') }}</p>
        </div>
        <div class="acciones no-imprimir">
            <button class="btn btn-sec" onclick="window.print()">Imprimir / PDF</button>
            @if(auth()->user()->tienePermiso('pagos.registrar'))<a class="btn btn-ok" href="{{ route('sistema.pagos.create', ['alumno_id' => $alumno->id]) }}">Registrar pago</a>@endif
        </div>
    </div>
</div>

@forelse($alumno->matriculas as $m)
    @php($cuotas = $m->cuotas->where('estado', '!=', 'anulada'))
    <div class="card">
        <h2>Año {{ $m->anioEscolar->anio }} · {{ $m->seccion->nombre_completo }} <span class="badge badge-{{ $m->estado }}">{{ $m->estado }}</span></h2>
        <table>
            <thead><tr><th>Concepto</th><th>Vencimiento</th><th class="num">Monto</th><th class="num">Descuento</th><th class="num">Pagado</th><th class="num">Saldo</th><th>Estado</th>
                @if(auth()->user()->tienePermiso('pensiones.gestionar'))<th class="no-imprimir">Descuento</th>@endif</tr></thead>
            <tbody>
            @foreach($cuotas as $c)
                <tr>
                    <td>{{ $c->descripcion }}</td>
                    <td>{{ $c->fecha_vencimiento->format('d/m/Y') }}</td>
                    <td class="num">{{ number_format($c->monto, 2) }}</td>
                    <td class="num">{{ number_format($c->descuento, 2) }} @if($c->motivo_descuento)<br><span class="muted">{{ $c->motivo_descuento }}</span>@endif</td>
                    <td class="num">{{ number_format($c->monto_pagado, 2) }}</td>
                    <td class="num"><strong>{{ number_format($c->saldo, 2) }}</strong></td>
                    <td><span class="badge badge-{{ $c->estado_visible }}">{{ $c->estado_visible }}</span></td>
                    @if(auth()->user()->tienePermiso('pensiones.gestionar'))
                        <td class="no-imprimir">
                            @if($c->saldo > 0)
                                <details><summary>Aplicar</summary>
                                    <form method="POST" action="{{ route('sistema.cuotas.descuento', $c) }}" style="margin-top:6px">
                                        @csrf
                                        <input type="number" step="0.01" name="monto" placeholder="S/" style="width:80px" required>
                                        <input name="motivo" placeholder="Motivo" required style="width:140px">
                                        <button class="btn btn-sm">OK</button>
                                    </form>
                                </details>
                            @endif
                        </td>
                    @endif
                </tr>
            @endforeach
            </tbody>
            <tfoot>
                <tr>
                    <th colspan="5" class="num">Saldo total del año</th>
                    <th class="num">S/ {{ number_format($cuotas->sum(fn ($c) => $c->saldo), 2) }}</th>
                    <th colspan="{{ auth()->user()->tienePermiso('pensiones.gestionar') ? 2 : 1 }}"></th>
                </tr>
            </tfoot>
        </table>
    </div>
@empty
    <div class="card muted">El alumno no tiene matrículas confirmadas con cronograma de pagos.</div>
@endforelse

<div class="card">
    <h2>Pagos realizados</h2>
    <table>
        <thead><tr><th>Recibo</th><th>Fecha</th><th>Medio</th><th class="num">Monto</th><th>Estado</th><th class="no-imprimir"></th></tr></thead>
        <tbody>
        @forelse($pagos as $p)
            <tr>
                <td>{{ $p->numero_recibo }}</td>
                <td>{{ $p->fecha->format('d/m/Y') }}</td>
                <td>{{ $p->medio }}</td>
                <td class="num">S/ {{ number_format($p->monto_total, 2) }}</td>
                <td><span class="badge badge-{{ $p->estado }}">{{ $p->estado }}</span></td>
                <td class="no-imprimir">@if(auth()->user()->tienePermiso('pagos.ver'))<a class="btn btn-sm btn-sec" href="{{ route('sistema.pagos.show', $p) }}">Constancia</a>@endif</td>
            </tr>
        @empty
            <tr><td colspan="6" class="muted">Sin pagos registrados.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
@endsection
