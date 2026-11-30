@extends('layouts.sistema')
@section('titulo', 'Asistencia docente')
@section('contenido')
<div class="card">
    <form method="GET" class="form-fila">
        <div class="campo"><label>Fecha</label><input type="date" name="fecha" value="{{ $fecha }}" max="{{ today()->toDateString() }}"></div>
        <div class="campo" style="justify-content:flex-end;flex:0"><button class="btn btn-sec">Mostrar</button></div>
    </form>
    <p class="muted">Los docentes marcan su entrada y salida desde la app móvil o el sistema web. RN-22: después de la hora de ingreso más la tolerancia, la entrada se registra como tardanza.</p>
</div>
<table>
    <thead><tr><th>Docente</th><th>Entrada</th><th>Salida</th><th>Estado</th><th>Origen</th><th>Registrar falta / justificación</th></tr></thead>
    <tbody>
    @foreach($docentes as $d)
        @php($r = $registros->get($d->id))
        <tr>
            <td>{{ $d->nombre_completo }}</td>
            <td>{{ $r && $r->hora_entrada ? substr($r->hora_entrada, 0, 5) : '—' }}</td>
            <td>{{ $r && $r->hora_salida ? substr($r->hora_salida, 0, 5) : '—' }}</td>
            <td>@if($r)<span class="badge badge-{{ $r->estado }}">{{ $r->estado }}</span>@else<span class="muted">sin registro</span>@endif
                @if($r?->observacion)<br><span class="muted">{{ $r->observacion }}</span>@endif</td>
            <td>{{ $r?->origen }}</td>
            <td>
                <form method="POST" action="{{ route('sistema.asistencia.docentes.guardar') }}" class="acciones">
                    @csrf
                    <input type="hidden" name="docente_id" value="{{ $d->id }}">
                    <input type="hidden" name="fecha" value="{{ $fecha }}">
                    <select name="estado">@foreach($estados as $e)<option value="{{ $e }}" @selected($r?->estado === $e)>{{ $e }}</option>@endforeach</select>
                    <input name="observacion" placeholder="Observación" style="width:150px">
                    <button class="btn btn-sm btn-sec">Guardar</button>
                </form>
            </td>
        </tr>
    @endforeach
    </tbody>
</table>
@endsection
