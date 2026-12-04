<?php

namespace App\Http\Requests;

use App\Rules\CloudinarySecureUrl;
use App\Services\AlumnoService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreAlumnoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'dni' => ['required', 'digits:8', 'unique:alumnos,dni'],
            'nombres' => ['required', 'max:80'],
            'apellidos' => ['required', 'max:80'],
            'fecha_nacimiento' => ['required', 'date', 'before:today', 'after:1990-01-01'],
            'sexo' => ['required', Rule::in(['M', 'F'])],
            'direccion' => ['nullable', 'max:200'],
            'telefono' => ['nullable', 'max:15'],
            'foto_url' => ['nullable', 'string', 'max:2048', new CloudinarySecureUrl],
            'apo_dni' => ['required', 'digits:8'],
            'apo_nombres' => ['required', 'max:80'],
            'apo_apellidos' => ['required', 'max:80'],
            'apo_telefono' => ['required', 'max:15'],
            'apo_email' => ['nullable', 'email', 'max:150'],
            'apo_parentesco' => ['required', Rule::in(AlumnoService::PARENTESCOS)],
        ];
    }

    public function messages(): array
    {
        return ['dni.unique' => 'RN-02: ya existe un alumno registrado con ese DNI.'];
    }
}
