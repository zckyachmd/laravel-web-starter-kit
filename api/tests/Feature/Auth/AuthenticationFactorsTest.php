<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Fortify\Actions\EnableTwoFactorAuthentication;
use Laravel\Fortify\Fortify;
use PragmaRX\Google2FA\Google2FA;
use Tests\TestCase;

class AuthenticationFactorsTest extends TestCase
{
    use RefreshDatabase;

    private const PASSWORD = 'native factor fixture password';

    public function createApplication()
    {
        $previous = $_ENV;
        $_ENV = [...$_ENV, 'AUTH_TWO_FACTOR' => 'true', 'AUTH_PASSKEYS' => 'true', 'AUTH_EMAIL_VERIFICATION' => 'false'];

        try {
            return parent::createApplication();
        } finally {
            $_ENV = $previous;
        }
    }

    public function test_passkey_sign_in_workspace_toggle_only_switches_presentation(): void
    {
        foreach ([true, false] as $react) {
            config(['app.react_workspace' => $react]);

            $response = $this->get('/login/passkey?lang=id')->assertOk()
                ->assertSee('data-passkey-form', false)
                ->assertSee('data-passkey-login-error hidden', false)
                ->assertSee('name="_token"', false)
                ->assertSee(route('passkey.login-options'))
                ->assertSee(route('passkey.login'))
                ->assertSee(__('auth-screens.passkey.use_password', [], 'id'));

            if ($react) {
                $response->assertSee('data-auth-passkey-sign-in hidden', false)
                    ->assertSee('data-auth-passkey-navigation hidden', false)
                    ->assertSee('data-auth-passkey-navigation-fallback', false);
                preg_match('~<script type="application/json" id="passkey-sign-in-data">(.+?)</script>~s', (string) $response->getContent(), $matches);
                $this->assertArrayHasKey(1, $matches);
                $this->assertSame([
                    'label' => __('auth-screens.passkey.continue', [], 'id'),
                    'password' => [
                        'path' => route('login', absolute: false),
                        'label' => __('auth-screens.passkey.use_password', [], 'id'),
                    ],
                ], json_decode($matches[1], true, flags: JSON_THROW_ON_ERROR));
            } else {
                $response->assertDontSee('data-auth-passkey-sign-in', false)->assertDontSee('passkey-sign-in-data')
                    ->assertDontSee('data-auth-passkey-navigation', false);
            }
        }
    }

    public function test_real_login_links_to_passkeys_and_management_requires_recent_password_confirmation(): void
    {
        $this->get('/login')->assertOk()
            ->assertSee(route('login.passkey'))
            ->assertDontSee('data-passkey-form', false)
            ->assertDontSee('/__dev/auth');
        $this->get('/login/passkey?lang=id')->assertOk()
            ->assertSee(__('auth-screens.passkey.title', [], 'id'))
            ->assertSee(__('auth-screens.passkey.use_password', [], 'id'))
            ->assertSee('data-passkey-form', false)
            ->assertSee(route('passkey.login-options'))
            ->assertSee(route('passkey.login'));
        $this->get('/login/passkey?lang=en')->assertOk()->assertSee(__('auth-screens.passkey.continue', [], 'en'));
        $this->get('/two-factor-challenge')->assertRedirect('/login');
        $this->get('/account/security')->assertRedirect('/login');

        $user = User::factory()->create(['password' => self::PASSWORD]);
        $this->post('/login', ['login' => $user->email, 'password' => self::PASSWORD])->assertRedirect('/account/security');
        $this->get('/account/preferences')->assertOk()->assertSee(route('account.security'));
        $this->get('/account/security')->assertRedirect('/user/confirm-password');
        $this->post('/user/confirm-password', ['password' => self::PASSWORD])->assertRedirect('/account/security');
        $this->get('/account/security')->assertOk()->assertSee(__('account-security.passkeys.add'))->assertSee(__('account-security.authenticator.enable'))
            ->assertSee(route('account.security.passkeys.create'))->assertDontSee('data-passkey-form', false);
        $this->get(route('account.security.passkeys.create'))->assertOk()
            ->assertSee('data-account-passkey-wizard', false)
            ->assertSee('data-passkey-form', false)
            ->assertSee(route('passkey.registration-options'))
            ->assertSee(route('passkey.store'));
    }

    public function test_identity_confirmation_offers_only_the_accounts_passkeys_on_an_allowed_origin(): void
    {
        config(['passkeys.allowed_origins' => ['http://localhost']]);

        $account = User::factory()->create();
        $account->preferences()->create(['locale' => 'id']);
        $other = User::factory()->create();
        $other->passkeys()->create(['name' => 'Other account', 'credential_id' => 'b3RoZXI', 'credential' => []]);

        $this->getJson(route('passkey.confirm-options'))->assertUnauthorized();

        $confirmation = route('password.confirm', absolute: false);
        $this->actingAs($account)->get('http://localhost'.$confirmation)->assertOk()
            ->assertSee('Verifikasi identitas')
            ->assertDontSee('data-passkey-confirmation', false);

        $account->passkeys()->create(['name' => 'Personal device', 'credential_id' => 'b3du', 'credential' => []]);
        $this->get('http://localhost'.$confirmation)->assertOk()
            ->assertSee('Gunakan passkey')
            ->assertSee('data-mode="confirm"', false)
            ->assertSee(route('passkey.confirm-options'))
            ->assertSee(route('password.confirm.store'));
        $this->get('http://localhost:8277'.$confirmation)->assertOk()
            ->assertDontSee('data-passkey-confirmation', false)
            ->assertSee(route('password.confirm.store'));

        $this->getJson('http://localhost'.route('passkey.confirm-options', absolute: false))
            ->assertOk()
            ->assertJsonPath('options.userVerification', 'required')
            ->assertJsonCount(1, 'options.allowCredentials')
            ->assertJsonPath('options.allowCredentials.0.id', 'b3du');
    }

    public function test_web_factor_removals_require_confirmation_and_return_with_success_feedback(): void
    {
        $account = User::factory()->create(['password' => self::PASSWORD]);
        app(EnableTwoFactorAuthentication::class)($account);
        $account->forceFill(['two_factor_confirmed_at' => now()])->save();
        $key = $account->passkeys()->create(['name' => 'Personal test key', 'credential_id' => 'local-test-key', 'credential' => []]);
        $foreign = User::factory()->create()->passkeys()->create(['name' => 'Other test key', 'credential_id' => 'other-test-key', 'credential' => []]);

        $this->actingAs($account)->get(route('account.security.totp.disable.confirm'))
            ->assertRedirect(route('password.confirm'));
        $this->withSession(['auth.password_confirmed_at' => time()])
            ->get(route('account.security.totp.disable.confirm'))->assertOk()
            ->assertSee('data-overlay-prevent-backdrop-dismiss', false);
        $this->get(route('account.security.passkeys.remove.confirm', $foreign))->assertNotFound();
        $this->get(route('account.security.passkeys.remove.confirm', $key))->assertOk()
            ->assertSee('Personal test key')
            ->assertSee('data-overlay-prevent-backdrop-dismiss', false);
        $confirmRemoval = route('account.security.passkeys.remove.confirm', $key);
        $this->from($confirmRemoval)->delete(route('passkey.destroy', $key))
            ->assertRedirect($confirmRemoval)->assertSessionHasErrors('confirmed');
        $this->assertModelExists($key);
        $this->delete(route('passkey.destroy', $key), ['confirmed' => '1'])
            ->assertStatus(303)->assertRedirectToRoute('account.security')->assertSessionHas('status', 'passkey-deleted');
        $this->assertModelMissing($key);
        $this->assertModelExists($foreign);

        $confirmDisable = route('account.security.totp.disable.confirm');
        $this->from($confirmDisable)->delete(route('two-factor.disable'))
            ->assertRedirect($confirmDisable)->assertSessionHasErrors('confirmed');
        $this->assertNotNull($account->fresh()->two_factor_confirmed_at);
        $this->delete(route('two-factor.disable'), ['confirmed' => '1'])
            ->assertStatus(303)->assertRedirectToRoute('account.security')->assertSessionHas('status', 'two-factor-authentication-disabled');
        $this->assertNull($account->fresh()->two_factor_confirmed_at);
        $this->assertNull($account->fresh()->two_factor_recovery_codes);
    }

    public function test_active_recovery_requires_a_deliberate_reveal_and_rotation_invalidates_the_old_set(): void
    {
        $password = self::PASSWORD;
        $account = User::factory()->create(['password' => $password]);
        $generate = app(EnableTwoFactorAuthentication::class);
        $generate($account);
        $original = $account->fresh()->recoveryCodes();

        $hub = route('account.security');
        $dialog = route('account.security.recovery');
        $reveal = route('account.security.recovery.reveal');
        $confirm = route('account.security.recovery.confirm');
        $replace = route('account.security.recovery.replace');
        $this->post($reveal)->assertRedirectToRoute('login');
        $this->actingAs($account)->get($dialog)->assertRedirectToRoute('password.confirm');

        $this->withSession(['auth.password_confirmed_at' => time()])->get($dialog)->assertNotFound();
        $account->forceFill(['two_factor_confirmed_at' => now()])->save();
        $this->get($hub)->assertOk()->assertDontSee($original[0]);
        $this->get($dialog)->assertOk()->assertDontSee($original[0]);
        $this->post($reveal)->assertStatus(303)->assertRedirect($dialog);
        $revealed = $this->get($dialog)->assertOk()->assertSee('data-recovery-values', false)->assertSee($original[0]);
        $this->assertStringContainsString('no-store', (string) $revealed->headers->get('Cache-Control'));
        $this->get($dialog)->assertOk()->assertDontSee($original[0]);
        $this->get($confirm)->assertOk()->assertDontSee($original[0]);
        $this->assertSame($original, $account->fresh()->recoveryCodes());

        $this->from($confirm)->post($replace)->assertRedirect($confirm)->assertSessionHasErrors('confirmed');
        $this->assertSame($original, $account->fresh()->recoveryCodes());
        $this->post($replace, ['confirmed' => '1'])->assertStatus(303)->assertRedirect($dialog);
        $new = $account->fresh()->recoveryCodes();
        $this->assertCount(8, $new);
        $this->assertSame([], array_values(array_intersect($original, $new)));
        $this->get($dialog)->assertOk()->assertSee($new[0])->assertDontSee($original[0]);
        $this->get($hub)->assertOk()->assertDontSee($new[0]);
    }

    public function test_passkey_owner_can_rename_only_the_display_name_after_confirming_password(): void
    {
        $owner = User::factory()->create();
        $another = User::factory()->create();
        $passkey = $owner->passkeys()->create([
            'name' => 'Old name',
            'credential_id' => 'Zml4dHVyZQ',
            'credential' => ['fixture' => true],
        ]);
        $url = route('account.security.passkeys.update', $passkey);

        $this->patch($url, ['name' => 'New name'])->assertRedirect('/login');
        $this->actingAs($another)->withSession(['auth.password_confirmed_at' => time()])
            ->patch($url, ['name' => 'New name'])->assertNotFound();
        $this->actingAs($owner)->withSession(['auth.password_confirmed_at' => 0])
            ->patch($url, ['name' => 'New name'])->assertRedirect('/user/confirm-password');
        $this->withSession(['auth.password_confirmed_at' => time()])
            ->from('/account/security')->patch($url, ['name' => str_repeat('x', 101)])
            ->assertRedirect('/account/security')
            ->assertSessionHasErrorsIn('renamePasskey'.$passkey->getKey(), ['name']);
        $this->assertSame('Old name', $passkey->fresh()->name);

        $this->patch($url, ['name' => '  New name  '])->assertStatus(303)
            ->assertRedirect('/account/security')->assertSessionHas('status', 'passkey-renamed');
        $passkey->refresh();

        $this->assertSame('New name', $passkey->name);
        $this->assertSame('Zml4dHVyZQ', $passkey->credential_id);
        $this->assertSame(['fixture' => true], $passkey->credential);
        $this->get('/account/security')->assertOk()->assertSee('New name');
    }

    public function test_recovery_code_is_accepted_once_on_the_live_challenge(): void
    {
        $user = $this->withAuthenticator();
        $unused = $user->recoveryCodes()[0];

        $this->post('/login', ['login' => $user->email, 'password' => self::PASSWORD])->assertRedirect('/two-factor-challenge');
        $this->assertGuest();
        $this->get('/two-factor-challenge')->assertOk()->assertSee('autocomplete="one-time-code"', false);
        $this->get('/two-factor-challenge?method=recovery')->assertOk()->assertSee('name="recovery_code"', false);
        $this->from('/two-factor-challenge?method=recovery')->post('/two-factor-challenge', ['recovery_code' => $unused])->assertRedirect('/dashboard');
        $this->assertAuthenticatedAs($user);
        $this->assertNotContains($unused, $user->fresh()->recoveryCodes());

        $this->post('/logout')->assertRedirect();
        $this->post('/login', ['login' => $user->email, 'password' => self::PASSWORD])->assertRedirect('/two-factor-challenge');
        $this->from('/two-factor-challenge?method=recovery')->post('/two-factor-challenge', ['recovery_code' => $unused])
            ->assertRedirect(route('two-factor.login', ['method' => 'recovery']))
            ->assertSessionHasErrors(['recovery_code' => __('auth.challenge.recovery_invalid')])
            ->assertSessionMissing('_old_input.recovery_code');
        $this->assertGuest();
    }

    public function test_authenticator_code_is_accepted_after_the_password_step(): void
    {
        $user = $this->withAuthenticator();
        $this->post('/login', ['login' => $user->email, 'password' => self::PASSWORD])->assertRedirect('/two-factor-challenge');

        $secret = Fortify::currentEncrypter()->decrypt($user->two_factor_secret);
        $code = app(Google2FA::class)->getCurrentOtp($secret);
        $this->post('/two-factor-challenge', ['code' => $code])->assertRedirect('/dashboard');

        $this->assertAuthenticatedAs($user);
    }

    public function test_challenge_keeps_native_fields_and_cancel_with_or_without_react(): void
    {
        $user = $this->withAuthenticator();
        config(['app.react_workspace' => true]);
        $this->post('/login', ['login' => $user->email, 'password' => self::PASSWORD])->assertRedirect('/two-factor-challenge');
        $challenge = $this->get('/two-factor-challenge?lang=id')->assertOk()
            ->assertHeader('Cache-Control', 'no-store, private')
            ->assertSee('data-auth-challenge-controls', false)
            ->assertSee('data-auth-challenge-fallback', false)
            ->assertSee('name="_token"', false)
            ->assertSee('name="code"', false)
            ->assertSee(route('two-factor.cancel'));

        $recovery = $this->get('/two-factor-challenge?method=recovery')->assertOk();
        foreach ([[$challenge, 'code', 'two-factor'], [$recovery, 'recovery_code', 'recovery-code']] as [$response, $field, $screen]) {
            $this->assertChallengeCancelForm($response->getContent());
            preg_match('~<script type="application/json" id="auth-challenge-data">(.+?)</script>~s', (string) $response->getContent(), $matches);
            $this->assertArrayHasKey(1, $matches);
            $this->assertSame([
                'name' => $field,
                'label' => __('auth-screens.fields.'.$field, [], 'id'),
                'hint' => __('auth-screens.hints.'.$field, [], 'id'),
                'error' => null,
                'submit' => __('auth-screens.screens.'.$screen.'.action', [], 'id'),
                'action' => route('two-factor.login.store'),
                'csrf' => session()->token(),
                'status' => null,
                'errors' => [],
                'errorHeading' => __('auth-screens.messages.form_error', [], 'id'),
                'navigation' => [
                    'url' => route('two-factor.login', $field === 'code' ? ['method' => 'recovery'] : []),
                    'label' => __('auth-screens.links.'.($field === 'code' ? 'recovery' : 'authenticator'), [], 'id'),
                    'ariaLabel' => __('auth-screens.links.verification_navigation', [], 'id'),
                ],
            ], json_decode($matches[1], true, flags: JSON_THROW_ON_ERROR));
        }

        $this->from('/two-factor-challenge')->post('/two-factor-challenge', ['code' => '11111'])
            ->assertRedirect('/two-factor-challenge')
            ->assertSessionHasErrors(['code' => __('auth.challenge.code_format', [], 'id')])
            ->assertSessionMissing('_old_input.code');

        config(['app.react_workspace' => false]);
        foreach (['' => 'code', '?method=recovery' => 'recovery_code'] as $query => $field) {
            $response = $this->get('/two-factor-challenge'.$query)->assertOk()
                ->assertSee('name="'.$field.'"', false)
                ->assertDontSee('data-auth-challenge-controls', false)
                ->assertDontSee('auth-challenge-data');
            $this->assertChallengeCancelForm($response->getContent());
        }

        $this->post(route('two-factor.cancel'))->assertRedirect(route('login'));
        $this->get('/two-factor-challenge')->assertRedirect(route('login'));
        $this->assertGuest();
    }

    private function assertChallengeCancelForm(string $html): void
    {
        $action = 'action="'.route('two-factor.cancel').'"';
        $this->assertSame(1, substr_count($html, $action));
        $this->assertStringContainsString('<form method="post" '.$action.' data-auth-challenge-back>', $html);
    }

    public function test_pending_challenge_cannot_outlive_account_credentials(): void
    {
        $user = $this->withAuthenticator();
        $this->post('/login', ['login' => $user->email, 'password' => self::PASSWORD])->assertRedirect('/two-factor-challenge');
        $user->forceFill(['auth_version' => 1])->save();

        $this->post('/two-factor-challenge', ['recovery_code' => $user->recoveryCodes()[0]])->assertRedirect('/login');
        $this->assertGuest();
    }

    private function withAuthenticator(): User
    {
        $user = User::factory()->create(['password' => self::PASSWORD]);
        $encrypter = Fortify::currentEncrypter();
        $user->forceFill([
            'two_factor_secret' => $encrypter->encrypt(app(Google2FA::class)->generateSecretKey()),
            'two_factor_recovery_codes' => $encrypter->encrypt(json_encode(['synthetic-recovery-code'])),
            'two_factor_confirmed_at' => now(),
        ])->save();

        return $user;
    }
}
