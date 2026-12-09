<?php

namespace Tests\Feature\Auth;

use App\Models\PendingAuthenticatorEnrollment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Fortify\Fortify;
use PragmaRX\Google2FA\Google2FA;
use Tests\TestCase;

class AuthenticatorEnrollmentApiTest extends TestCase
{
    use RefreshDatabase;

    private const API = '/api/v1/account/security/authenticator/';

    public function createApplication()
    {
        $previous = $_ENV;
        $_ENV = [...$_ENV, 'APP_REACT_WORKSPACE' => 'true', 'AUTH_TWO_FACTOR' => 'true', 'AUTH_EMAIL_VERIFICATION' => 'false'];

        try {
            return parent::createApplication();
        } finally {
            $_ENV = $previous;
        }
    }

    public function test_react_setup_discloses_only_the_current_step_and_requires_explicit_acknowledgement(): void
    {
        $owner = User::factory()->create();
        $this->post(self::API.'state')->assertUnauthorized();
        $this->actingAs($owner)->post(self::API.'state')->assertStatus(423);
        $pending = $this->start();
        $secret = Fortify::currentEncrypter()->decrypt($pending->encrypted_secret);
        $otp = app(Google2FA::class)->getCurrentOtp($secret);
        $payload = ['setup' => $pending->nonce];

        $shell = $this->withoutVite()->get(route('account.security.totp.setup'));
        $shell->assertOk()->assertSee('data-security-authenticator-setup', false)->assertDontSee($secret);
        $this->assertStringContainsString('no-store', $shell->headers->get('Cache-Control'));

        $pairing = $this->postJson(self::API.'state');
        $pairing->assertOk()->assertJsonPath('data.step', 'app')->assertJsonPath('data.secret', $secret)
            ->assertJsonMissingPath('data.codes')->assertJsonStructure(['data' => ['qr', 'setup', 'expires_in']]);
        $this->assertStringContainsString('no-store', $pairing->headers->get('Cache-Control'));

        $this->postJson(self::API.'state', ['step' => 'code'])->assertOk()
            ->assertJsonPath('data.step', 'code')->assertJsonMissingPath('data.secret')->assertJsonMissingPath('data.qr')
            ->assertJsonMissingPath('data.codes');
        $this->postJson(self::API.'state', ['step' => 'recovery'])->assertOk()->assertJsonPath('data.step', 'code')
            ->assertJsonMissingPath('data.codes')->assertJsonMissingPath('data.secret');

        $this->postJson(self::API.'activate', [...$payload, 'stored' => true])->assertConflict();
        $this->postJson(self::API.'verify', [...$payload, 'code' => '12345'])->assertUnprocessable()
            ->assertJsonValidationErrors('code')->assertSessionMissing('_old_input.code');
        $this->postJson(self::API.'verify', [...$payload, 'code' => $otp])->assertNoContent();
        $recovery = $this->postJson(self::API.'state', ['step' => 'app']);
        $recovery->assertOk()->assertJsonPath('data.step', 'recovery')->assertJsonCount(8, 'data.codes')
            ->assertJsonMissingPath('data.secret')->assertJsonMissingPath('data.qr');
        $this->assertNull($owner->fresh()->two_factor_secret);
        $this->assertNull($owner->fresh()->two_factor_recovery_codes);
        $this->assertNull($owner->fresh()->two_factor_confirmed_at);

        $this->postJson(self::API.'activate', $payload)->assertUnprocessable()->assertJsonValidationErrors('stored');
        $this->postJson(self::API.'activate', [...$payload, 'stored' => '1'])->assertUnprocessable()->assertJsonValidationErrors('stored');
        $this->postJson(self::API.'activate', [...$payload, 'stored' => true])->assertNoContent()
            ->assertSessionHas('status', 'two-factor-authentication-confirmed');
        $this->assertSame($recovery->json('data.codes'), $owner->fresh()->recoveryCodes());
        $this->assertNotNull($owner->fresh()->two_factor_confirmed_at);
        $this->assertDatabaseCount('pending_authenticator_enrollments', 0);
        $this->postJson(self::API.'state')->assertNotFound();
    }

    public function test_setup_is_bound_to_its_session_and_cancel_or_expiry_prevents_activation(): void
    {
        $owner = User::factory()->create();
        $this->actingAs($owner);
        $pending = $this->start();
        $this->actingAs(User::factory()->create())->postJson(self::API.'state')->assertNotFound();
        $this->actingAs($owner)->postJson(self::API.'cancel', ['setup' => $pending->nonce])->assertNoContent();
        $this->assertDatabaseCount('pending_authenticator_enrollments', 0);

        $pending = $this->start();
        $sessionHash = $pending->session_hash;
        $pending->forceFill(['session_hash' => str_repeat('a', 64)])->save();
        $this->postJson(self::API.'state')->assertNotFound();
        $this->postJson(self::API.'activate', ['setup' => $pending->nonce, 'stored' => true])->assertConflict();
        $pending->forceFill(['session_hash' => $sessionHash, 'expires_at' => now()->subSecond()])->save();
        $this->postJson(self::API.'state')->assertNotFound();
        $this->assertNull($owner->fresh()->two_factor_confirmed_at);
    }

    public function test_react_and_native_verification_share_the_same_attempt_limit(): void
    {
        $this->actingAs(User::factory()->create());
        $pending = $this->start();
        $invalid = ['setup' => $pending->nonce, 'code' => '12345'];
        for ($attempt = 0; $attempt < 6; $attempt++) {
            $this->postJson(self::API.'verify', $invalid)->assertUnprocessable();
        }
        $this->postJson(route('account.security.totp.verify'), $invalid)->assertTooManyRequests();
    }

    private function start(): PendingAuthenticatorEnrollment
    {
        $this->withSession(['auth.password_confirmed_at' => time()])
            ->post(route('account.security.totp.begin'))->assertStatus(303);
        $session = app('session.store');
        $this->withCookie($session->getName(), $session->getId())->withCredentials();

        return PendingAuthenticatorEnrollment::query()->firstOrFail();
    }
}
