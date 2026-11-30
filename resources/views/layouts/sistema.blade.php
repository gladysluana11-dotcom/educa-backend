<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('titulo', 'Inicio') | SGE {{ $colegio->nombre }}</title>
    <link rel="stylesheet" href="{{ asset('css/sge.css') }}">
</head>
<body class="sistema">
@php($u = auth()->user())
<aside class="sidebar">
    <div class="marca">
        <strong>SGE</strong>
        <span>{{ $colegio->nombre }}</span>
    </div>
    <a href="{{ route('sistema.dashboard') }}" class="{{ request()->routeIs('sistema.dashboard') ? 'activo' : '' }}">Inicio</a>

    @if($u->tienePermiso('alumnos.ver') || $u->tienePermiso('matriculas.ver'))
        <div class="grupo">Académico-administrativo</div>
        @if($u->tienePermiso('alumnos.ver'))<a href="{{ route('sistema.alumnos.index') }}" class="{{ request()->routeIs('sistema.alumnos.*') ? 'activo' : '' }}">Alumnos</a>@endif
        @if($u->tienePermiso('matriculas.ver'))<a href="{{ route('sistema.matriculas.index') }}" class="{{ request()->routeIs('sistema.matriculas.*') ? 'activo' : '' }}">Matrículas</a>@endif
    @endif

    @if($u->tienePermiso('pagos.ver') || $u->tienePermiso('pensiones.gestionar') || $u->tienePermiso('deudas.ver'))
        <div class="grupo">Tesorería</div>
        @if($u->tienePermiso('pagos.registrar'))<a href="{{ route('sistema.pagos.create') }}">Registrar pago</a>@endif
        @if($u->tienePermiso('pagos.ver'))<a href="{{ route('sistema.pagos.index') }}" class="{{ request()->routeIs('sistema.pagos.index') ? 'activo' : '' }}">Pagos</a>@endif
        @if($u->tienePermiso('deudas.ver'))<a href="{{ route('sistema.deudas.index') }}" class="{{ request()->routeIs('sistema.deudas.*') ? 'activo' : '' }}">Deudas</a>@endif
        @if($u->tienePermiso('pensiones.gestionar'))
            <a href="{{ route('sistema.conceptos.index') }}" class="{{ request()->routeIs('sistema.conceptos.*') ? 'activo' : '' }}">Conceptos de cobro</a>
            <a href="{{ route('sistema.tarifas.index') }}" class="{{ request()->routeIs('sistema.tarifas.*') ? 'activo' : '' }}">Tarifas</a>
        @endif
    @endif

    @if($u->tienePermiso('asistencia.ver') || $u->tienePermiso('asistencia.registrar') || $u->tienePermiso('asistencia.docentes') || $u->tienePermiso('avance.ver'))
        <div class="grupo">Docencia</div>
        @if($u->tienePermiso('asistencia.ver') || $u->tienePermiso('asistencia.registrar'))<a href="{{ route('sistema.asistencia.alumnos') }}" class="{{ request()->routeIs('sistema.asistencia.alumnos') ? 'activo' : '' }}">Asistencia de alumnos</a>@endif
        @if($u->tienePermiso('asistencia.docentes'))<a href="{{ route('sistema.asistencia.docentes') }}" class="{{ request()->routeIs('sistema.asistencia.docentes') ? 'activo' : '' }}">Asistencia docente</a>@endif
        @if($u->tienePermiso('avance.ver') || $u->tienePermiso('avance.registrar'))<a href="{{ route('sistema.avances.index') }}" class="{{ request()->routeIs('sistema.avances.*') ? 'activo' : '' }}">Avance de unidades</a>@endif
    @endif

    @if($u->tienePermiso('comunicados.gestionar') || $u->tienePermiso('web.gestionar') || $u->tienePermiso('reportes.ver'))
        <div class="grupo">Comunicación y reportes</div>
        @if($u->tienePermiso('comunicados.gestionar'))<a href="{{ route('sistema.comunicados.index') }}" class="{{ request()->routeIs('sistema.comunicados.*') ? 'activo' : '' }}">Comunicados</a>@endif
        @if($u->tienePermiso('web.gestionar'))
            <a href="{{ route('sistema.web.admisiones') }}" class="{{ request()->routeIs('sistema.web.admisiones') ? 'activo' : '' }}">Solicitudes de admisión</a>
            <a href="{{ route('sistema.web.mensajes') }}" class="{{ request()->routeIs('sistema.web.mensajes') ? 'activo' : '' }}">Mensajes de contacto</a>
        @endif
        @if($u->tienePermiso('reportes.ver'))<a href="{{ route('sistema.reportes.index') }}" class="{{ request()->routeIs('sistema.reportes.*') ? 'activo' : '' }}">Reportes</a>@endif
    @endif

    @if($u->tienePermiso('configuracion.gestionar') || $u->tienePermiso('usuarios.gestionar') || $u->tienePermiso('auditoria.ver'))
        <div class="grupo">Administración</div>
        @if($u->tienePermiso('configuracion.gestionar'))
            <a href="{{ route('sistema.colegio.edit') }}">Datos del colegio</a>
            <a href="{{ route('sistema.anios.index') }}">Años escolares</a>
            <a href="{{ route('sistema.estructura.index') }}">Grados y secciones</a>
            <a href="{{ route('sistema.cursos.index') }}">Cursos</a>
            <a href="{{ route('sistema.docentes.index') }}">Docentes</a>
            <a href="{{ route('sistema.asignaciones.index') }}">Asignaciones</a>
        @endif
        @if($u->tienePermiso('usuarios.gestionar'))<a href="{{ route('sistema.usuarios.index') }}">Usuarios</a>@endif
        @if($u->tienePermiso('auditoria.ver'))<a href="{{ route('sistema.auditoria.index') }}">Auditoría</a>@endif
    @endif
    <div class="grupo">Sitio</div>
    <a href="{{ route('sitio.inicio') }}" target="_blank">Ver página web</a>
</aside>

<div class="contenido">
    <header class="topbar">
        <h1>@yield('titulo', 'Inicio')</h1>
        <div class="usuario">
            <span>{{ $u->name }} · <strong>{{ $u->rol->nombre }}</strong></span>
            <a href="{{ route('sistema.perfil') }}">Mi perfil</a>
            <form method="POST" action="{{ route('logout') }}" class="inline">
                @csrf
                <button class="btn btn-sm btn-sec">Salir</button>
            </form>
        </div>
    </header>
    <main>
        @include('partials.alertas')
        @yield('contenido')
    </main>
</div>
</body>
</html>
