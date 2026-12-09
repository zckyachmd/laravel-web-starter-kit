<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PasskeySetupReactTest extends TestCase
{
    use RefreshDatabase;

    public function createApplication()
    {
        $previous = $_ENV;
        $_ENV = [...$_ENV, 'APP_REACT_WORKSPACE' => 'true', 'AUTH_PASSKEYS' => 'true', 'AUTH_EMAIL_VERIFICATION' => 'false'];

        try {
            return parent::createApplication();
        } finally {
            $_ENV = $previous;
        }
    }

    public function test_the_setup_shell_preserves_the_native_identity_and_origin_gates(): void
    {
        $setup = route('account.security.passkeys.create', absolute: false);
        config(['passkeys.allowed_origins' => ['http://localhost']]);

        $this->get($setup)->assertRedirectToRoute('login');
        $this->actingAs(User::factory()->create())->get($setup)->assertRedirectToRoute('password.confirm');

        $this->withSession(['auth.password_confirmed_at' => time()])->get('http://localhost'.$setup)->assertOk()
            ->assertHeader('Cache-Control', 'no-store, private')
            ->assertSee('data-security-passkey-setup', false)
            ->assertSee('data-passkey-origin-allowed="true"', false)
            ->assertSee(route('passkey.registration-options', absolute: false))
            ->assertSee(route('passkey.store', absolute: false))
            ->assertDontSee('data-passkey-form', false);
        $this->get('http://localhost:8277'.$setup)->assertOk()
            ->assertSee('data-passkey-origin-allowed="false"', false);
    }
}
