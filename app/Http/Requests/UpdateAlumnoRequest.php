<?php

namespace App\Http\Requests;

use App\Models\Alumno;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateAlumnoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        /** @var Alumno $alumno */
        $alumno = $this->route('alumno');

        return [
            'dni' => ['required', 'digits:8', Rule::unique('alumnos', 'dni')->ignore($alumno->id)],
            'nombres' => ['required', 'max:80'],
            'apellidos' => ['required', 'max:80'],
            'fecha_nacimiento' => ['required', 'date', 'before:today', 'after:1990-01-01'],
            'sexo' => ['required', Rule::in(['M', 'F'])],
            'direccion' => ['nullable', 'max:200'],
            'telefono' => ['nullable', 'max:15'],
            'estado' => ['required', Rule::in(['activo', 'retirado', 'egresado', 'inactivo'])],
        ];
    }
}
