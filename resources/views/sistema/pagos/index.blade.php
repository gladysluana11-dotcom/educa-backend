@extends('layouts.sistema')
@section('titulo', 'Pagos')
@section('contenido')
<div class="card">
    <form method="GET" class="form-fila">
        <div class="campo"><label>Recibo / alumno</label><input name="q" value="{{ request('q') }}" placeholder="R000001, apellidos o DNI"></div>
        <div class="campo"><label>Desde</label><input type="date" name="desde" value="{{ request('desde') }}"></div>
        <div class="campo"><label>Hasta</label><input type="date" name="hasta" value="{{ request('hasta') }}"></div>
        <div class="campo"><label>Medio</label><select name="medio"><option value="">Todos</option>@foreach($medios as $m)<option value="{{ $m }}" @selected(request('medio') === $m)>{{ ucfirst($m) }}</option>@endforeach</select></div>
        <div class="campo"><label>Estado</label><select name="estado"><option value="">Todos</option><option value="registrado" @selected(request('estado') === 'registrado')>Registrado</option><option value="anulado" @selected(request('estado') === 'anulado')>Anulado</option></select></div>
        <div class="campo" style="justify-content:flex-end;flex:0"><button class="btn btn-sec">Filtrar</button></div>
        @if(auth()->user()->tienePermiso('pagos.registrar'))
            <div class="campo" style="justify-content:flex-end;flex:0"><a class="btn btn-ok" href="{{ route('sistema.pagos.create') }}">Registrar pago</a></div>
        @endif
    </form>
</div>
<table>
    <thead><tr><th>Recibo</th><th>Fecha</th><th>Alumno</th><th>Medio</th><th class="num">Monto (S/)</th><th>Estado</th><th>Cajero</th><th></th></tr></thead>
    <tbody>
    @forelse($pagos as $p)
        <tr>
            <td>{{ $p->numero_recibo }}</td>
            <td>{{ $p->fecha->format('d/m/Y') }}</td>
            <td>{{ $p->alumno->nombre_completo }}</td>
            <td>{{ $p->medio }} {{ $p->numero_operacion ? '· '.$p->numero_operacion : '' }}</td>
            <td class="num">{{ number_format($p->monto_total, 2) }}</td>
            <td><span class="badge badge-{{ $p->estado }}">{{ $p->estado }}</span></td>
            <td>{{ $p->usuario->name }}</td>
            <td><a class="btn btn-sm btn-sec" href="{{ route('sistema.pagos.show', $p) }}">Ver</a></td>
        </tr>
    @empty
        <tr><td colspan="8" class="muted">No hay pagos con los filtros seleccionados.</td></tr>
    @endforelse
    </tbody>
</table>
@include('partials.paginacion', ['p' => $pagos])
@endsection
