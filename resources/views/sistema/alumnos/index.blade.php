@extends('layouts.sistema')
@section('titulo', 'Alumnos')
@section('contenido')
<div class="card">
    <form method="GET" class="form-fila">
        <div class="campo"><label>Buscar</label><input name="q" value="{{ request('q') }}" placeholder="Apellidos, nombres, DNI o código"></div>
        <div class="campo"><label>Sección (año activo)</label>
            <select name="seccion_id"><option value="">Todas</option>
                @foreach($secciones as $s)<option value="{{ $s->id }}" @selected(request('seccion_id') == $s->id)>{{ $s->nombre_completo }}</option>@endforeach
            </select>
        </div>
        <div class="campo"><label>Estado</label>
            <select name="estado"><option value="">Todos</option>
                @foreach(['activo', 'retirado', 'egresado', 'inactivo'] as $e)<option value="{{ $e }}" @selected(request('estado') === $e)>{{ ucfirst($e) }}</option>@endforeach
            </select>
        </div>
        <div class="campo" style="justify-content:flex-end;flex:0"><button class="btn btn-sec">Buscar</button></div>
        @if(auth()->user()->tienePermiso('alumnos.gestionar'))
            <div class="campo" style="justify-content:flex-end;flex:0"><a class="btn" href="{{ route('sistema.alumnos.create') }}">Nuevo alumno</a></div>
        @endif
    </form>
</div>
<table>
    <thead><tr><th>Código</th><th>DNI</th><th>Alumno</th><th>Sección actual</th><th>Estado</th><th></th></tr></thead>
    <tbody>
    @forelse($alumnos as $a)
        @php($m = $a->matriculas->first())
        <tr>
            <td>{{ $a->codigo }}</td>
            <td>{{ $a->dni }}</td>
            <td>{{ $a->nombre_completo }}</td>
            <td>{{ $m?->seccion?->nombre_completo ?? '—' }} @if($m)<span class="badge badge-{{ $m->estado }}">{{ str_replace('_', ' ', $m->estado) }}</span>@endif</td>
            <td><span class="badge badge-{{ $a->estado }}">{{ $a->estado }}</span></td>
            <td><a class="btn btn-sm btn-sec" href="{{ route('sistema.alumnos.show', $a) }}">Ver ficha</a></td>
        </tr>
    @empty
        <tr><td colspan="6" class="muted">No se encontraron alumnos.</td></tr>
    @endforelse
    </tbody>
</table>
@include('partials.paginacion', ['p' => $alumnos])
@endsection
