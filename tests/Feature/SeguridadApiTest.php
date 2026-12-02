<?php

namespace Tests\Feature;

use Tests\TestCase;

class SeguridadApiTest extends TestCase
{
    public function test_user_and_role_endpoints_require_authentication(): void
    {
        $this->getJson('/api/v1/usuarios')->assertUnauthorized();
        $this->postJson('/api/v1/usuarios', [])->assertUnauthorized();
        $this->getJson('/api/v1/roles')->assertUnauthorized();
    }

    public function test_audit_endpoints_require_authentication(): void
    {
        $this->getJson('/api/v1/auditoria')->assertUnauthorized();
        $this->getJson('/api/v1/auditoria/modulos')->assertUnauthorized();
    }
}
