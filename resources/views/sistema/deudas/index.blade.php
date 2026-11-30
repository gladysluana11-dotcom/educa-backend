@extends('layouts.sistema')
@section('titulo', 'Deudas')
@section('contenido')
<div class="card">
    <form method="GET" class="form-fila">
        <div class="campo"><label>Sección</label>
            <select name="seccion_id"><option value="">Todas</option>@foreach($secciones as $s)<option value="{{ $s->id }}" @selected($seccionId == $s->id)>{{ $s->nombre_completo }}</option>@endforeach</select>
        </div>
        <div class="campo" style="justify-content:flex-end;flex:0"><button class="btn btn-sec">Filtrar</button></div>
        @if(auth()->user()->tienePermiso('reportes.ver'))
            <div class="campo" style="justify-content:flex-end;flex:0"><a class="btn btn-sec" href="{{ route('sistema.reportes.ver', ['tipo' => 'deudas', 'seccion_id' => $seccionId, 'exportar' => 'csv']) }}">Exportar CSV</a></div>
        @endif
    </form>
</div>
<div class="grid g3" style="margin-bottom:16px">
    <div class="kpi"><div class="valor">{{ $deudores->count() }}</div><div class="etiqueta">Alumnos con deuda vencida</div></div>
    <div class="kpi"><div class="valor">S/ {{ number_format($deudores->sum('total'), 2) }}</div><div class="etiqueta">Deuda vencida total</div></div>
    <div class="kpi"><div class="valor">{{ $porVencer->count() }}</div><div class="etiqueta">Cuotas que vencen en los próximos 7 días</div></div>
</div>
<div class="card">
    <h2>Alumnos con cuotas vencidas</h2>
    <table>
        <thead><tr><th>Alumno</th><th>Sección</th><th>Apoderado</th><th>Teléfono</th><th class="num">Cuotas</th><th>Vence desde</th><th class="num">Deuda (S/)</th><th></th></tr></thead>
        <tbody>
        @forelse($deudores as $d)
            <tr>
                <td>{{ $d->alumno->nombre_completo }}<br><span class="muted">{{ $d->alumno->codigo }}</span></td>
                <td>{{ $d->seccion }}</td>
                <td>{{ $d->apoderado }}</td>
                <td>{{ $d->telefono }}</td>
                <td class="num">{{ $d->cuotas }}</td>
                <td>{{ $d->mas_antigua?->format('d/m/Y') }}</td>
                <td class="num"><strong>{{ number_format($d->total, 2) }}</strong></td>
                <td><a class="btn btn-sm btn-sec" href="{{ route('sistema.alumnos.estado-cuenta', $d->alumno) }}">Estado de cuenta</a></td>
            </tr>
        @empty
            <tr><td colspan="8" class="muted">No hay deudas vencidas.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
<div class="card">
    <h2>Próximas a vencer (7 días)</h2>
    <table>
        <thead><tr><th>Alumno</th><th>Sección</th><th>Concepto</th><th>Vencimiento</th><th class="num">Saldo (S/)</th></tr></thead>
        <tbody>
        @forelse($porVencer as $c)
            <tr><td>{{ $c->matricula->alumno->nombre_completo }}</td><td>{{ $c->matricula->seccion->grado->nombre }} {{ $c->matricula->seccion->nombre }}</td>
                <td>{{ $c->descripcion }}</td><td>{{ $c->fecha_vencimiento->format('d/m/Y') }}</td><td class="num">{{ number_format($c->saldo, 2) }}</td></tr>
        @empty
            <tr><td colspan="5" class="muted">Ninguna.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
@endsection
