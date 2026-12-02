<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class SolicitudAdmisionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'apoderado_nombre' => ['required', 'max:120'],
            'apoderado_dni' => ['required', 'digits:8'],
            'telefono' => ['required', 'max:15'],
            'email' => ['nullable', 'email', 'max:150'],
            'alumno_nombre' => ['required', 'max:120'],
            'alumno_fecha_nacimiento' => ['required', 'date', 'before:today'],
            'nivel_id' => ['required', 'exists:niveles,id'],
            'grado_interes' => ['required', 'max:40'],
            'acepta' => ['accepted'],
        ];
    }

    public function messages(): array
    {
        return [
            'acepta.accepted' => 'Debe autorizar el tratamiento de sus datos personales (Ley N.º 29733).',
        ];
    }
}
