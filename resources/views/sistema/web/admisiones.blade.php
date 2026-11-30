@extends('layouts.sistema')
@section('titulo', 'Solicitudes de admisión')
@section('contenido')
<div class="card">
    <form method="GET" class="form-fila">
        <div class="campo"><label>Estado</label>
            <select name="estado" onchange="this.form.submit()"><option value="">Todos</option>
                @foreach($estados as $e)<option value="{{ $e }}" @selected(request('estado') === $e)>{{ ucfirst($e) }}</option>@endforeach
            </select>
        </div>
    </form>
</div>
<table>
    <thead><tr><th>Fecha</th><th>Postulante</th><th>Nivel / grado</th><th>Apoderado</th><th>Contacto</th><th>Estado</th></tr></thead>
    <tbody>
    @forelse($solicitudes as $s)
        <tr>
            <td>{{ $s->created_at->format('d/m/Y') }}</td>
            <td>{{ $s->alumno_nombre }}<br><span class="muted">Nac. {{ $s->alumno_fecha_nacimiento->format('d/m/Y') }}</span></td>
            <td>{{ $s->nivel->nombre }} · {{ $s->grado_interes }}</td>
            <td>{{ $s->apoderado_nombre }}<br><span class="muted">DNI {{ $s->apoderado_dni }}</span></td>
            <td>{{ $s->telefono }}<br><span class="muted">{{ $s->email }}</span></td>
            <td>
                <form method="POST" action="{{ route('sistema.web.admisiones.update', $s) }}" class="acciones">
                    @csrf @method('PUT')
                    <select name="estado">@foreach($estados as $e)<option value="{{ $e }}" @selected($s->estado === $e)>{{ $e }}</option>@endforeach</select>
                    <button class="btn btn-sm btn-sec">OK</button>
                </form>
            </td>
        </tr>
    @empty
        <tr><td colspan="6" class="muted">No hay solicitudes.</td></tr>
    @endforelse
    </tbody>
</table>
@include('partials.paginacion', ['p' => $solicitudes])
@endsection
