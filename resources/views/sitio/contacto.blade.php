@extends('layouts.sitio')
@section('titulo', 'Contacto')
@section('contenido')
<section class="seccion" style="max-width:820px">
    <h1>Contacto</h1>
    <p>{{ $colegio->direccion }}, {{ $colegio->distrito }} · Tel. {{ $colegio->telefono }} · {{ $colegio->email }}</p>
    @include('partials.alertas')
    <div class="card">
        <form method="POST" action="{{ route('sitio.contacto.enviar') }}">
            @csrf
            <div class="form-fila">
                <div class="campo"><label>Nombre</label><input name="nombre" value="{{ old('nombre') }}" required></div>
                <div class="campo"><label>Correo</label><input type="email" name="email" value="{{ old('email') }}" required></div>
                <div class="campo"><label>Teléfono</label><input name="telefono" value="{{ old('telefono') }}"></div>
            </div>
            <div class="form-fila"><div class="campo"><label>Asunto</label><input name="asunto" value="{{ old('asunto') }}" required></div></div>
            <div class="form-fila"><div class="campo"><label>Mensaje</label><textarea name="mensaje" required>{{ old('mensaje') }}</textarea></div></div>
            <button class="btn">Enviar mensaje</button>
        </form>
    </div>
</section>
@endsection
