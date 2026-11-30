@extends('layouts.sistema')
@section('titulo', 'Reporte: '.$titulo)
@section('contenido')
<div class="card no-imprimir">
    <form method="GET" class="form-fila">
        @if(in_array($tipo, ['matriculados', 'deudas', 'asistencia', 'avance']))
            <div class="campo"><label>Sección</label>
                <select name="seccion_id"><option value="">{{ $tipo === 'asistencia' ? 'Seleccione…' : 'Todas' }}</option>
                    @foreach($secciones as $s)<option value="{{ $s->id }}" @selected($f['seccion_id'] == $s->id)>{{ $s->nombre_completo }}</option>@endforeach
                </select>
            </div>
        @endif
        @if(in_array($tipo, ['pagos', 'asistencia']))
            <div class="campo"><label>Desde</label><input type="date" name="desde" value="{{ $f['desde'] }}"></div>
            <div class="campo"><label>Hasta</label><input type="date" name="hasta" value="{{ $f['hasta'] }}"></div>
        @endif
        @if($tipo === 'ingresos')
            <div class="campo"><label>Año</label><input type="number" name="anio" value="{{ $f['anio'] }}"></div>
        @endif
        <div class="campo" style="justify-content:flex-end;flex:0"><button class="btn">Generar</button></div>
        <div class="campo" style="justify-content:flex-end;flex:0"><button class="btn btn-sec" name="exportar" value="csv">Exportar CSV (Excel)</button></div>
        <div class="campo" style="justify-content:flex-end;flex:0"><button type="button" class="btn btn-sec" onclick="window.print()">Imprimir / PDF</button></div>
    </form>
</div>
<div class="card">
    <h2>{{ $titulo }}</h2>
    <p class="muted">Generado el {{ now()->format('d/m/Y H:i') }} por {{ auth()->user()->name }}</p>
    <table>
        <thead><tr>@foreach($columnas as $c)<th>{{ $c }}</th>@endforeach</tr></thead>
        <tbody>
        @forelse($filas as $fila)
            <tr>@foreach($fila as $v)<td>{{ $v }}</td>@endforeach</tr>
        @empty
            <tr><td colspan="{{ count($columnas) }}" class="muted">Sin datos para los filtros seleccionados.</td></tr>
        @endforelse
        </tbody>
    </table>
    @if($totales)
        <div class="grid g3" style="margin-top:12px">
            @foreach($totales as $k => $v)<div class="kpi"><div class="valor">{{ $v }}</div><div class="etiqueta">{{ $k }}</div></div>@endforeach
        </div>
    @endif
</div>
@endsection
