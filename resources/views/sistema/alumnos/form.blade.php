@extends('layouts.sistema')
@section('titulo', $alumno->exists ? 'Editar alumno' : 'Registrar alumno')
@section('contenido')
<form method="POST" action="{{ $alumno->exists ? route('sistema.alumnos.update', $alumno) : route('sistema.alumnos.store') }}">
    @csrf
    @if($alumno->exists) @method('PUT') @endif
    <div class="card">
        <h2>Datos del alumno @if($alumno->codigo)<span class="muted">· {{ $alumno->codigo }}</span>@endif</h2>
        <div class="form-fila">
            <div class="campo"><label>DNI</label><input name="dni" maxlength="8" value="{{ old('dni', $alumno->dni) }}" required></div>
            <div class="campo"><label>Nombres</label><input name="nombres" value="{{ old('nombres', $alumno->nombres) }}" required></div>
            <div class="campo"><label>Apellidos</label><input name="apellidos" value="{{ old('apellidos', $alumno->apellidos) }}" required></div>
        </div>
        <div class="form-fila">
            <div class="campo"><label>Fecha de nacimiento</label><input type="date" name="fecha_nacimiento" value="{{ old('fecha_nacimiento', $alumno->fecha_nacimiento?->format('Y-m-d')) }}" required></div>
            <div class="campo"><label>Sexo</label>
                <select name="sexo" required>
                    <option value="F" @selected(old('sexo', $alumno->sexo) === 'F')>Femenino</option>
                    <option value="M" @selected(old('sexo', $alumno->sexo) === 'M')>Masculino</option>
                </select>
            </div>
            <div class="campo"><label>Teléfono</label><input name="telefono" value="{{ old('telefono', $alumno->telefono) }}"></div>
            @if($alumno->exists)
                <div class="campo"><label>Estado</label>
                    <select name="estado">
                        @foreach(['activo', 'retirado', 'egresado', 'inactivo'] as $e)<option value="{{ $e }}" @selected(old('estado', $alumno->estado) === $e)>{{ ucfirst($e) }}</option>@endforeach
                    </select>
                </div>
            @endif
        </div>
        <div class="form-fila"><div class="campo"><label>Dirección</label><input name="direccion" value="{{ old('direccion', $alumno->direccion) }}"></div></div>
    </div>

    @unless($alumno->exists)
        <div class="card">
            <h2>Apoderado principal (responsable de pago)</h2>
            <p class="muted">Si el DNI ya existe, se vincula el apoderado registrado (por ejemplo, hermanos).</p>
            <div class="form-fila">
                <div class="campo"><label>DNI</label><input name="apo_dni" maxlength="8" value="{{ old('apo_dni') }}" required></div>
                <div class="campo"><label>Nombres</label><input name="apo_nombres" value="{{ old('apo_nombres') }}" required></div>
                <div class="campo"><label>Apellidos</label><input name="apo_apellidos" value="{{ old('apo_apellidos') }}" required></div>
            </div>
            <div class="form-fila">
                <div class="campo"><label>Teléfono</label><input name="apo_telefono" value="{{ old('apo_telefono') }}" required></div>
                <div class="campo"><label>Correo</label><input type="email" name="apo_email" value="{{ old('apo_email') }}"></div>
                <div class="campo"><label>Parentesco</label>
                    <select name="apo_parentesco">@foreach($parentescos as $p)<option @selected(old('apo_parentesco') === $p)>{{ $p }}</option>@endforeach</select>
                </div>
            </div>
        </div>
    @endunless

    <div class="acciones">
        <button class="btn">Guardar</button>
        <a class="btn btn-sec" href="{{ $alumno->exists ? route('sistema.alumnos.show', $alumno) : route('sistema.alumnos.index') }}">Cancelar</a>
    </div>
</form>
@endsection
