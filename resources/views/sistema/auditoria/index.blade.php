@extends('layouts.sistema')
@section('titulo', 'Auditoría')
@section('contenido')
<div class="card">
    <form method="GET" class="form-fila">
        <div class="campo"><label>Módulo</label>
            <select name="modulo"><option value="">Todos</option>
                @foreach($modulos as $m)<option value="{{ $m }}" @selected(request('modulo') === $m)>{{ $m }}</option>@endforeach
            </select>
        </div>
        <div class="campo"><label>Desde</label><input type="date" name="desde" value="{{ request('desde') }}"></div>
        <div class="campo"><label>Hasta</label><input type="date" name="hasta" value="{{ request('hasta') }}"></div>
        <div class="campo" style="justify-content:flex-end;flex:0"><button class="btn btn-sec">Filtrar</button></div>
    </form>
</div>
<table>
    <thead><tr><th>Fecha y hora</th><th>Usuario</th><th>Módulo</th><th>Acción</th><th>Entidad</th><th>Detalle</th><th>IP</th></tr></thead>
    <tbody>
    @forelse($registros as $r)
        <tr>
            <td>{{ $r->created_at?->format('d/m/Y H:i:s') }}</td>
            <td>{{ $r->usuario?->name ?? 'Sistema' }}</td>
            <td>{{ $r->modulo }}</td>
            <td>{{ $r->accion }}</td>
            <td>{{ $r->entidad }} {{ $r->entidad_id ? '#'.$r->entidad_id : '' }}</td>
            <td>{{ $r->detalle }}</td>
            <td class="muted">{{ $r->ip }}</td>
        </tr>
    @empty
        <tr><td colspan="7" class="muted">Sin registros.</td></tr>
    @endforelse
    </tbody>
</table>
@include('partials.paginacion', ['p' => $registros])
@endsection
