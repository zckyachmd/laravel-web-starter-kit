<?php

namespace Tests\Feature\Account;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class SecurityOverviewPilotTest extends TestCase
{
    use RefreshDatabase;

    #[DataProvider('deployments')]
    public function test_pilot_is_opt_in_and_preserves_the_canonical_overview(string $mode, string $flag, bool $available): void
    {
        $this->bootDeployment($mode, $flag);
        $this->assertSame($available, Route::has('account.security.pilot'));

        if (! $available) {
            $this->get('/account/security/pilot')->assertNotFound();

            return;
        }

        $this->get('/account/security/pilot')->assertRedirectToRoute('login');

        $this->actingAs(User::factory()->make());
        app()->setLocale('id');

        $response = $this->get('/account/security/pilot')->assertOk()
            ->assertHeader('Content-Language', 'id')
            ->assertSee('data-security-overview-copy="security-copy-password-fallback"', false)
            ->assertSee(__('auth-screens.fields.password', [], 'id'))
            ->assertSee(route('account.password.edit'))
            ->assertDontSee('data-security-overview-status=', false);

        $this->assertTrue($response->headers->hasCacheControlDirective('no-store'));
        $response->assertHeader('Referrer-Policy', 'no-referrer');

        $this->get('/account/security')->assertOk()->assertDontSee('data-security-overview-copy=', false);
    }

    public function test_pilot_preserves_recent_identity_confirmation_and_does_not_export_secrets(): void
    {
        $this->bootDeployment('hybrid', 'true', 'true');
        $secret = 'AUTHENTICATOR-FIXTURE';
        $code = 'RECOVERY-FIXTURE';

        $this->actingAs(User::factory()->make([
            'two_factor_confirmed_at' => now(),
            'two_factor_secret' => encrypt($secret),
            'two_factor_recovery_codes' => encrypt(json_encode([$code], JSON_THROW_ON_ERROR)),
        ]));

        $this->get('/account/security/pilot')->assertRedirectToRoute('password.confirm');

        $this->withSession(['auth.password_confirmed_at' => time()])
            ->get('/account/security/pilot')->assertOk()
            ->assertSee('data-security-overview-status="security-status-authenticator-fallback"', false)
            ->assertSee(route('account.security.totp.disable.confirm'))
            ->assertSee(route('account.security.recovery'))
            ->assertDontSee($secret)
            ->assertDontSee($code);
    }

    /** @return array<string, array{string, string, bool}> */
    public static function deployments(): array
    {
        return [
            'hybrid off' => ['hybrid', 'false', false],
            'hybrid on' => ['hybrid', 'true', true],
            'internal on' => ['internal', 'true', true],
            'public on' => ['public', 'true', false],
        ];
    }

    private function bootDeployment(string $mode, string $flag, string $totp = 'false'): void
    {
        $previous = $_ENV;
        $_ENV = [
            ...$_ENV,
            'APP_MODE' => $mode,
            'APP_SECURITY_OVERVIEW_PILOT' => $flag,
            'AUTH_TWO_FACTOR' => $totp,
            'AUTH_PASSKEYS' => 'false',
            'AUTH_EMAIL_VERIFICATION' => 'false',
            'AUTH_PASSWORD_CONFIRMATION' => 'true',
            'AUTH_PASSWORD_UPDATE' => 'true',
        ];

        try {
            $this->refreshApplication();
            $this->withoutVite();
        } finally {
            $_ENV = $previous;
        }
    }
}
