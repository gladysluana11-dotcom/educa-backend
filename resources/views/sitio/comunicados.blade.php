@extends('layouts.sitio')
@section('titulo', 'Comunicados')
@section('contenido')
<section class="seccion">
    <h1>Comunicados</h1>
    <div class="grid g3">
        @forelse($comunicados as $c)
            <div class="card">
                <h3>{{ $c->titulo }}</h3>
                <p class="muted">{{ $c->fecha_publicacion?->format('d/m/Y') }}</p>
                <p>{{ \Illuminate\Support\Str::limit($c->contenido, 160) }}</p>
                <a href="{{ route('sitio.comunicado', $c) }}">Leer más</a>
            </div>
        @empty
            <p class="muted">No hay comunicados publicados.</p>
        @endforelse
    </div>
    @include('partials.paginacion', ['p' => $comunicados])
</section>
@endsection
