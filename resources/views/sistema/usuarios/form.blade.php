@extends('layouts.sistema')
@section('titulo', $usuario->exists ? 'Editar usuario' : 'Nuevo usuario')
@section('contenido')
<div class="card" style="max-width:720px">
    <form method="POST" action="{{ $usuario->exists ? route('sistema.usuarios.update', $usuario) : route('sistema.usuarios.store') }}">
        @csrf
        @if($usuario->exists) @method('PUT') @endif
        <div class="form-fila">
            <div class="campo"><label>Nombre completo</label><input name="name" value="{{ old('name', $usuario->name) }}" required></div>
            <div class="campo"><label>Correo electrónico (usuario)</label><input type="email" name="email" value="{{ old('email', $usuario->email) }}" required></div>
        </div>
        <div class="form-fila">
            <div class="campo"><label>Rol</label>
                <select name="rol_id" required>
                    @foreach($roles as $r)<option value="{{ $r->id }}" @selected(old('rol_id', $usuario->rol_id) == $r->id)>{{ $r->nombre }}</option>@endforeach
                </select>
            </div>
            <div class="campo"><label>Estado</label>
                <select name="estado">
                    <option value="activo" @selected(old('estado', $usuario->estado) === 'activo')>Activo</option>
                    <option value="inactivo" @selected(old('estado', $usuario->estado) === 'inactivo')>Inactivo</option>
                </select>
            </div>
        </div>
        <div class="form-fila">
            <div class="campo"><label>Contraseña {{ $usuario->exists ? '(dejar en blanco para no cambiar)' : '' }}</label><input type="password" name="password" {{ $usuario->exists ? '' : 'required' }}></div>
            <div class="campo"><label>Confirmar contraseña</label><input type="password" name="password_confirmation"></div>
        </div>
        @if($usuario->exists && $usuario->bloqueado_hasta && $usuario->bloqueado_hasta->isFuture())
            <label><input type="checkbox" name="desbloquear" value="1"> Desbloquear cuenta (bloqueada hasta {{ $usuario->bloqueado_hasta->format('H:i') }})</label>
        @endif
        <p class="muted">Las cuentas de docentes y apoderados se crean desde los módulos Docentes y Alumnos.</p>
        <div class="acciones">
            <button class="btn">Guardar</button>
            <a class="btn btn-sec" href="{{ route('sistema.usuarios.index') }}">Cancelar</a>
        </div>
    </form>
</div>
@endsection
