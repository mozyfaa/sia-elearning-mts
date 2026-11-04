<?php

namespace Tests\Feature\Auth;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RegistrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_breeze_registration_screen_is_disabled(): void
    {
        $response = $this->get('/register');

        $response->assertNotFound();
        $this->get('/login')->assertDontSee('href="'.url('/register').'"', false);
    }

    public function test_breeze_registration_cannot_create_users(): void
    {
        $response = $this->post('/register', [
            'name' => 'Test User',
            'email' => 'test@example.com',
            'password' => 'isolated-fixture-pass-2026',
            'password_confirmation' => 'isolated-fixture-pass-2026',
        ]);

        $response->assertNotFound();
        $this->assertGuest();
        $this->assertDatabaseCount('users', 0);
        $this->assertDatabaseMissing('users', ['email' => 'test@example.com']);
    }
}
