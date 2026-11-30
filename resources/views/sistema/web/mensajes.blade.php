@extends('layouts.sistema')
@section('titulo', 'Mensajes de contacto')
@section('contenido')
<table>
    <thead><tr><th>Fecha</th><th>Remitente</th><th>Asunto</th><th>Mensaje</th><th></th></tr></thead>
    <tbody>
    @forelse($mensajes as $m)
        <tr style="{{ $m->leido ? '' : 'font-weight:600' }}">
            <td>{{ $m->created_at->format('d/m/Y H:i') }}</td>
            <td>{{ $m->nombre }}<br><span class="muted">{{ $m->email }} {{ $m->telefono }}</span></td>
            <td>{{ $m->asunto }}</td>
            <td style="font-weight:normal">{{ $m->mensaje }}</td>
            <td>@unless($m->leido)<form method="POST" action="{{ route('sistema.web.mensajes.leido', $m) }}">@csrf<button class="btn btn-sm btn-sec">Marcar leído</button></form>@endunless</td>
        </tr>
    @empty
        <tr><td colspan="5" class="muted">No hay mensajes.</td></tr>
    @endforelse
    </tbody>
</table>
@include('partials.paginacion', ['p' => $mensajes])
@endsection
