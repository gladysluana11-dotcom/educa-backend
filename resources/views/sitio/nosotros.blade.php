@extends('layouts.sitio')
@section('titulo', 'Nosotros')
@section('contenido')
<section class="seccion">
    <h1>Nosotros</h1>
    <div class="grid g2">
        <div class="card"><h2>Misión</h2><p>{{ $colegio->mision }}</p></div>
        <div class="card"><h2>Visión</h2><p>{{ $colegio->vision }}</p></div>
    </div>
    <div class="card">
        <h2>Datos institucionales</h2>
        <p><strong>Dirección:</strong> {{ $colegio->direccion }}, {{ $colegio->distrito }}</p>
        @if($colegio->codigo_modular)<p><strong>Código modular:</strong> {{ $colegio->codigo_modular }}</p>@endif
        <p><strong>Dirección general:</strong> {{ $colegio->director }}</p>
    </div>
</section>
@endsection
