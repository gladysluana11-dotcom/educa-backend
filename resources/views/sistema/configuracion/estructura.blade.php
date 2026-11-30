@extends('layouts.sistema')
@section('titulo', 'Grados y secciones')
@section('contenido')
<div class="card">
    <form method="GET" class="form-fila">
        <div class="campo"><label>Año escolar</label>
            <select name="anio_escolar_id" onchange="this.form.submit()">
                @foreach($anios as $a)<option value="{{ $a->id }}" @selected($anioId == $a->id)>{{ $a->anio }} ({{ $a->estado }})</option>@endforeach
            </select>
        </div>
    </form>
</div>

<div class="grid g2">
    <div class="card">
        <h2>Nuevo grado</h2>
        <form method="POST" action="{{ route('sistema.grados.store') }}" class="form-fila">
            @csrf
            <div class="campo"><label>Nivel</label><select name="nivel_id">@foreach($niveles as $n)<option value="{{ $n->id }}">{{ $n->nombre }}</option>@endforeach</select></div>
            <div class="campo"><label>Nombre</label><input name="nombre" placeholder="Ej. 1.er grado" required></div>
            <div class="campo" style="max-width:90px"><label>Orden</label><input type="number" name="orden" value="1" min="1" required></div>
            <div class="campo" style="justify-content:flex-end;flex:0"><button class="btn">Agregar</button></div>
        </form>
    </div>
    <div class="card">
        <h2>Nueva sección</h2>
        <form method="POST" action="{{ route('sistema.secciones.store') }}" class="form-fila">
            @csrf
            <input type="hidden" name="anio_escolar_id" value="{{ $anioId }}">
            <div class="campo"><label>Grado</label>
                <select name="grado_id">
                    @foreach($niveles as $n)<optgroup label="{{ $n->nombre }}">@foreach($n->grados as $g)<option value="{{ $g->id }}">{{ $g->nombre }}</option>@endforeach</optgroup>@endforeach
                </select>
            </div>
            <div class="campo" style="max-width:80px"><label>Sección</label><input name="nombre" maxlength="5" placeholder="B" required></div>
            <div class="campo" style="max-width:90px"><label>Vacantes</label><input type="number" name="vacantes" value="30" min="1" max="60" required></div>
            <div class="campo"><label>Turno</label><select name="turno"><option value="manana">Mañana</option><option value="tarde">Tarde</option></select></div>
            <div class="campo" style="justify-content:flex-end;flex:0"><button class="btn">Agregar</button></div>
        </form>
    </div>
</div>

@foreach($niveles as $n)
    <div class="card">
        <h2>{{ $n->nombre }}</h2>
        <table>
            <thead><tr><th>Grado</th><th>Sección</th><th>Turno</th><th class="num">Matrículas vigentes</th><th>Vacantes</th><th></th></tr></thead>
            <tbody>
            @foreach($n->grados as $g)
                @forelse($g->secciones as $s)
                    <tr>
                        <td>{{ $g->nombre }}</td>
                        <td><strong>{{ $s->nombre }}</strong></td>
                        <td><select name="turno" form="sec{{ $s->id }}"><option value="manana" @selected($s->turno === 'manana')>Mañana</option><option value="tarde" @selected($s->turno === 'tarde')>Tarde</option></select></td>
                        <td class="num">{{ $s->ocupadas }}</td>
                        <td><input type="number" name="vacantes" form="sec{{ $s->id }}" value="{{ $s->vacantes }}" min="1" max="60" style="width:80px"></td>
                        <td>
                            <form id="sec{{ $s->id }}" method="POST" action="{{ route('sistema.secciones.update', $s) }}">
                                @csrf @method('PUT')
                                <button class="btn btn-sm btn-sec">Actualizar</button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr><td>{{ $g->nombre }}</td><td colspan="5" class="muted">Sin secciones en este año.</td></tr>
                @endforelse
            @endforeach
            </tbody>
        </table>
    </div>
@endforeach
@endsection
