<?php

namespace Tests\Feature;

use Tests\TestCase;

class ConfiguracionApiTest extends TestCase
{
    public function test_academic_configuration_requires_authentication(): void
    {
        $this->getJson('/api/v1/configuracion/anios')->assertUnauthorized();
        $this->postJson('/api/v1/configuracion/anios', [])->assertUnauthorized();
    }
}
