<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="{{ $colegio->nombre }} - {{ $colegio->lema }}. Huaycán, Ate, Lima.">
    <title>@yield('titulo', 'Inicio') | {{ $colegio->nombre }}</title>
    <link rel="stylesheet" href="{{ asset('css/sge.css') }}">
</head>
<body class="sitio">
<header>
    <nav class="nav">
        <a class="logo" href="{{ route('sitio.inicio') }}">{{ $colegio->nombre }}</a>
        <div>
            <a href="{{ route('sitio.nosotros') }}">Nosotros</a>
            <a href="{{ route('sitio.niveles') }}">Niveles</a>
            <a href="{{ route('sitio.comunicados') }}">Comunicados</a>
            <a href="{{ route('sitio.admision') }}">Admisión</a>
            <a href="{{ route('sitio.contacto') }}">Contacto</a>
            <a href="{{ route('login') }}" class="btn btn-sm" style="background:var(--acento);border-color:var(--acento)">Intranet</a>
        </div>
    </nav>
</header>
@yield('contenido')
<footer>
    <p><strong>{{ $colegio->nombre }}</strong> · {{ $colegio->direccion }}, {{ $colegio->distrito }} · {{ $colegio->telefono }} · {{ $colegio->email }}</p>
    <p>Apoderados: descarguen la app móvil del colegio para consultar pagos, asistencia y comunicados.</p>
</footer>
</body>
</html>
