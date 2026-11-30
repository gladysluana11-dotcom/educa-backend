<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Iniciar sesión | SGE Salesian Innova</title>
    <link rel="stylesheet" href="{{ asset('css/sge.css') }}">
</head>
<body class="login">
<div class="card">
    <h2>Sistema de Gestión Escolar</h2>
    <p class="muted">Colegio Salesian Innova · Ingrese con su cuenta institucional.</p>
    @include('partials.alertas')
    <form method="POST" action="{{ route('login.intentar') }}">
        @csrf
        <div class="campo" style="margin-bottom:10px">
            <label for="email">Correo electrónico</label>
            <input id="email" type="email" name="email" value="{{ old('email') }}" required autofocus>
        </div>
        <div class="campo" style="margin-bottom:10px">
            <label for="password">Contraseña</label>
            <input id="password" type="password" name="password" required>
        </div>
        <label class="muted"><input type="checkbox" name="recordar" value="1"> Mantener sesión iniciada</label>
        <div style="margin-top:14px">
            <button class="btn" style="width:100%">Ingresar</button>
        </div>
    </form>
    <p class="muted" style="margin-top:14px">La cuenta se bloquea 15 minutos después de 5 intentos fallidos.
        <a href="{{ route('sitio.inicio') }}">Volver a la página web</a></p>
</div>
</body>
</html>
