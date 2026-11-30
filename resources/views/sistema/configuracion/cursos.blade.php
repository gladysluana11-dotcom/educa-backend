@extends('layouts.sistema')
@section('titulo', 'Cursos')
@section('contenido')
<div class="card">
    <h2>Nuevo curso</h2>
    <form method="POST" action="{{ route('sistema.cursos.store') }}" class="form-fila">
        @csrf
        <div class="campo"><label>Nivel</label><select name="nivel_id">@foreach($niveles as $n)<option value="{{ $n->id }}">{{ $n->nombre }}</option>@endforeach</select></div>
        <div class="campo"><label>Nombre del curso</label><input name="nombre" required></div>
        <div class="campo" style="max-width:140px"><label>Horas semanales</label><input type="number" name="horas_semanales" value="4" min="1" max="20" required></div>
        <div class="campo" style="justify-content:flex-end;flex:0"><button class="btn">Agregar</button></div>
    </form>
</div>
<div class="grid g3">
    @foreach($niveles as $n)
        <div class="card">
            <h2>{{ $n->nombre }}</h2>
            <table>
                @forelse($n->cursos as $c)
                    <tr>
                        <td>{{ $c->nombre }} <span class="muted">({{ $c->horas_semanales }} h)</span></td>
                        <td class="derecha">
                            <form method="POST" action="{{ route('sistema.cursos.destroy', $c) }}" onsubmit="return confirm('¿Eliminar el curso?')">
                                @csrf @method('DELETE')<button class="btn btn-sm btn-sec">Eliminar</button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr><td class="muted">Sin cursos.</td></tr>
                @endforelse
            </table>
        </div>
    @endforeach
</div>
@endsection
