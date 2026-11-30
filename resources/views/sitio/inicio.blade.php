@extends('layouts.sitio')
@section('titulo', 'Inicio')
@section('contenido')
<section class="hero">
    <h1>{{ $colegio->nombre }}</h1>
    <p>{{ $colegio->lema }}</p>
    <p><a class="btn" style="background:var(--acento);border-color:var(--acento)" href="{{ route('sitio.admision') }}">Solicitar admisión {{ now()->year + (now()->month >= 9 ? 1 : 0) }}</a></p>
</section>
<section class="seccion">
    <div class="grid g3">
        @foreach($niveles as $n)
            <div class="card">
                <h2>{{ $n->nombre }}</h2>
                <p class="muted">Formación integral con valores y tecnología para el nivel {{ strtolower($n->nombre) }}.</p>
                <a href="{{ route('sitio.niveles') }}">Ver más</a>
            </div>
        @endforeach
    </div>
</section>
<section class="seccion">
    <h2>Últimos comunicados</h2>
    <div class="grid g3">
        @forelse($comunicados as $c)
            <div class="card">
                <h3>{{ $c->titulo }}</h3>
                <p class="muted">{{ $c->fecha_publicacion?->format('d/m/Y') }}</p>
                <p>{{ \Illuminate\Support\Str::limit($c->contenido, 140) }}</p>
                <a href="{{ route('sitio.comunicado', $c) }}">Leer más</a>
            </div>
        @empty
            <p class="muted">No hay comunicados publicados.</p>
        @endforelse
    </div>
</section>
@endsection
