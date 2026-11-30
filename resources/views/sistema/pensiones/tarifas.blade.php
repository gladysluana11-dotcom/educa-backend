@extends('layouts.sistema')
@section('titulo', 'Tarifas por nivel')
@section('contenido')
<div class="card">
    <form method="GET" class="form-fila">
        <div class="campo"><label>Año escolar</label>
            <select name="anio_escolar_id" onchange="this.form.submit()">@foreach($anios as $a)<option value="{{ $a->id }}" @selected($anioId == $a->id)>{{ $a->anio }}</option>@endforeach</select>
        </div>
    </form>
    <h2>Registrar o actualizar tarifa</h2>
    <form method="POST" action="{{ route('sistema.tarifas.store') }}">
        @csrf
        <input type="hidden" name="anio_escolar_id" value="{{ $anioId }}">
        <div class="form-fila">
            <div class="campo"><label>Nivel</label><select name="nivel_id">@foreach($niveles as $n)<option value="{{ $n->id }}">{{ $n->nombre }}</option>@endforeach</select></div>
            <div class="campo"><label>Concepto</label><select name="concepto_id">@foreach($conceptos as $c)<option value="{{ $c->id }}">{{ $c->nombre }}</option>@endforeach</select></div>
            <div class="campo"><label>Monto por cuota (S/)</label><input type="number" step="0.01" min="0.01" name="monto" required></div>
            <div class="campo"><label>N.º de cuotas</label><input type="number" name="numero_cuotas" min="1" max="12" value="10" required></div>
            <div class="campo"><label>Mes inicial (1-12)</label><input type="number" name="mes_inicio" min="1" max="12" value="3" required></div>
            <div class="campo"><label>Día de vencimiento</label><input type="number" name="dia_vencimiento" min="1" max="31" value="30" required></div>
        </div>
        <button class="btn">Guardar tarifa</button>
        <p class="muted">Las tarifas se aplican a las matrículas que se confirmen después de registrarlas (RN-06). Si el día no existe en el mes, vence el último día.</p>
    </form>
</div>
<table>
    <thead><tr><th>Nivel</th><th>Concepto</th><th class="num">Monto (S/)</th><th class="num">Cuotas</th><th>Desde</th><th class="num">Día venc.</th><th class="num">Total anual (S/)</th><th></th></tr></thead>
    <tbody>
    @forelse($tarifas as $t)
        <tr>
            <td>{{ $t->nivel->nombre }}</td><td>{{ $t->concepto->nombre }}</td>
            <td class="num">{{ number_format($t->monto, 2) }}</td><td class="num">{{ $t->numero_cuotas }}</td>
            <td>{{ \App\Services\MatriculaService::MESES[$t->mes_inicio] }}</td><td class="num">{{ $t->dia_vencimiento }}</td>
            <td class="num">{{ number_format($t->monto * $t->numero_cuotas, 2) }}</td>
            <td><form method="POST" action="{{ route('sistema.tarifas.destroy', $t) }}" onsubmit="return confirm('¿Eliminar tarifa?')">@csrf @method('DELETE')<button class="btn btn-sm btn-sec">Eliminar</button></form></td>
        </tr>
    @empty
        <tr><td colspan="8" class="muted">No hay tarifas para este año.</td></tr>
    @endforelse
    </tbody>
</table>
@endsection
