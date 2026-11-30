@extends('layouts.sistema')
@section('titulo', 'Docentes')
@section('contenido')
<div class="card">
    <form method="GET" class="form-fila">
        <div class="campo"><label>Buscar</label><input name="q" value="{{ request('q') }}" placeholder="Apellidos, nombres o DNI"></div>
        <div class="campo" style="justify-content:flex-end;flex:0"><button class="btn btn-sec">Buscar</button></div>
        <div class="campo" style="justify-content:flex-end;flex:0"><a class="btn" href="{{ route('sistema.docentes.create') }}">Nuevo docente</a></div>
    </form>
</div>
<table>
    <thead><tr><th>DNI</th><th>Docente</th><th>Especialidad</th><th>Teléfono</th><th>Cuenta de acceso</th><th class="num">Asignaciones</th><th>Estado</th><th></th></tr></thead>
    <tbody>
    @forelse($docentes as $d)
        <tr>
            <td>{{ $d->dni }}</td>
            <td>{{ $d->nombre_completo }}</td>
            <td>{{ $d->especialidad }}</td>
            <td>{{ $d->telefono }}</td>
            <td>{{ $d->usuario?->email ?? '—' }}</td>
            <td class="num">{{ $d->asignaciones_count }}</td>
            <td><span class="badge badge-{{ $d->estado }}">{{ $d->estado }}</span></td>
            <td><a class="btn btn-sm btn-sec" href="{{ route('sistema.docentes.edit', $d) }}">Editar</a></td>
        </tr>
    @empty
        <tr><td colspan="8" class="muted">No hay docentes registrados.</td></tr>
    @endforelse
    </tbody>
</table>
@include('partials.paginacion', ['p' => $docentes])
@endsection
