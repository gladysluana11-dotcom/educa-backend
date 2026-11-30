@extends('layouts.sistema')
@section('titulo', 'Ficha del alumno')
@section('contenido')
@php($gestiona = auth()->user()->tienePermiso('alumnos.gestionar'))
<div class="card">
    <div style="display:flex;justify-content:space-between;align-items:flex-start">
        <div>
            <h2>{{ $alumno->nombre_completo }} <span class="badge badge-{{ $alumno->estado }}">{{ $alumno->estado }}</span></h2>
            <p>Código: <strong>{{ $alumno->codigo }}</strong> · DNI: {{ $alumno->dni }} · Nacimiento: {{ $alumno->fecha_nacimiento->format('d/m/Y') }}
                ({{ $alumno->fecha_nacimiento->age }} años) · Sexo: {{ $alumno->sexo }}</p>
            <p class="muted">{{ $alumno->direccion }} {{ $alumno->telefono ? '· Tel. '.$alumno->telefono : '' }}</p>
        </div>
        <div class="acciones">
            @if($gestiona)<a class="btn btn-sec" href="{{ route('sistema.alumnos.edit', $alumno) }}">Editar</a>@endif
            <a class="btn btn-sec" href="{{ route('sistema.alumnos.estado-cuenta', $alumno) }}">Estado de cuenta</a>
            @if(auth()->user()->tienePermiso('matriculas.gestionar') && $alumno->estado === 'activo')
                <a class="btn" href="{{ route('sistema.matriculas.create', ['alumno_id' => $alumno->id]) }}">Matricular</a>
            @endif
            @if(auth()->user()->tienePermiso('pagos.registrar'))
                <a class="btn btn-ok" href="{{ route('sistema.pagos.create', ['alumno_id' => $alumno->id]) }}">Registrar pago</a>
            @endif
        </div>
    </div>
</div>

<div class="card">
    <h2>Apoderados</h2>
    <table>
        <thead><tr><th>DNI</th><th>Apoderado</th><th>Parentesco</th><th>Teléfono</th><th>Resp. pago</th><th>Acceso app móvil</th><th></th></tr></thead>
        <tbody>
        @foreach($alumno->apoderados as $ap)
            <tr>
                <td>{{ $ap->dni }}</td>
                <td>{{ $ap->nombre_completo }}</td>
                <td>{{ $ap->pivot->parentesco }}</td>
                <td>{{ $ap->telefono }}</td>
                <td>{{ $ap->pivot->es_responsable_pago ? 'Sí' : 'No' }}</td>
                <td>
                    @if($ap->usuario)
                        {{ $ap->usuario->email }}
                    @elseif($gestiona)
                        <form method="POST" action="{{ route('sistema.apoderados.acceso', $ap) }}" class="acciones">
                            @csrf
                            <input type="email" name="email" value="{{ $ap->email }}" placeholder="correo" required style="width:190px">
                            <button class="btn btn-sm">Crear acceso</button>
                        </form>
                    @else
                        —
                    @endif
                </td>
                <td>
                    @if($gestiona)
                        <form method="POST" action="{{ route('sistema.alumnos.apoderados.destroy', [$alumno, $ap]) }}" onsubmit="return confirm('¿Desvincular apoderado?')">
                            @csrf @method('DELETE')<button class="btn btn-sm btn-sec">Quitar</button>
                        </form>
                    @endif
                </td>
            </tr>
        @endforeach
        </tbody>
    </table>
    @if($gestiona)
        <details style="margin-top:12px">
            <summary>Agregar otro apoderado</summary>
            <form method="POST" action="{{ route('sistema.alumnos.apoderados.store', $alumno) }}" style="margin-top:10px">
                @csrf
                <div class="form-fila">
                    <div class="campo"><label>DNI</label><input name="dni" maxlength="8" required></div>
                    <div class="campo"><label>Nombres</label><input name="nombres" required></div>
                    <div class="campo"><label>Apellidos</label><input name="apellidos" required></div>
                    <div class="campo"><label>Teléfono</label><input name="telefono" required></div>
                    <div class="campo"><label>Correo</label><input type="email" name="email"></div>
                    <div class="campo"><label>Parentesco</label><select name="parentesco">@foreach($parentescos as $p)<option>{{ $p }}</option>@endforeach</select></div>
                </div>
                <label><input type="checkbox" name="es_responsable_pago" value="1"> Responsable de pago</label>
                <div style="margin-top:8px"><button class="btn btn-sm">Vincular</button></div>
            </form>
        </details>
    @endif
</div>

<div class="card">
    <h2>Historial de matrículas</h2>
    <table>
        <thead><tr><th>Código</th><th>Año</th><th>Sección</th><th>Tipo</th><th>Fecha</th><th>Estado</th><th></th></tr></thead>
        <tbody>
        @forelse($alumno->matriculas as $m)
            <tr>
                <td>{{ $m->codigo }}</td>
                <td>{{ $m->anioEscolar->anio }}</td>
                <td>{{ $m->seccion->nombre_completo }}</td>
                <td>{{ $m->tipo }}</td>
                <td>{{ $m->fecha->format('d/m/Y') }}</td>
                <td><span class="badge badge-{{ $m->estado }}">{{ str_replace('_', ' ', $m->estado) }}</span></td>
                <td>@if(auth()->user()->tienePermiso('matriculas.ver'))<a class="btn btn-sm btn-sec" href="{{ route('sistema.matriculas.show', $m) }}">Ver</a>@endif</td>
            </tr>
        @empty
            <tr><td colspan="7" class="muted">Sin matrículas registradas.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
@endsection
