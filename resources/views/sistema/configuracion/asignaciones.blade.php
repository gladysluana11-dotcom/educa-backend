@extends('layouts.sistema')
@section('titulo', 'Asignaciones docentes')
@section('contenido')
@if(! $anio)
    <div class="alerta alerta-error">No hay un año escolar activo. Active uno en "Años escolares".</div>
@else
<div class="card">
    <h2>Nueva asignación ({{ $anio->anio }})</h2>
    <form method="POST" action="{{ route('sistema.asignaciones.store') }}" class="form-fila">
        @csrf
        <div class="campo"><label>Docente</label>
            <select name="docente_id" required>@foreach($docentes as $d)<option value="{{ $d->id }}">{{ $d->nombre_completo }}</option>@endforeach</select>
        </div>
        <div class="campo"><label>Sección</label>
            <select name="seccion_id" required>@foreach($secciones as $s)<option value="{{ $s->id }}">{{ $s->nombre_completo }}</option>@endforeach</select>
        </div>
        <div class="campo"><label>Curso</label>
            <select name="curso_id" required>@foreach($cursos as $c)<option value="{{ $c->id }}">{{ $c->nivel->nombre }} · {{ $c->nombre }}</option>@endforeach</select>
        </div>
        <div class="campo" style="justify-content:flex-end;flex:0"><button class="btn">Asignar</button></div>
    </form>
</div>
<table>
    <thead><tr><th>Sección</th><th>Curso</th><th>Docente</th><th></th></tr></thead>
    <tbody>
    @forelse($asignaciones as $a)
        <tr>
            <td>{{ $a->seccion->nombre_completo }}</td>
            <td>{{ $a->curso->nombre }}</td>
            <td>{{ $a->docente->nombre_completo }}</td>
            <td class="derecha">
                <form method="POST" action="{{ route('sistema.asignaciones.destroy', $a) }}" onsubmit="return confirm('¿Eliminar la asignación?')">
                    @csrf @method('DELETE')<button class="btn btn-sm btn-sec">Quitar</button>
                </form>
            </td>
        </tr>
    @empty
        <tr><td colspan="4" class="muted">Sin asignaciones.</td></tr>
    @endforelse
    </tbody>
</table>
@endif
@endsection
