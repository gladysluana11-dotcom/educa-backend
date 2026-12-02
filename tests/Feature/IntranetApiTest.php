<?php

namespace Tests\Feature;

use Tests\TestCase;

class IntranetApiTest extends TestCase
{
    public function test_phase_five_intranet_endpoints_require_authentication(): void
    {
        $this->getJson('/api/v1/asistencia/alumnos')->assertUnauthorized();
        $this->postJson('/api/v1/asistencia/docentes', [])->assertUnauthorized();
        $this->getJson('/api/v1/avances')->assertUnauthorized();
        $this->postJson('/api/v1/comunicados', [])->assertUnauthorized();
        $this->getJson('/api/v1/comunicados/gestion')->assertUnauthorized();
        $this->getJson('/api/v1/web/mensajes')->assertUnauthorized();
        $this->getJson('/api/v1/web/admisiones')->assertUnauthorized();
        $this->putJson('/api/v1/perfil/password', [])->assertUnauthorized();
    }
}
