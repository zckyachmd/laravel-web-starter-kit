<?php

namespace Tests\Feature\Foundation;

use App\Models\User;
use Illuminate\Support\Facades\Route;
use InvalidArgumentException;
use Tests\TestCase;

class ApplicationModeTest extends TestCase
{
    public function test_public_mode_keeps_landing_and_does_not_register_authentication_or_private_routes(): void
    {
        $this->bootMode('public', [
            'AUTH_REGISTRATION' => 'true',
            'AUTH_PASSWORD_RESET' => 'true',
            'AUTH_TWO_FACTOR' => 'true',
            'AUTH_PASSKEYS' => 'true',
        ]);

        $this->get('/')->assertOk()
            ->assertSee('public-hero', false)
            ->assertDontSee('href="'.url('/login').'"', false);
        $this->get('/up')->assertOk();

        foreach (['login', 'register', 'password.request', 'login.passkey', 'two-factor.login', 'dashboard', 'account.profile.show', 'admin.users.index'] as $name) {
            $this->assertFalse(Route::has($name), $name.' must not be registered in public mode.');
        }

        foreach (['/sign-in', '/login', '/register', '/forgot-password', '/login/passkey', '/two-factor-challenge', '/dashboard', '/account/security', '/admin/users', '/__dev/workspace', '/__dev/auth/login', '/api/v1/users'] as $path) {
            $this->get($path)->assertNotFound();
        }

        $this->postJson('/login')->assertNotFound();
    }

    public function test_internal_mode_uses_the_login_entry_and_preserves_feature_flags_and_guards(): void
    {
        $this->bootMode('internal', ['AUTH_REGISTRATION' => 'false', 'AUTH_PASSWORD_RESET' => 'true']);

        $this->assertFalse(Route::has('public.home'));
        $this->get('/')->assertRedirectToRoute('login');
        $this->get('/sign-in')->assertNotFound();
        $this->get('/login')->assertOk();
        $this->get('/register')->assertNotFound();
        $this->get('/forgot-password')->assertOk();
        $this->get('/admin/users')->assertRedirectToRoute('login');
        $this->actingAs(User::factory()->make())->get('/')->assertRedirectToRoute('dashboard');
    }

    public function test_hybrid_mode_keeps_landing_and_login_without_opening_protected_routes_to_guests(): void
    {
        $this->bootMode('hybrid');

        $this->get('/')->assertOk()->assertSee('public-hero', false);
        $this->get('/sign-in')->assertRedirectToRoute('login');
        $this->get('/login')->assertOk();
        $this->get('/dashboard')->assertRedirectToRoute('login');
        $this->get('/admin/users')->assertRedirectToRoute('login');
    }

    public function test_an_unknown_mode_is_rejected_at_boot(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('APP_MODE must be public, internal, or hybrid.');
        $this->bootMode('other');
    }

    /** @param array<string, string> $features */
    private function bootMode(string $mode, array $features = []): void
    {
        $previous = $_ENV;
        $_ENV = [...$_ENV, ...$features, 'APP_MODE' => $mode];

        try {
            $this->refreshApplication();
        } finally {
            $_ENV = $previous;
        }
    }
}
