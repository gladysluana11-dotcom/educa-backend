@extends('layouts.sistema')
@section('titulo', 'Mi perfil')
@section('contenido')
<div class="grid g2">
    <div class="card">
        <h2>Datos de la cuenta</h2>
        <p><strong>Nombre:</strong> {{ $usuario->name }}</p>
        <p><strong>Correo:</strong> {{ $usuario->email }}</p>
        <p><strong>Rol:</strong> {{ $usuario->rol->nombre }}</p>
        <p><strong>Último acceso:</strong> {{ $usuario->ultimo_acceso?->format('d/m/Y H:i') ?? '—' }}</p>
    </div>
    <div class="card">
        <h2>Cambiar contraseña</h2>
        <form method="POST" action="{{ route('sistema.perfil.password') }}">
            @csrf @method('PUT')
            <div class="campo" style="margin-bottom:10px"><label>Contraseña actual</label><input type="password" name="password_actual" required></div>
            <div class="campo" style="margin-bottom:10px"><label>Nueva contraseña (mín. 8, letras y números)</label><input type="password" name="password" required></div>
            <div class="campo" style="margin-bottom:10px"><label>Confirmar nueva contraseña</label><input type="password" name="password_confirmation" required></div>
            <button class="btn">Actualizar contraseña</button>
        </form>
    </div>
</div>
@endsection
