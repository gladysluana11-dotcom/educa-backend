@extends('layouts.sitio')
@section('titulo', $comunicado->titulo)
@section('contenido')
<section class="seccion">
    <div class="card">
        <h1>{{ $comunicado->titulo }}</h1>
        <p class="muted">Publicado el {{ $comunicado->fecha_publicacion?->format('d/m/Y') }}</p>
        <p style="white-space:pre-line">{{ $comunicado->contenido }}</p>
        <a href="{{ route('sitio.comunicados') }}">← Volver a comunicados</a>
    </div>
</section>
@endsection
