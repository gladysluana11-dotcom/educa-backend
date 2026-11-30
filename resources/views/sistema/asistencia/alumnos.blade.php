@extends('layouts.sistema')
@section('titulo', 'Asistencia de alumnos')
@section('contenido')
<div class="card">
    <form method="GET" class="form-fila">
        <div class="campo"><label>Sección</label>
            <select name="seccion_id" required><option value="">Seleccione…</option>
                @foreach($secciones as $s)<option value="{{ $s->id }}" @selected($seccion?->id == $s->id)>{{ $s->nombre_completo }}</option>@endforeach
            </select>
        </div>
        <div class="campo"><label>Fecha</label><input type="date" name="fecha" value="{{ $fecha }}" max="{{ today()->toDateString() }}"></div>
        <div class="campo" style="justify-content:flex-end;flex:0"><button class="btn btn-sec">Mostrar</button></div>
    </form>
    @if($secciones->isEmpty())<p class="muted">No tiene secciones disponibles (RN-14: el docente solo ve sus secciones asignadas).</p>@endif
</div>

@if($seccion)
    <form method="POST" action="{{ route('sistema.asistencia.alumnos.guardar') }}">
        @csrf
        <input type="hidden" name="seccion_id" value="{{ $seccion->id }}">
        <input type="hidden" name="fecha" value="{{ $fecha }}">
        <div class="card">
            <h2>{{ $seccion->nombre_completo }} · {{ \Carbon\Carbon::parse($fecha)->format('d/m/Y') }}</h2>
            @if($puedeRegistrar && $lista->isNotEmpty())
                <div class="acciones no-imprimir" style="margin-bottom:8px">
                    <button type="button" class="btn btn-sm btn-sec" onclick="document.querySelectorAll('.r-presente').forEach(r => r.checked = true)">Marcar todos presentes</button>
                </div>
            @endif
            <table>
                <thead><tr><th>N.º</th><th>Alumno</th>@foreach($estados as $e)<th>{{ ucfirst($e) }}</th>@endforeach<th>Observación</th></tr></thead>
                <tbody>
                @forelse($lista as $i => $fila)
                    <tr>
                        <td>{{ $i + 1 }}</td>
                        <td>{{ $fila['alumno'] }}</td>
                        @foreach($estados as $e)
                            <td><input type="radio" class="r-{{ $e }}" name="asistencia[{{ $fila['matricula_id'] }}][estado]" value="{{ $e }}"
                                       @checked(($fila['estado'] ?? null) === $e) @disabled(! $puedeRegistrar)></td>
                        @endforeach
                        <td><input name="asistencia[{{ $fila['matricula_id'] }}][observacion]" value="{{ $fila['observacion'] }}" @disabled(! $puedeRegistrar)></td>
                    </tr>
                @empty
                    <tr><td colspan="{{ count($estados) + 3 }}" class="muted">La sección no tiene matrículas confirmadas.</td></tr>
                @endforelse
                </tbody>
            </table>
            @if($puedeRegistrar && $lista->isNotEmpty())
                <div style="margin-top:12px"><button class="btn">Guardar asistencia</button>
                    <span class="muted">Solo se guardan los alumnos con un estado marcado. RN-15: no se admiten fechas futuras.</span></div>
            @endif
        </div>
    </form>
@endif
@endsection
