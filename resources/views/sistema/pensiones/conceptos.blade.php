@extends('layouts.sistema')
@section('titulo', 'Conceptos de cobro')
@section('contenido')
<div class="card">
    <h2>Nuevo concepto</h2>
    <form method="POST" action="{{ route('sistema.conceptos.store') }}" class="form-fila">
        @csrf
        <div class="campo"><label>Nombre</label><input name="nombre" required></div>
        <div class="campo"><label>Tipo</label><select name="tipo"><option value="pension">Pensión</option><option value="matricula">Matrícula</option><option value="otro">Otro</option></select></div>
        <div class="campo"><label>Descripción</label><input name="descripcion"></div>
        <div class="campo" style="justify-content:flex-end;flex:0"><button class="btn">Registrar</button></div>
    </form>
</div>
<table>
    <thead><tr><th>Concepto</th><th>Tipo</th><th>Descripción</th><th>Estado</th><th></th></tr></thead>
    <tbody>
    @foreach($conceptos as $c)
        <tr>
            <td>{{ $c->nombre }}</td><td>{{ $c->tipo }}</td><td>{{ $c->descripcion }}</td>
            <td><span class="badge badge-{{ $c->activo ? 'activo' : 'inactivo' }}">{{ $c->activo ? 'activo' : 'inactivo' }}</span></td>
            <td><form method="POST" action="{{ route('sistema.conceptos.update', $c) }}">@csrf @method('PUT')<button class="btn btn-sm btn-sec">{{ $c->activo ? 'Desactivar' : 'Activar' }}</button></form></td>
        </tr>
    @endforeach
    </tbody>
</table>
@endsection
