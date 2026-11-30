@extends('layouts.sistema')
@section('titulo', 'Comunicados')
@section('contenido')
<div class="acciones" style="margin-bottom:12px"><a class="btn" href="{{ route('sistema.comunicados.create') }}">Nuevo comunicado</a></div>
<table>
    <thead><tr><th>Título</th><th>Dirigido a</th><th>Estado</th><th>Publicado</th><th>Autor</th><th></th></tr></thead>
    <tbody>
    @forelse($comunicados as $c)
        <tr>
            <td>{{ $c->titulo }}</td>
            <td>{{ $c->dirigido_a }}</td>
            <td><span class="badge badge-{{ $c->publicado ? 'activo' : 'pendiente' }}">{{ $c->publicado ? 'publicado' : 'borrador' }}</span></td>
            <td>{{ $c->fecha_publicacion?->format('d/m/Y H:i') ?? '—' }}</td>
            <td>{{ $c->autor->name }}</td>
            <td class="acciones">
                <a class="btn btn-sm btn-sec" href="{{ route('sistema.comunicados.edit', $c) }}">Editar</a>
                <form method="POST" action="{{ route('sistema.comunicados.destroy', $c) }}" onsubmit="return confirm('¿Eliminar comunicado?')">@csrf @method('DELETE')<button class="btn btn-sm btn-sec">Eliminar</button></form>
            </td>
        </tr>
    @empty
        <tr><td colspan="6" class="muted">No hay comunicados.</td></tr>
    @endforelse
    </tbody>
</table>
@include('partials.paginacion', ['p' => $comunicados])
@endsection
