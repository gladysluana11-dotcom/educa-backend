@extends('layouts.sistema')
@section('titulo', 'Datos del colegio')
@section('contenido')
<div class="card" style="max-width:900px">
    <form method="POST" action="{{ route('sistema.colegio.update') }}">
        @csrf @method('PUT')
        <div class="form-fila">
            <div class="campo"><label>Nombre</label><input name="nombre" value="{{ old('nombre', $colegio->nombre) }}" required></div>
            <div class="campo"><label>RUC</label><input name="ruc" value="{{ old('ruc', $colegio->ruc) }}" maxlength="11"></div>
            <div class="campo"><label>Código modular</label><input name="codigo_modular" value="{{ old('codigo_modular', $colegio->codigo_modular) }}"></div>
        </div>
        <div class="form-fila">
            <div class="campo"><label>Dirección</label><input name="direccion" value="{{ old('direccion', $colegio->direccion) }}"></div>
            <div class="campo"><label>Distrito</label><input name="distrito" value="{{ old('distrito', $colegio->distrito) }}"></div>
        </div>
        <div class="form-fila">
            <div class="campo"><label>Teléfono</label><input name="telefono" value="{{ old('telefono', $colegio->telefono) }}"></div>
            <div class="campo"><label>Correo</label><input type="email" name="email" value="{{ old('email', $colegio->email) }}"></div>
            <div class="campo"><label>Director(a)</label><input name="director" value="{{ old('director', $colegio->director) }}"></div>
        </div>
        <div class="form-fila"><div class="campo"><label>Lema</label><input name="lema" value="{{ old('lema', $colegio->lema) }}"></div></div>
        <div class="form-fila">
            <div class="campo"><label>Misión</label><textarea name="mision">{{ old('mision', $colegio->mision) }}</textarea></div>
            <div class="campo"><label>Visión</label><textarea name="vision">{{ old('vision', $colegio->vision) }}</textarea></div>
        </div>
        <h3>Control de asistencia docente (RN-22)</h3>
        <div class="form-fila">
            <div class="campo"><label>Hora de ingreso</label><input type="time" name="hora_ingreso_docente" value="{{ old('hora_ingreso_docente', substr($colegio->hora_ingreso_docente, 0, 5)) }}" required></div>
            <div class="campo"><label>Tolerancia (minutos)</label><input type="number" name="tolerancia_minutos" min="0" max="120" value="{{ old('tolerancia_minutos', $colegio->tolerancia_minutos) }}" required></div>
        </div>
        <button class="btn">Guardar cambios</button>
    </form>
</div>
@endsection
