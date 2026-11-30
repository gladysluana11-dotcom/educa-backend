@extends('layouts.sistema')
@section('titulo', 'Matrículas')
@section('contenido')
<div class="card">
    <form method="GET" class="form-fila">
        <div class="campo"><label>Año escolar</label>
            <select name="anio_escolar_id">@foreach($anios as $a)<option value="{{ $a->id }}" @selected($anioId == $a->id)>{{ $a->anio }}</option>@endforeach</select>
        </div>
        <div class="campo"><label>Sección</label>
            <select name="seccion_id"><option value="">Todas</option>
                @foreach($secciones as $s)<option value="{{ $s->id }}" @selected(request('seccion_id') == $s->id)>{{ $s->nombre_completo }} ({{ $s->disponibles }} vac.)</option>@endforeach
            </select>
        </div>
        <div class="campo"><label>Estado</label>
            <select name="estado"><option value="">Todos</option>
                @foreach(['pre_matricula' => 'Prematrícula', 'confirmada' => 'Confirmada', 'retirada' => 'Retirada', 'anulada' => 'Anulada'] as $k => $v)
                    <option value="{{ $k }}" @selected(request('estado') === $k)>{{ $v }}</option>
                @endforeach
            </select>
        </div>
        <div class="campo"><label>Alumno</label><input name="q" value="{{ request('q') }}" placeholder="Apellidos o DNI"></div>
        <div class="campo" style="justify-content:flex-end;flex:0"><button class="btn btn-sec">Filtrar</button></div>
        @if(auth()->user()->tienePermiso('matriculas.gestionar'))
            <div class="campo" style="justify-content:flex-end;flex:0"><a class="btn" href="{{ route('sistema.matriculas.create') }}">Nueva matrícula</a></div>
        @endif
    </form>
</div>
<table>
    <thead><tr><th>Código</th><th>Alumno</th><th>Sección</th><th>Tipo</th><th>Fecha</th><th>Estado</th><th></th></tr></thead>
    <tbody>
    @forelse($matriculas as $m)
        <tr>
            <td>{{ $m->codigo }}</td>
            <td>{{ $m->alumno->nombre_completo }}<br><span class="muted">{{ $m->alumno->dni }}</span></td>
            <td>{{ $m->seccion->nombre_completo }}</td>
            <td>{{ $m->tipo }}</td>
            <td>{{ $m->fecha->format('d/m/Y') }}</td>
            <td><span class="badge badge-{{ $m->estado }}">{{ str_replace('_', ' ', $m->estado) }}</span></td>
            <td><a class="btn btn-sm btn-sec" href="{{ route('sistema.matriculas.show', $m) }}">Ver</a></td>
        </tr>
    @empty
        <tr><td colspan="7" class="muted">No hay matrículas con los filtros seleccionados.</td></tr>
    @endforelse
    </tbody>
</table>
@include('partials.paginacion', ['p' => $matriculas])
@endsection
