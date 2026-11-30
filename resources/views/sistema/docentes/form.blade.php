@extends('layouts.sistema')
@section('titulo', $docente->exists ? 'Editar docente' : 'Nuevo docente')
@section('contenido')
<div class="card" style="max-width:820px">
    <form method="POST" action="{{ $docente->exists ? route('sistema.docentes.update', $docente) : route('sistema.docentes.store') }}">
        @csrf
        @if($docente->exists) @method('PUT') @endif
        <div class="form-fila">
            <div class="campo"><label>DNI</label><input name="dni" maxlength="8" value="{{ old('dni', $docente->dni) }}" required></div>
            <div class="campo"><label>Nombres</label><input name="nombres" value="{{ old('nombres', $docente->nombres) }}" required></div>
            <div class="campo"><label>Apellidos</label><input name="apellidos" value="{{ old('apellidos', $docente->apellidos) }}" required></div>
        </div>
        <div class="form-fila">
            <div class="campo"><label>Especialidad</label><input name="especialidad" value="{{ old('especialidad', $docente->especialidad) }}"></div>
            <div class="campo"><label>Teléfono</label><input name="telefono" value="{{ old('telefono', $docente->telefono) }}"></div>
            <div class="campo"><label>Correo</label><input type="email" name="email" value="{{ old('email', $docente->email) }}"></div>
            <div class="campo"><label>Estado</label>
                <select name="estado">
                    <option value="activo" @selected(old('estado', $docente->estado) === 'activo')>Activo</option>
                    <option value="inactivo" @selected(old('estado', $docente->estado) === 'inactivo')>Inactivo</option>
                </select>
            </div>
        </div>
        @unless($docente->exists)
            <label><input type="checkbox" name="crear_acceso" value="1" @checked(old('crear_acceso', true))> Crear cuenta de acceso (web y app móvil) con el correo indicado. Contraseña inicial: DNI.</label>
        @endunless
        <div class="acciones" style="margin-top:12px">
            <button class="btn">Guardar</button>
            <a class="btn btn-sec" href="{{ route('sistema.docentes.index') }}">Cancelar</a>
        </div>
    </form>
</div>
@endsection
