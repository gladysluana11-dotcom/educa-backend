@extends('layouts.sistema')
@section('titulo', 'Usuarios')
@section('contenido')
<div class="card">
    <form method="GET" class="form-fila">
        <div class="campo"><label>Buscar</label><input name="q" value="{{ request('q') }}" placeholder="Nombre o correo"></div>
        <div class="campo"><label>Rol</label>
            <select name="rol_id"><option value="">Todos</option>
                @foreach($roles as $r)<option value="{{ $r->id }}" @selected(request('rol_id') == $r->id)>{{ $r->nombre }}</option>@endforeach
            </select>
        </div>
        <div class="campo" style="justify-content:flex-end;flex:0"><button class="btn btn-sec">Filtrar</button></div>
        <div class="campo" style="justify-content:flex-end;flex:0"><a class="btn" href="{{ route('sistema.usuarios.create') }}">Nuevo usuario</a></div>
    </form>
</div>
<table>
    <thead><tr><th>Nombre</th><th>Correo</th><th>Rol</th><th>Estado</th><th>Último acceso</th><th></th></tr></thead>
    <tbody>
    @forelse($usuarios as $usuario)
        <tr>
            <td>{{ $usuario->name }}</td>
            <td>{{ $usuario->email }}</td>
            <td>{{ $usuario->rol->nombre }}</td>
            <td><span class="badge badge-{{ $usuario->estado }}">{{ $usuario->estado }}</span>
                @if($usuario->bloqueado_hasta && $usuario->bloqueado_hasta->isFuture())<span class="badge badge-vencida">bloqueado</span>@endif</td>
            <td>{{ $usuario->ultimo_acceso?->format('d/m/Y H:i') ?? '—' }}</td>
            <td><a class="btn btn-sm btn-sec" href="{{ route('sistema.usuarios.edit', $usuario) }}">Editar</a></td>
        </tr>
    @empty
        <tr><td colspan="6" class="muted">No hay usuarios.</td></tr>
    @endforelse
    </tbody>
</table>
@include('partials.paginacion', ['p' => $usuarios])
@endsection
