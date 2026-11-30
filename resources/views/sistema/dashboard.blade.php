@extends('layouts.sistema')
@section('titulo', 'Inicio')
@section('contenido')

@if($usuario->docente)
    <div class="card">
        <h2>Mi asistencia de hoy ({{ today()->format('d/m/Y') }})</h2>
        @if($miAsistencia && $miAsistencia->hora_entrada)
            <p>Entrada: <strong>{{ substr($miAsistencia->hora_entrada, 0, 5) }}</strong>
                <span class="badge badge-{{ $miAsistencia->estado }}">{{ $miAsistencia->estado }}</span>
                @if($miAsistencia->hora_salida) · Salida: <strong>{{ substr($miAsistencia->hora_salida, 0, 5) }}</strong>@endif
            </p>
        @else
            <p class="muted">Aún no registra su entrada.</p>
        @endif
        @if($usuario->tienePermiso('asistencia.marcar'))
            <div class="acciones">
                @if(! $miAsistencia || ! $miAsistencia->hora_entrada)
                    <form method="POST" action="{{ route('sistema.asistencia.marcar') }}">@csrf<input type="hidden" name="tipo" value="entrada"><button class="btn btn-ok">Marcar entrada</button></form>
                @elseif(! $miAsistencia->hora_salida)
                    <form method="POST" action="{{ route('sistema.asistencia.marcar') }}">@csrf<input type="hidden" name="tipo" value="salida"><button class="btn">Marcar salida</button></form>
                @endif
                <a class="btn btn-sec" href="{{ route('sistema.asistencia.alumnos') }}">Tomar asistencia de alumnos</a>
                <a class="btn btn-sec" href="{{ route('sistema.avances.index') }}">Registrar avance</a>
            </div>
        @endif
    </div>
@endif

@if($resumen)
    <div class="grid g4" style="margin-bottom:16px">
        <div class="kpi"><div class="valor">{{ $resumen['alumnos_activos'] }}</div><div class="etiqueta">Alumnos activos</div></div>
        <div class="kpi"><div class="valor">{{ $resumen['matriculados'] }}</div><div class="etiqueta">Matriculados {{ $resumen['anio_escolar'] }} ({{ $resumen['prematriculas'] }} prematrículas)</div></div>
        <div class="kpi"><div class="valor">S/ {{ number_format($resumen['ingresos_mes'], 2) }}</div><div class="etiqueta">Ingresos del mes (hoy: S/ {{ number_format($resumen['ingresos_hoy'], 2) }})</div></div>
        <div class="kpi"><div class="valor">S/ {{ number_format($resumen['deuda_vencida'], 2) }}</div><div class="etiqueta">Deuda vencida · {{ $resumen['alumnos_con_deuda'] }} alumnos</div></div>
        <div class="kpi"><div class="valor">{{ $resumen['asistencia_hoy_pct'] !== null ? $resumen['asistencia_hoy_pct'].' %' : '—' }}</div><div class="etiqueta">Asistencia de alumnos hoy</div></div>
        <div class="kpi"><div class="valor">{{ $resumen['docentes_marcaron_hoy'] }} / {{ $resumen['docentes_activos'] }}</div><div class="etiqueta">Docentes que marcaron hoy</div></div>
        <div class="kpi"><div class="valor">{{ $resumen['unidades_retrasadas'] }}</div><div class="etiqueta">Unidades didácticas retrasadas</div></div>
        <div class="kpi"><div class="valor">{{ $resumen['anio_escolar'] ?? '—' }}</div><div class="etiqueta">Año escolar activo</div></div>
    </div>

    <div class="grid g2">
        <div class="card">
            <h2>Ingresos por mes {{ now()->year }}</h2>
            @php($max = max(1, collect($ingresos)->max('total')))
            <table>
                @foreach($ingresos as $fila)
                    <tr>
                        <td style="width:90px">{{ $fila['mes'] }}</td>
                        <td><div class="barra"><span style="width: {{ round($fila['total'] * 100 / $max) }}%"></span></div></td>
                        <td class="num" style="width:110px">S/ {{ number_format($fila['total'], 2) }}</td>
                    </tr>
                @endforeach
            </table>
        </div>
        <div class="card">
            <h2>Comunicados recientes</h2>
            @forelse($comunicados as $c)
                <p><strong>{{ $c->titulo }}</strong><br><span class="muted">{{ $c->fecha_publicacion?->format('d/m/Y') }} · {{ $c->dirigido_a }}</span></p>
            @empty
                <p class="muted">No hay comunicados publicados.</p>
            @endforelse
        </div>
    </div>
@elseif(! $usuario->docente)
    <div class="card"><p>Bienvenido(a), {{ $usuario->name }}. Use el menú lateral para acceder a sus opciones.</p></div>
@endif
@endsection
