<?php

namespace Tests\Feature\Account;

use App\Models\User;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class SecuritySummaryApiTest extends TestCase
{
    private const ENDPOINT = '/api/v1/account/security';

    #[DataProvider('deployments')]
    public function test_security_summary_follows_mode_and_pilot_flag(string $mode, string $flag, bool $available): void
    {
        $this->bootDeployment($mode, $flag);

        if (! $available) {
            $this->get(self::ENDPOINT)->assertNotFound()->assertExactJson(['code' => 'not_found']);

            return;
        }

        $this->get(self::ENDPOINT)->assertUnauthorized()->assertExactJson(['code' => 'unauthenticated']);
        $response = $this->actingAs(User::factory()->make())->get(self::ENDPOINT)
            ->assertOk()
            ->assertExactJson(['data' => [
                'authenticator_confirmed' => null,
                'passkeys_available' => false,
                'passkeys' => [],
                'device_sessions_available' => false,
                'password_update_available' => true,
            ]]);

        $this->assertTrue($response->headers->hasCacheControlDirective('no-store'));
        $this->assertTrue($response->headers->hasCacheControlDirective('private'));
    }

    public function test_security_summary_requires_recent_confirmation_and_returns_only_status(): void
    {
        $this->bootDeployment('hybrid', 'true', 'true');
        $this->actingAs(User::factory()->make([
            'two_factor_confirmed_at' => now(),
            'two_factor_secret' => encrypt('AUTHENTICATOR-FIXTURE'),
            'two_factor_recovery_codes' => encrypt('RECOVERY-FIXTURE'),
        ]));

        $this->get(self::ENDPOINT)->assertStatus(423);
        $this->withSession(['auth.password_confirmed_at' => now()->subDay()->timestamp])
            ->get(self::ENDPOINT)->assertStatus(423);
        $this->withSession(['auth.password_confirmed_at' => now()->timestamp])
            ->get(self::ENDPOINT)->assertOk()->assertExactJson(['data' => [
                'authenticator_confirmed' => true,
                'passkeys_available' => false,
                'passkeys' => [],
                'device_sessions_available' => false,
                'password_update_available' => true,
            ]]);
    }

    public function test_security_summary_rejects_unverified_accounts_when_required(): void
    {
        $this->bootDeployment('hybrid', 'true', verification: 'true');
        $this->actingAs(User::factory()->unverified()->make())
            ->get(self::ENDPOINT)->assertForbidden()->assertExactJson(['code' => 'forbidden']);
    }

    public function test_security_summary_is_unavailable_without_security_features(): void
    {
        $this->bootDeployment('hybrid', 'true', passwordUpdate: 'false');
        $this->get(self::ENDPOINT)->assertNotFound();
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

    private function bootDeployment(string $mode, string $flag, string $totp = 'false', string $verification = 'false', string $passwordUpdate = 'true'): void
    {
        $previous = $_ENV;
        $_ENV = [
            ...$_ENV,
            'APP_MODE' => $mode,
            'APP_SECURITY_OVERVIEW_PILOT' => $flag,
            'AUTH_TWO_FACTOR' => $totp,
            'AUTH_PASSKEYS' => 'false',
            'AUTH_EMAIL_VERIFICATION' => $verification,
            'AUTH_PASSWORD_CONFIRMATION' => 'true',
            'AUTH_PASSWORD_UPDATE' => $passwordUpdate,
        ];

        try {
            $this->refreshApplication();
            $this->withoutVite();
        } finally {
            $_ENV = $previous;
        }
    }
}
