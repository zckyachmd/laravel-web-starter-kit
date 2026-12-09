<?php

namespace Tests\Feature\Auth;

use App\Models\PendingAuthenticatorEnrollment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Fortify\Fortify;
use PragmaRX\Google2FA\Google2FA;
use Tests\TestCase;

class AuthenticatorEnrollmentTest extends TestCase
{
    use RefreshDatabase;

    public function createApplication()
    {
        $previous = $_ENV;
        $_ENV = [...$_ENV, 'AUTH_TWO_FACTOR' => 'true', 'AUTH_EMAIL_VERIFICATION' => 'false'];

        try {
            return parent::createApplication();
        } finally {
            $_ENV = $previous;
        }
    }

    public function test_verification_does_not_activate_until_recovery_storage_is_acknowledged(): void
    {
        $owner = User::factory()->create();
        $start = route('account.security.totp.begin');
        $setup = route('account.security.totp.setup');
        $verify = route('account.security.totp.verify');
        $activate = route('account.security.totp.activate');
        $this->post($start)->assertRedirectToRoute('login');
        $this->actingAs($owner)->post($start)->assertRedirectToRoute('password.confirm');

        $this->withSession(['auth.password_confirmed_at' => time()])->post($start)->assertStatus(303);
        $this->retainEnrollmentSession();
        $pending = PendingAuthenticatorEnrollment::query()->firstOrFail();
        $secret = Fortify::currentEncrypter()->decrypt($pending->encrypted_secret);
        $otp = app(Google2FA::class)->getCurrentOtp($secret);
        $oldRememberToken = $owner->getRememberToken();

        $this->get(route('account.security'))->assertOk()->assertDontSee($secret);
        $this->get($setup)->assertOk()->assertSee($secret)->assertSee('data-recovery-copy', false)
            ->assertSee('data-authenticator-stage="app"', false);
        $this->get($setup.'?step=code')->assertOk()->assertDontSee($secret);
        $this->get($setup.'?step=recovery')->assertOk()->assertSee('data-authenticator-stage="app"', false)
            ->assertDontSee('data-recovery-download-started', false);
        $this->postJson(route('two-factor.enable'))->assertStatus(409);
        $this->postJson(route('two-factor.confirm'), ['code' => $otp])->assertStatus(409);
        $this->postJson($activate, ['setup' => $pending->nonce, 'stored' => '1'])->assertStatus(409);
        $this->assertNull($owner->fresh()->two_factor_secret);
        $this->assertNull($owner->fresh()->two_factor_confirmed_at);

        $this->post($verify, ['setup' => $pending->nonce, 'code' => $otp])->assertStatus(303);
        $this->assertNotNull($pending->fresh()->verified_at);
        $this->assertNull($owner->fresh()->two_factor_confirmed_at);
        $this->assertNull($owner->fresh()->two_factor_recovery_codes);
        $this->get($setup.'?step=recovery')->assertOk()->assertSee('data-recovery-values', false)
            ->assertSee('data-recovery-download-started', false)->assertDontSee($secret);

        $this->postJson($activate, ['setup' => $pending->nonce])->assertUnprocessable()->assertJsonValidationErrors('stored');

        $recovery = $setup.'?step=recovery';
        $this->from($recovery)->post($activate, ['setup' => $pending->nonce])
            ->assertRedirect($recovery)->assertSessionHasErrors('stored');
        $error = $this->app['session.store']->get('errors')->first('stored');
        $response = $this->get($recovery)->assertOk()
            ->assertSee('aria-describedby="account-authenticator-stored-error"', false)
            ->assertSee('id="account-authenticator-stored-error" class="ui-field-error"', false);
        $this->assertSame(1, substr_count($response->getContent(), e($error)));
        $this->assertNull($owner->fresh()->two_factor_confirmed_at);
        $this->post($activate, ['setup' => $pending->nonce, 'stored' => '1'])->assertStatus(303)->assertRedirectToRoute('account.security');
        $fresh = $owner->fresh();
        $this->assertNotNull($fresh->two_factor_confirmed_at);
        $this->assertSame($secret, Fortify::currentEncrypter()->decrypt($fresh->two_factor_secret));
        $this->assertCount(8, $fresh->recoveryCodes());
        $this->getJson(route('two-factor.recovery-codes'))->assertStatus(409);
        $this->postJson(route('two-factor.regenerate-recovery-codes'))->assertStatus(409);
        $this->assertSame($fresh->recoveryCodes(), $owner->fresh()->recoveryCodes());
        $this->assertNotSame($oldRememberToken, $fresh->getRememberToken());
        $this->assertDatabaseCount('pending_authenticator_enrollments', 0);
        $this->assertAuthenticatedAs($owner);
    }

    public function test_another_account_cannot_access_or_activate_a_pending_setup(): void
    {
        $owner = User::factory()->create();
        $another = User::factory()->create();
        $this->actingAs($owner)->withSession(['auth.password_confirmed_at' => time()])
            ->post(route('account.security.totp.begin'))->assertStatus(303);
        $this->retainEnrollmentSession();
        $pending = PendingAuthenticatorEnrollment::query()->firstOrFail();
        $this->actingAs($another)->get(route('account.security.totp.setup', ['step' => 'manual']))
            ->assertRedirectToRoute('account.security');
        $this->postJson(route('account.security.totp.activate'), ['setup' => $pending->nonce, 'stored' => '1'])->assertStatus(409);
        $this->assertNull($owner->fresh()->two_factor_confirmed_at);
        $this->assertNull($another->fresh()->two_factor_confirmed_at);
    }

    public function test_cancellation_and_expiry_never_activate_or_render_a_staged_secret(): void
    {
        $owner = User::factory()->create();
        $this->actingAs($owner)->withSession(['auth.password_confirmed_at' => time()]);
        $this->post(route('account.security.totp.begin'))->assertStatus(303);
        $this->retainEnrollmentSession();
        $pending = PendingAuthenticatorEnrollment::query()->firstOrFail();
        $this->post(route('account.security.totp.cancel'), ['setup' => $pending->nonce])->assertStatus(303);
        $this->assertDatabaseCount('pending_authenticator_enrollments', 0);
        $this->assertNull($owner->fresh()->two_factor_secret);

        $this->post(route('account.security.totp.begin'))->assertStatus(303);
        $pending = PendingAuthenticatorEnrollment::query()->firstOrFail();
        $pending->expires_at = now()->subSecond();
        $pending->save();
        $this->get(route('account.security.totp.setup', ['step' => 'manual']))->assertRedirectToRoute('account.security');
        $this->postJson(route('account.security.totp.activate'), ['setup' => $pending->nonce, 'stored' => '1'])->assertStatus(409);
        $this->assertNull($owner->fresh()->two_factor_confirmed_at);
    }

    private function retainEnrollmentSession(): void
    {
        // The HTTP test client does not carry session cookies into its next request.
        $session = app('session.store');
        $this->withCookie($session->getName(), $session->getId())->withCredentials();
    }
}
