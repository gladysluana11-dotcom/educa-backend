@extends('layouts.sistema')
@section('titulo', 'Unidades didácticas')
@section('contenido')
@php($registra = auth()->user()->tienePermiso('avance.registrar'))
<div class="card">
    <h2>{{ $asignacion->curso->nombre }} · {{ $asignacion->seccion->nombre_completo }}</h2>
    <p class="muted">Docente: {{ $asignacion->docente->nombre_completo }} · <a href="{{ route('sistema.avances.index') }}">volver</a></p>
    @if($registra)
        <details>
            <summary>Registrar nueva unidad</summary>
            <form method="POST" action="{{ route('sistema.avances.unidades.store', $asignacion) }}" class="form-fila" style="margin-top:10px">
                @csrf
                <div class="campo" style="max-width:80px"><label>N.º</label><input type="number" name="numero" min="1" max="20" value="{{ $asignacion->unidades->count() + 1 }}" required></div>
                <div class="campo"><label>Título</label><input name="titulo" required></div>
                <div class="campo"><label>Inicio</label><input type="date" name="fecha_inicio" required></div>
                <div class="campo"><label>Fin</label><input type="date" name="fecha_fin" required></div>
                <div class="campo" style="justify-content:flex-end;flex:0"><button class="btn">Agregar</button></div>
            </form>
        </details>
    @endif
</div>

@forelse($asignacion->unidades as $u)
    <div class="card">
        <h3>Unidad {{ $u->numero }}: {{ $u->titulo }}
            <span class="badge badge-{{ $u->estado }}">{{ str_replace('_', ' ', $u->estado) }}</span>
            @if($u->retrasada)<span class="badge badge-vencida">retrasada</span>@endif</h3>
        <p class="muted">{{ $u->fecha_inicio->format('d/m/Y') }} al {{ $u->fecha_fin->format('d/m/Y') }}</p>
        <div class="barra {{ $u->retrasada ? 'retraso' : '' }}" style="max-width:400px"><span style="width: {{ $u->porcentaje_avance }}%"></span></div>
        <p><strong>{{ $u->porcentaje_avance }} %</strong> de avance</p>
        @if($u->avances->isNotEmpty())
            <table>
                <thead><tr><th>Fecha</th><th class="num">%</th><th>Actividades</th><th>Observaciones</th><th>Registró</th></tr></thead>
                <tbody>
                @foreach($u->avances as $av)
                    <tr><td>{{ $av->fecha->format('d/m/Y') }}</td><td class="num">{{ $av->porcentaje }}</td><td>{{ $av->actividades }}</td><td>{{ $av->observaciones }}</td><td>{{ $av->usuario->name }}</td></tr>
                @endforeach
                </tbody>
            </table>
        @endif
        @if($registra && $u->porcentaje_avance < 100)
            <form method="POST" action="{{ route('sistema.avances.registrar', $u) }}" style="margin-top:10px">
                @csrf
                <div class="form-fila">
                    <div class="campo" style="max-width:120px"><label>Nuevo % (≥ {{ $u->porcentaje_avance }})</label><input type="number" name="porcentaje" step="0.5" min="{{ $u->porcentaje_avance }}" max="100" required></div>
                    <div class="campo"><label>Actividades realizadas</label><input name="actividades" required></div>
                    <div class="campo"><label>Observaciones</label><input name="observaciones"></div>
                    <div class="campo" style="max-width:160px"><label>Fecha</label><input type="date" name="fecha" value="{{ today()->toDateString() }}" max="{{ today()->toDateString() }}"></div>
                    <div class="campo" style="justify-content:flex-end;flex:0"><button class="btn">Registrar avance</button></div>
                </div>
            </form>
        @endif
    </div>
@empty
    <div class="card muted">Aún no hay unidades didácticas registradas para esta asignación.</div>
@endforelse
@endsection
