@extends('layouts.sistema')
@section('titulo', 'Registrar pago')
@section('contenido')
@if(! $alumno)
    <div class="card">
        <h2>1. Buscar alumno</h2>
        <form method="GET" class="form-fila">
            <div class="campo"><label>Apellidos, DNI o código</label><input name="q" value="{{ request('q') }}" autofocus required></div>
            <div class="campo" style="justify-content:flex-end;flex:0"><button class="btn">Buscar</button></div>
        </form>
        @if(request()->filled('q'))
            <table>
                @forelse($resultados as $r)
                    <tr><td>{{ $r->codigo }}</td><td>{{ $r->dni }}</td><td>{{ $r->nombre_completo }}</td>
                        <td class="derecha"><a class="btn btn-sm" href="{{ route('sistema.pagos.create', ['alumno_id' => $r->id]) }}">Seleccionar</a></td></tr>
                @empty
                    <tr><td class="muted">Sin resultados.</td></tr>
                @endforelse
            </table>
        @endif
    </div>
@else
    <form method="POST" action="{{ route('sistema.pagos.store') }}" id="form-pago">
        @csrf
        <input type="hidden" name="alumno_id" value="{{ $alumno->id }}">
        <div class="card">
            <h2>2. Cuotas pendientes de {{ $alumno->nombre_completo }}</h2>
            <p class="muted">{{ $alumno->codigo }} · DNI {{ $alumno->dni }} · <a href="{{ route('sistema.pagos.create') }}">cambiar alumno</a> ·
                <a href="{{ route('sistema.alumnos.estado-cuenta', $alumno) }}">ver estado de cuenta</a></p>
            @if($cuotas->isEmpty())
                <p>El alumno no tiene cuotas pendientes.</p>
            @else
                <table>
                    <thead><tr><th>Concepto</th><th>Vencimiento</th><th>Estado</th><th class="num">Saldo (S/)</th><th class="num">Monto a pagar (S/)</th></tr></thead>
                    <tbody>
                    @foreach($cuotas as $c)
                        <tr>
                            <td>{{ $c->descripcion }}</td>
                            <td>{{ $c->fecha_vencimiento->format('d/m/Y') }}</td>
                            <td><span class="badge badge-{{ $c->estado_visible }}">{{ $c->estado_visible }}</span></td>
                            <td class="num">{{ number_format($c->saldo, 2) }}</td>
                            <td class="num">
                                <input type="number" step="0.01" min="0" max="{{ $c->saldo }}" name="aplicaciones[{{ $c->id }}]"
                                       value="{{ old('aplicaciones.'.$c->id) }}" class="monto" style="width:110px;text-align:right">
                                <button type="button" class="btn btn-sm btn-sec" onclick="this.previousElementSibling.value='{{ number_format($c->saldo, 2, '.', '') }}';sumar()">Total</button>
                            </td>
                        </tr>
                    @endforeach
                    </tbody>
                    <tfoot><tr><th colspan="4" class="num">Total a pagar</th><th class="num">S/ <span id="total">0.00</span></th></tr></tfoot>
                </table>
            @endif
        </div>
        @if($cuotas->isNotEmpty())
            <div class="card">
                <h2>3. Datos del pago</h2>
                <div class="form-fila">
                    <div class="campo"><label>Fecha</label><input type="date" name="fecha" value="{{ old('fecha', today()->toDateString()) }}" max="{{ today()->toDateString() }}" required></div>
                    <div class="campo"><label>Medio de pago</label>
                        <select name="medio" required>@foreach($medios as $m)<option value="{{ $m }}" @selected(old('medio') === $m)>{{ ucfirst($m) }}</option>@endforeach</select>
                    </div>
                    <div class="campo"><label>N.º de operación (obligatorio si no es efectivo)</label><input name="numero_operacion" value="{{ old('numero_operacion') }}"></div>
                </div>
                <div class="form-fila"><div class="campo"><label>Observación</label><input name="observacion" value="{{ old('observacion') }}"></div></div>
                <button class="btn btn-ok">Registrar pago y emitir constancia</button>
                <p class="muted">RN-09: el monto aplicado no puede superar el saldo de cada cuota. RN-12: el número de recibo es correlativo y único.</p>
            </div>
        @endif
    </form>
    <script>
        function sumar() {
            let t = 0;
            document.querySelectorAll('.monto').forEach(i => t += parseFloat(i.value || 0));
            document.getElementById('total').textContent = t.toFixed(2);
        }
        document.querySelectorAll('.monto').forEach(i => i.addEventListener('input', sumar));
        sumar();
    </script>
@endif
@endsection
