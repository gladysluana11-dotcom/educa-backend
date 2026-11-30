<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <title>Acceso denegado</title>
    <link rel="stylesheet" href="{{ asset('css/sge.css') }}">
</head>
<body class="login">
<div class="card">
    <h2>Acceso denegado (403)</h2>
    <p>{{ $exception->getMessage() ?: 'No tiene permiso para acceder a esta opción.' }}</p>
    <a class="btn" href="{{ url('/sistema') }}">Volver al inicio</a>
</div>
</body>
</html>
