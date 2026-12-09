<?php

namespace Tests\Feature\Auth;

use Tests\TestCase;

class ReactEntryTest extends TestCase
{
    public function createApplication()
    {
        $previous = $_ENV;
        $_ENV = [...$_ENV, 'AUTH_REGISTRATION' => 'true', 'AUTH_PASSKEYS' => 'true', 'AUTH_PASSWORD_RESET' => 'true'];

        try {
            return parent::createApplication();
        } finally {
            $_ENV = $previous;
        }
    }

    public function test_the_canonical_entry_routes_keep_native_forms_and_rollback(): void
    {
        $this->withoutVite();

        config(['app.react_workspace' => true]);
        $this->get('/login?lang=id')->assertOk()
            ->assertSee('data-auth-entry="login"', false)
            ->assertSee('data-auth-entry-fallback', false)
            ->assertSee('name="_token"', false)
            ->assertSee('name="remember"', false)
            ->assertSee('autocomplete="current-password"', false)
            ->assertSee(route('password.request'))
            ->assertSee(route('register'))
            ->assertSee(route('login.passkey'));
        $this->get('/register?lang=en')->assertOk()
            ->assertSee('data-auth-entry="register"', false)
            ->assertSee('name="password_confirmation"', false)
            ->assertSee('autocomplete="new-password"', false);
        $this->get('/forgot-password')->assertOk()->assertDontSee('data-auth-entry=', false);
        $this->get('/__dev/auth/login')->assertOk()->assertDontSee('data-auth-entry=', false);

        config(['app.react_workspace' => false]);
        $this->get('/login')->assertOk()
            ->assertDontSee('data-auth-entry=', false)
            ->assertSee('name="_token"', false)
            ->assertSee('name="login"', false)
            ->assertSee('name="password"', false);
        $this->get('/register')->assertOk()
            ->assertDontSee('data-auth-entry=', false)
            ->assertSee('name="_token"', false)
            ->assertSee('name="password_confirmation"', false);
    }
}
