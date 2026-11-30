@extends('layouts.sistema')
@section('titulo', 'Nueva matrícula')
@section('contenido')
@if(! $alumno)
    <div class="card">
        <h2>1. Buscar alumno</h2>
        <form method="GET" class="form-fila">
            <div class="campo"><label>Apellidos, DNI o código</label><input name="q" value="{{ request('q') }}" autofocus required></div>
            <div class="campo" style="justify-content:flex-end;flex:0"><button class="btn">Buscar</button></div>
        </form>
        @if(request()->filled('q'))
            <table>
                @forelse($resultados as $r)
                    <tr>
                        <td>{{ $r->codigo }}</td><td>{{ $r->dni }}</td><td>{{ $r->nombre_completo }}</td>
                        <td class="derecha"><a class="btn btn-sm" href="{{ route('sistema.matriculas.create', ['alumno_id' => $r->id]) }}">Seleccionar</a></td>
                    </tr>
                @empty
                    <tr><td class="muted">Sin resultados entre alumnos activos. <a href="{{ route('sistema.alumnos.create') }}">Registrar nuevo alumno</a></td></tr>
                @endforelse
            </table>
        @endif
    </div>
@else
    <div class="card">
        <h2>2. Datos de la matrícula</h2>
        <p>Alumno: <strong>{{ $alumno->nombre_completo }}</strong> · {{ $alumno->codigo }} · DNI {{ $alumno->dni }}
            <a href="{{ route('sistema.matriculas.create') }}">(cambiar)</a></p>
        <form method="POST" action="{{ route('sistema.matriculas.store') }}">
            @csrf
            <input type="hidden" name="alumno_id" value="{{ $alumno->id }}">
            <div class="form-fila">
                <div class="campo"><label>Sección (año · grado · sección · vacantes disponibles)</label>
                    <select name="seccion_id" required>
                        @foreach($secciones as $s)
                            <option value="{{ $s->id }}" @disabled($s->disponibles <= 0) @selected(old('seccion_id') == $s->id)>
                                {{ $s->anioEscolar->anio }} · {{ $s->nombre_completo }} · {{ $s->disponibles }} vacantes
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="campo"><label>Tipo</label>
                    <select name="tipo">
                        <option value="nueva">Nueva</option><option value="ratificacion">Ratificación</option><option value="traslado">Traslado</option>
                    </select>
                </div>
                <div class="campo"><label>Fecha</label><input type="date" name="fecha" value="{{ old('fecha', today()->toDateString()) }}" required></div>
            </div>
            <div class="form-fila"><div class="campo"><label>Observación</label><input name="observacion" value="{{ old('observacion') }}"></div></div>
            <label><input type="checkbox" name="confirmar_ahora" value="1" checked> Confirmar inmediatamente y generar el cronograma de cuotas (RN-06)</label>
            <p class="muted">RN-04: un alumno solo puede tener una matrícula vigente por año. RN-05: no se permite exceder las vacantes de la sección.</p>
            <div class="acciones"><button class="btn">Registrar matrícula</button></div>
        </form>
    </div>
@endif
@endsection
