<?php

namespace Tests\Feature\Auth;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RegistrationTest extends TestCase
{
    use RefreshDatabase;

    // El registro público de Breeze está DESACTIVADO: el alta es por invite link
    // (/evaluar/{token}/registro) y los administradores se siembran.

    public function test_la_pantalla_de_registro_publico_no_existe(): void
    {
        $this->get('/register')->assertNotFound();
    }

    public function test_no_se_pueden_crear_cuentas_por_el_registro_publico(): void
    {
        $this->post('/register', [
            'name' => 'Test User',
            'email' => 'test@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
        ])->assertNotFound();

        $this->assertGuest();
        $this->assertDatabaseMissing('users', ['email' => 'test@example.com']);
    }
}
