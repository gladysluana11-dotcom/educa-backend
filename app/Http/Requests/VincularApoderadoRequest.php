<?php

namespace App\Http\Requests;

use App\Services\AlumnoService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class VincularApoderadoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'dni' => ['required', 'digits:8'],
            'nombres' => ['required', 'max:80'],
            'apellidos' => ['required', 'max:80'],
            'telefono' => ['required', 'max:15'],
            'email' => ['nullable', 'email', 'max:150'],
            'parentesco' => ['required', Rule::in(AlumnoService::PARENTESCOS)],
            'es_responsable_pago' => ['nullable', 'boolean'],
        ];
    }
}
