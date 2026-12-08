<?php

namespace Tests\Feature\Account;

use App\Models\User;
use Illuminate\Support\Facades\Route;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class PasswordPilotTest extends TestCase
{
    #[DataProvider('deployments')]
    public function test_password_pilot_is_opt_in_and_account_only(string $mode, string $flag, string $updates, bool $available): void
    {
        $this->bootDeployment($mode, $flag, $updates);

        $this->assertSame($available, Route::has('account.password.pilot'));
        $guest = $this->get('/account/password/pilot');

        if (! $available) {
            $guest->assertNotFound();

            return;
        }

        $guest->assertRedirectToRoute('login');
        $this->actingAs(User::factory()->make());
        $response = $this->get('/account/password/pilot')->assertOk()
            ->assertSee('data-account-password-pilot="intro"', false)
            ->assertSee('data-account-password-pilot="actions"', false)
            ->assertSee('data-password-pilot-fallback="actions"', false)
            ->assertSee(route('user-password.update'))
            ->assertSee('name="_method" value="PUT"', false)
            ->assertSee('name="_token"', false)
            ->assertSee('autocomplete="current-password"', false)
            ->assertSee('autocomplete="new-password"', false);

        $this->assertTrue($response->headers->hasCacheControlDirective('no-store'));
        $this->get('/account/password')->assertOk()->assertDontSee('data-account-password-pilot', false);
    }

    public function test_password_pilot_keeps_the_email_verification_guard(): void
    {
        $this->bootDeployment('hybrid', 'true', 'true', 'true');

        $this->actingAs(User::factory()->unverified()->make())
            ->get('/account/password/pilot')->assertRedirectToRoute('verification.notice');
    }

    /** @return array<string, array{string, string, string, bool}> */
    public static function deployments(): array
    {
        return [
            'hybrid off' => ['hybrid', 'false', 'true', false],
            'hybrid on' => ['hybrid', 'true', 'true', true],
            'internal on' => ['internal', 'true', 'true', true],
            'public on' => ['public', 'true', 'true', false],
            'Fortify password updates off' => ['hybrid', 'true', 'false', false],
        ];
    }

    private function bootDeployment(string $mode, string $flag, string $updates, string $verification = 'false'): void
    {
        $previous = $_ENV;
        $_ENV = [...$_ENV,
            'APP_MODE' => $mode,
            'APP_ACCOUNT_PASSWORD_PILOT' => $flag,
            'AUTH_PASSWORD_UPDATE' => $updates,
            'AUTH_EMAIL_VERIFICATION' => $verification,
        ];

        try {
            $this->refreshApplication();
            $this->withoutVite();
        } finally {
            $_ENV = $previous;
        }
    }
}
