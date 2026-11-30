@extends('layouts.sistema')
@section('titulo', $comunicado->exists ? 'Editar comunicado' : 'Nuevo comunicado')
@section('contenido')
<div class="card" style="max-width:820px">
    <form method="POST" action="{{ $comunicado->exists ? route('sistema.comunicados.update', $comunicado) : route('sistema.comunicados.store') }}">
        @csrf
        @if($comunicado->exists) @method('PUT') @endif
        <div class="form-fila"><div class="campo"><label>Título</label><input name="titulo" value="{{ old('titulo', $comunicado->titulo) }}" required></div></div>
        <div class="form-fila"><div class="campo"><label>Contenido</label><textarea name="contenido" rows="8" required>{{ old('contenido', $comunicado->contenido) }}</textarea></div></div>
        <div class="form-fila">
            <div class="campo"><label>Dirigido a</label>
                <select name="dirigido_a">
                    @foreach(['todos' => 'Todos (web, app y sistema)', 'publico' => 'Público (página web)', 'apoderados' => 'Apoderados (app)', 'docentes' => 'Docentes (app y sistema)'] as $k => $v)
                        <option value="{{ $k }}" @selected(old('dirigido_a', $comunicado->dirigido_a) === $k)>{{ $v }}</option>
                    @endforeach
                </select>
            </div>
        </div>
        <label><input type="checkbox" name="publicado" value="1" @checked(old('publicado', $comunicado->publicado))> Publicar</label>
        <div class="acciones" style="margin-top:12px">
            <button class="btn">Guardar</button>
            <a class="btn btn-sec" href="{{ route('sistema.comunicados.index') }}">Cancelar</a>
        </div>
    </form>
</div>
@endsection
