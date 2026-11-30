@extends('layouts.sistema')
@section('titulo', 'Avance de unidades didácticas')
@section('contenido')
<table>
    <thead><tr><th>Sección</th><th>Curso</th><th>Docente</th><th class="num">Unidades</th><th>Avance promedio</th><th class="num">Retrasadas</th><th></th></tr></thead>
    <tbody>
    @forelse($asignaciones as $a)
        @php($prom = $a->unidades->count() ? round($a->unidades->avg(fn ($u) => (float) $u->porcentaje_avance), 1) : 0)
        @php($ret = $a->unidades->filter(fn ($u) => $u->retrasada)->count())
        <tr>
            <td>{{ $a->seccion->nombre_completo }}</td>
            <td>{{ $a->curso->nombre }}</td>
            <td>{{ $a->docente->nombre_completo }}</td>
            <td class="num">{{ $a->unidades->count() }}</td>
            <td><div class="barra {{ $ret ? 'retraso' : '' }}"><span style="width: {{ $prom }}%"></span></div><span class="muted">{{ $prom }} %</span></td>
            <td class="num">@if($ret)<span class="badge badge-vencida">{{ $ret }}</span>@else 0 @endif</td>
            <td><a class="btn btn-sm btn-sec" href="{{ route('sistema.avances.show', $a) }}">Abrir</a></td>
        </tr>
    @empty
        <tr><td colspan="7" class="muted">No hay asignaciones en el año activo.</td></tr>
    @endforelse
    </tbody>
</table>
@endsection
