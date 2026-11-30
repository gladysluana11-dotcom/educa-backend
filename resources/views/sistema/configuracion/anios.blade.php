@extends('layouts.sistema')
@section('titulo', 'Años escolares')
@section('contenido')
<div class="card">
    <h2>Nuevo año escolar</h2>
    <form method="POST" action="{{ route('sistema.anios.store') }}" class="form-fila">
        @csrf
        <div class="campo"><label>Año</label><input type="number" name="anio" value="{{ old('anio', now()->year + 1) }}" required></div>
        <div class="campo"><label>Fecha de inicio</label><input type="date" name="fecha_inicio" value="{{ old('fecha_inicio') }}" required></div>
        <div class="campo"><label>Fecha de fin</label><input type="date" name="fecha_fin" value="{{ old('fecha_fin') }}" required></div>
        <div class="campo" style="justify-content:flex-end;flex:0"><button class="btn">Registrar</button></div>
    </form>
    <p class="muted">RN-21: solo puede existir un año escolar activo. Al activar un año, el anterior se cierra.</p>
</div>
<table>
    <thead><tr><th>Año</th><th>Inicio</th><th>Fin</th><th>Estado</th><th></th></tr></thead>
    <tbody>
    @foreach($anios as $a)
        <tr>
            <td><strong>{{ $a->anio }}</strong></td>
            <td>{{ $a->fecha_inicio->format('d/m/Y') }}</td>
            <td>{{ $a->fecha_fin->format('d/m/Y') }}</td>
            <td><span class="badge badge-{{ $a->estado }}">{{ $a->estado }}</span></td>
            <td class="acciones">
                @if($a->estado !== 'activo')
                    <form method="POST" action="{{ route('sistema.anios.activar', $a) }}">@csrf<button class="btn btn-sm btn-ok">Activar</button></form>
                @endif
                @if($a->estado !== 'cerrado')
                    <form method="POST" action="{{ route('sistema.anios.cerrar', $a) }}">@csrf<button class="btn btn-sm btn-sec">Cerrar</button></form>
                @endif
            </td>
        </tr>
    @endforeach
    </tbody>
</table>
@endsection
