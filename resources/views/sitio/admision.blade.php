@extends('layouts.sitio')
@section('titulo', 'Admisión')
@section('contenido')
<section class="seccion" style="max-width:820px">
    <h1>Solicitud de admisión</h1>
    <p>Complete el formulario y la secretaría del colegio se comunicará con usted para continuar el proceso.</p>
    @include('partials.alertas')
    <div class="card">
        <form method="POST" action="{{ route('sitio.admision.enviar') }}">
            @csrf
            <h3>Datos del apoderado</h3>
            <div class="form-fila">
                <div class="campo"><label>Nombres y apellidos</label><input name="apoderado_nombre" value="{{ old('apoderado_nombre') }}" required></div>
                <div class="campo"><label>DNI</label><input name="apoderado_dni" maxlength="8" value="{{ old('apoderado_dni') }}" required></div>
            </div>
            <div class="form-fila">
                <div class="campo"><label>Teléfono</label><input name="telefono" value="{{ old('telefono') }}" required></div>
                <div class="campo"><label>Correo</label><input type="email" name="email" value="{{ old('email') }}"></div>
            </div>
            <h3>Datos del postulante</h3>
            <div class="form-fila">
                <div class="campo"><label>Nombres y apellidos</label><input name="alumno_nombre" value="{{ old('alumno_nombre') }}" required></div>
                <div class="campo"><label>Fecha de nacimiento</label><input type="date" name="alumno_fecha_nacimiento" value="{{ old('alumno_fecha_nacimiento') }}" required></div>
            </div>
            <div class="form-fila">
                <div class="campo"><label>Nivel</label>
                    <select name="nivel_id" required>@foreach($niveles as $n)<option value="{{ $n->id }}" @selected(old('nivel_id') == $n->id)>{{ $n->nombre }}</option>@endforeach</select>
                </div>
                <div class="campo"><label>Grado de interés</label>
                    <select name="grado_interes" required>
                        @foreach($niveles as $n)<optgroup label="{{ $n->nombre }}">@foreach($n->grados as $g)<option @selected(old('grado_interes') === $g->nombre)>{{ $g->nombre }}</option>@endforeach</optgroup>@endforeach
                    </select>
                </div>
            </div>
            <label><input type="checkbox" name="acepta" value="1"> Autorizo el tratamiento de mis datos personales para fines del proceso de admisión, conforme a la Ley N.º 29733.</label>
            <div style="margin-top:12px"><button class="btn">Enviar solicitud</button></div>
        </form>
    </div>
</section>
@endsection
