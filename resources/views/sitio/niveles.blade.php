@extends('layouts.sitio')
@section('titulo', 'Niveles educativos')
@section('contenido')
<section class="seccion">
    <h1>Niveles educativos</h1>
    @foreach($niveles as $n)
        <div class="card">
            <h2>{{ $n->nombre }}</h2>
            <p><strong>Grados:</strong> {{ $n->grados->pluck('nombre')->implode(', ') }}</p>
            <p><strong>Áreas curriculares:</strong> {{ $n->cursos->pluck('nombre')->implode(', ') }}</p>
        </div>
    @endforeach
</section>
@endsection
