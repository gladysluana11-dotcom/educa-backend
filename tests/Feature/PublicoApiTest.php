<?php

namespace Tests\Feature;

use Tests\TestCase;

class PublicoApiTest extends TestCase
{
    public function test_admission_api_returns_field_validation_errors(): void
    {
        $this->postJson('/api/v1/publico/admision', [])
            ->assertUnprocessable()
            ->assertJsonValidationErrors([
                'apoderado_nombre',
                'apoderado_dni',
                'telefono',
                'alumno_nombre',
                'alumno_fecha_nacimiento',
                'nivel_id',
                'grado_interes',
                'acepta',
            ]);
    }

    public function test_contact_api_returns_field_validation_errors(): void
    {
        $this->postJson('/api/v1/publico/contacto', [])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['nombre', 'email', 'asunto', 'mensaje']);
    }
}
