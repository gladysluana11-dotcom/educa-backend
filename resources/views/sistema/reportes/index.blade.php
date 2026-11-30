@extends('layouts.sistema')
@section('titulo', 'Reportes')
@section('contenido')
<div class="grid g3">
    @foreach($reportes as $clave => $nombre)
        <div class="card">
            <h3>{{ $nombre }}</h3>
            <p class="muted">Vista en pantalla, impresión/PDF y exportación CSV para Excel.</p>
            <a class="btn" href="{{ route('sistema.reportes.ver', $clave) }}">Generar</a>
        </div>
    @endforeach
</div>
@endsection
