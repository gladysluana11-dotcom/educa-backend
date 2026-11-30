@extends('layouts.sistema')
@section('titulo', 'Ficha de matrícula')
@section('contenido')
@php($gestiona = auth()->user()->tienePermiso('matriculas.gestionar'))
<div class="card">
    <div style="display:flex;justify-content:space-between">
        <div>
            <h2>{{ $colegio->nombre }} — Ficha de matrícula {{ $matricula->anioEscolar->anio }}</h2>
            <p class="muted">{{ $colegio->direccion }}, {{ $colegio->distrito }}</p>
        </div>
        <div class="acciones no-imprimir"><button class="btn btn-sec" onclick="window.print()">Imprimir / PDF</button></div>
    </div>
    <table>
        <tr><th style="width:200px">Código de matrícula</th><td>{{ $matricula->codigo }} <span class="badge badge-{{ $matricula->estado }}">{{ str_replace('_', ' ', $matricula->estado) }}</span></td></tr>
        <tr><th>Alumno</th><td>{{ $matricula->alumno->nombre_completo }} · Código {{ $matricula->alumno->codigo }} · DNI {{ $matricula->alumno->dni }}</td></tr>
        <tr><th>Fecha de nacimiento</th><td>{{ $matricula->alumno->fecha_nacimiento->format('d/m/Y') }}</td></tr>
        <tr><th>Nivel / grado / sección</th><td>{{ $matricula->seccion->nombre_completo }} · Turno {{ $matricula->seccion->turno === 'manana' ? 'mañana' : 'tarde' }}</td></tr>
        <tr><th>Tipo y fecha</th><td>{{ ucfirst($matricula->tipo) }} · {{ $matricula->fecha->format('d/m/Y') }}</td></tr>
        <tr><th>Apoderados</th><td>@foreach($matricula->alumno->apoderados as $ap){{ $ap->nombre_completo }} ({{ $ap->pivot->parentesco }}, {{ $ap->telefono }})@if(! $loop->last); @endif @endforeach</td></tr>
        <tr><th>Registrado por</th><td>{{ $matricula->usuario->name }}</td></tr>
        @if($matricula->observacion)<tr><th>Observación</th><td>{{ $matricula->observacion }}</td></tr>@endif
    </table>
</div>

@if($matricula->cuotas->isNotEmpty())
    <div class="card">
        <h2>Cronograma de pagos</h2>
        <table>
            <thead><tr><th>Concepto</th><th>Vencimiento</th><th class="num">Monto (S/)</th><th class="num">Saldo (S/)</th><th>Estado</th></tr></thead>
            <tbody>
            @foreach($matricula->cuotas as $c)
                <tr><td>{{ $c->descripcion }}</td><td>{{ $c->fecha_vencimiento->format('d/m/Y') }}</td>
                    <td class="num">{{ number_format($c->monto, 2) }}</td><td class="num">{{ number_format($c->saldo, 2) }}</td>
                    <td><span class="badge badge-{{ $c->estado_visible }}">{{ $c->estado_visible }}</span></td></tr>
            @endforeach
            </tbody>
        </table>
    </div>
@endif

<div class="card" style="margin-top:30px">
    <div class="grid g2" style="text-align:center;padding-top:40px">
        <div>______________________________<br>Firma del apoderado</div>
        <div>______________________________<br>Secretaría académica</div>
    </div>
</div>

@if($gestiona)
    <div class="card no-imprimir">
        <h2>Acciones</h2>
        <div class="acciones">
            @if($matricula->estado === 'pre_matricula')
                <form method="POST" action="{{ route('sistema.matriculas.confirmar', $matricula) }}">@csrf<button class="btn btn-ok">Confirmar y generar cuotas</button></form>
                <form method="POST" action="{{ route('sistema.matriculas.anular', $matricula) }}" class="acciones">@csrf
                    <input name="motivo" placeholder="Motivo de anulación" required><button class="btn btn-peligro">Anular prematrícula</button></form>
            @endif
            @if($matricula->estado === 'confirmada')
                <form method="POST" action="{{ route('sistema.matriculas.retirar', $matricula) }}" class="acciones" onsubmit="return confirm('¿Confirmar el retiro del alumno?')">@csrf
                    <input name="motivo" placeholder="Motivo del retiro" required><button class="btn btn-peligro">Registrar retiro</button></form>
            @endif
            @if(in_array($matricula->estado, ['pre_matricula', 'confirmada']) && $otrasSecciones->isNotEmpty())
                <form method="POST" action="{{ route('sistema.matriculas.cambiar-seccion', $matricula) }}" class="acciones">@csrf
                    <select name="seccion_id">@foreach($otrasSecciones as $s)<option value="{{ $s->id }}">Sección {{ $s->nombre }} ({{ $s->vacantesDisponibles() }} vac.)</option>@endforeach</select>
                    <button class="btn btn-sec">Cambiar sección</button></form>
            @endif
        </div>
    </div>
@endif
@endsection
