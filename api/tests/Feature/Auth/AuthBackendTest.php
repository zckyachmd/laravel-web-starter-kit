<?php

namespace Tests\Feature\Auth;

use App\Actions\Auth\AccountAccess;
use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class AuthBackendTest extends TestCase
{
    use RefreshDatabase;

    private const PASSWORD = 'starter fixture passphrase';

    public function test_password_login_uses_a_normalized_identity_and_rotates_the_session(): void
    {
        $user = User::factory()->create(['username' => 'starter-user', 'password' => self::PASSWORD]);
        $guard = Auth::guard('web');
        $rememberCookie = $guard->getRecallerName();
        $session = $this->app['session.store'];
        $previousId = $session->getId();

        $response = $this->withSession(['url.intended' => 'https://example.invalid/outside'])
            ->post('/login', ['login' => '  STARTER-USER ', 'password' => self::PASSWORD, 'remember' => true]);

        $response->assertRedirect('/dashboard')->assertCookie($rememberCookie)->assertSessionHas('auth.version', 0);
        $this->assertAuthenticatedAs($user);
        $this->assertNotSame($previousId, $session->getId());
        $this->assertNotNull($user->fresh()->last_login_at);

        $this->post('/logout')->assertRedirect('/');
        Auth::forgetGuards();

        $this->post('/login', ['login' => strtoupper($user->email), 'password' => self::PASSWORD])
            ->assertRedirect('/dashboard')->assertCookieMissing($rememberCookie);
        $this->assertAuthenticatedAs($user);
    }

    public function test_inactive_and_unknown_accounts_have_the_same_failure_and_normalized_rate_limit(): void
    {
        $user = User::factory()->create(['username' => 'dormant', 'password' => self::PASSWORD, 'is_active' => false]);

        $this->postJson('/login', ['login' => $user->username, 'password' => self::PASSWORD])
            ->assertUnprocessable()->assertJsonPath('errors.login.0', __('auth.failed'));

        $this->postJson('/login', ['login' => 'unknown-user', 'password' => self::PASSWORD])
            ->assertUnprocessable()->assertJsonPath('errors.login.0', __('auth.failed'));

        for ($attempt = 0; $attempt < 4; $attempt++) {
            $this->postJson('/login', ['login' => ' DORMANT ', 'password' => self::PASSWORD])->assertUnprocessable();
        }

        $this->postJson('/login', ['login' => 'dormant', 'password' => self::PASSWORD])->assertTooManyRequests();
        $this->assertGuest();
    }

    public function test_disable_and_reenable_reject_existing_sessions_cookies_and_reset_tokens(): void
    {
        $user = User::factory()->create(['password' => self::PASSWORD]);
        config(['session.driver' => 'database']);
        $guard = Auth::guard('web');
        $authKey = $guard->getName();
        $cookieName = $guard->getRecallerName();
        $response = $this->post('/login', ['login' => $user->email, 'password' => self::PASSWORD, 'remember' => true]);
        $this->assertDatabaseHas('sessions', ['id' => $this->app['session.store']->getId(), 'user_id' => $user->id]);
        $cookie = $response->getCookie($cookieName)->getValue();
        $this->app['session.store']->flush();
        Auth::forgetGuards();
        $this->withCredentials()->withCookie($cookieName, $cookie)->getJson('/user/confirmed-password-status')->assertOk();
        $this->assertAuthenticatedAs($user);
        $token = Password::broker('users')->createToken($user);
        $session = [$authKey => $user->getKey(), 'auth.version' => 0];

        app(AccountAccess::class)->setActive($user, false);
        Auth::forgetGuards();
        $this->withSession($session)->get('/account')->assertRedirect('/login');
        $this->assertGuest();

        app(AccountAccess::class)->setActive($user, true);
        Auth::forgetGuards();
        $this->withSession($session)->get('/account')->assertRedirect('/login');
        Auth::forgetGuards();
        $this->withCookie($cookieName, $cookie)->get('/account')->assertRedirect('/login');
        $this->assertGuest();
        $this->assertFalse(Password::broker('users')->tokenExists($user, $token));
        unset($this->defaultCookies[$cookieName]);
        $this->post('/login', ['login' => $user->email, 'password' => self::PASSWORD])
            ->assertRedirect('/account');
        $this->assertAuthenticatedAs($user);
        $this->get('/account')->assertRedirectToRoute('account.profile.show');
    }

    public function test_reset_link_does_not_disclose_missing_or_disabled_accounts(): void
    {
        Notification::fake();
        $active = User::factory()->create();
        $inactive = User::factory()->create(['is_active' => false]);
        $expected = ['message' => __('auth.reset_link')];

        foreach ([strtoupper($active->email), $inactive->email, 'absent@example.test', $active->email] as $email) {
            $this->postJson('/forgot-password', ['email' => $email])->assertOk()->assertExactJson($expected);
        }

        Notification::assertSentToTimes($active, ResetPassword::class, 1);
        Notification::assertSentTo($active, ResetPassword::class, function (ResetPassword $notification) use ($active): bool {
            $mail = $notification->toMail($active);
            $this->assertStringContainsString('/reset-password/', $mail->actionUrl);
            $this->assertStringContainsString(__('auth.reset_description'), $mail->render()->toHtml());

            return true;
        });
        Notification::assertNotSentTo($inactive, ResetPassword::class);
    }

    public function test_reset_token_is_single_use_and_revokes_previous_access(): void
    {
        $user = User::factory()->create(['password' => self::PASSWORD]);
        $token = Password::broker('users')->createToken($user);
        $oldRememberToken = $user->getRememberToken();
        $input = [
            'email' => strtoupper($user->email),
            'token' => $token,
            'password' => 'updated fixture passphrase',
            'password_confirmation' => 'updated fixture passphrase',
        ];

        $this->postJson('/reset-password', [...$input, 'token' => []])->assertUnprocessable()->assertJsonValidationErrors('token');
        $this->postJson('/reset-password', [...$input, 'password_confirmation' => 'different'])->assertUnprocessable()
            ->assertJsonValidationErrors('password');
        $this->post('/reset-password', $input)->assertRedirect('/login');
        $this->postJson('/reset-password', $input)->assertUnprocessable()->assertJsonValidationErrors('email');

        $user->refresh();
        $this->assertTrue(Hash::check($input['password'], $user->password));
        $this->assertSame(1, $user->auth_version);
        $this->assertNotSame($oldRememberToken, $user->getRememberToken());
    }

    public function test_confirm_and_change_password_preserves_only_the_current_session(): void
    {
        $user = User::factory()->create(['password' => self::PASSWORD]);
        $this->post('/login', ['login' => $user->email, 'password' => self::PASSWORD])->assertRedirect();

        $this->postJson('/user/confirm-password', ['password' => 'wrong'])->assertUnprocessable();
        $this->postJson('/user/confirm-password', ['password' => self::PASSWORD])->assertCreated();
        $this->getJson('/user/confirmed-password-status')->assertExactJson(['confirmed' => true]);
        $this->travel(16)->minutes();
        $this->getJson('/user/confirmed-password-status')->assertExactJson(['confirmed' => false]);
        $this->travelBack();

        $input = ['password' => 'updated fixture passphrase', 'password_confirmation' => 'updated fixture passphrase'];
        $this->putJson('/user/password', [...$input, 'current_password' => 'wrong'])
            ->assertUnprocessable()->assertJsonValidationErrors('current_password');
        $this->putJson('/user/password', [...$input, 'current_password' => self::PASSWORD])
            ->assertOk()->assertSessionHas('auth.version', 1);
        $this->getJson('/user/confirmed-password-status')->assertExactJson(['confirmed' => false]);

        $authKey = Auth::guard('web')->getName();
        Auth::forgetGuards();
        $this->withSession([$authKey => $user->getKey(), 'auth.version' => 0])
            ->getJson('/user/confirmed-password-status')->assertUnauthorized();
    }

    public function test_authenticated_password_screen_submits_to_fortify_and_never_refills_passwords(): void
    {
        $user = User::factory()->create(['password' => self::PASSWORD]);
        $this->get('/account/password')->assertRedirect('/login');
        $this->post('/login', ['login' => $user->email, 'password' => self::PASSWORD])->assertRedirect();

        $this->get('/dashboard')->assertOk()
            ->assertDontSee(route('account.password.edit'))
            ->assertSee(route('account.profile.show'));
        $this->withSession(['auth.password_confirmed_at' => time()])
            ->get('/account/security')->assertOk()->assertSee(route('account.password.edit'));
        $this->get('/account/password')->assertOk()
            ->assertSee(route('user-password.update'))
            ->assertSee('name="_method" value="PUT"', false)
            ->assertSee('name="_token"', false)
            ->assertSee('name="current_password"', false);

        $new = 'new browser fixture passphrase';
        $this->from('/account/password')->put('/user/password', [
            'current_password' => 'incorrect fixture password',
            'password' => $new,
            'password_confirmation' => $new,
        ])->assertRedirect('/account/password')->assertSessionHasErrors('current_password');
        $this->get('/account/password')->assertOk()->assertDontSee($new)->assertDontSee('incorrect fixture password');

        $this->from('/account/password')->put('/user/password', [
            'current_password' => self::PASSWORD,
            'password' => $new,
            'password_confirmation' => $new,
        ])->assertRedirect('/account/password');
        $this->get('/account/password')->assertOk()->assertSee(__('auth-screens.messages.password_updated'));
        $this->assertTrue(Hash::check($new, $user->fresh()->password));
    }

    public function test_live_forms_use_fortify_routes_and_render_recovery_feedback(): void
    {
        $this->get('/login')->assertOk()
            ->assertSee(route('login.store'))
            ->assertSee('name="_token"', false)
            ->assertSee('name="login"', false)
            ->assertSee(route('password.request'))
            ->assertDontSee('/register')
            ->assertDontSee('/__dev/auth');

        $this->from('/forgot-password')->post('/forgot-password', ['email' => 'absent@example.test'])
            ->assertRedirect('/forgot-password');
        $this->get('/forgot-password')->assertOk()->assertSee(__('auth-screens.screens.forgot-sent.title'));
        $user = User::factory()->create(['email' => 'starter@example.test']);
        $token = Password::broker()->createToken($user);
        $this->get(route('password.reset', ['token' => $token, 'email' => $user->email]))->assertOk()
            ->assertSee(route('password.update'))
            ->assertSee('name="token" value="'.$token.'"', false)
            ->assertSee('value="starter@example.test"', false);
    }

    public function test_auth_language_switch_persists_and_does_not_replace_reset_parameters(): void
    {
        $this->get('/login?lang=id')->assertOk()->assertHeader('Content-Language', 'id')
            ->assertSee('Masuk ke akun')
            ->assertSee('data-auth-language', false);
        $this->get('/forgot-password')->assertOk()->assertHeader('Content-Language', 'id');
        $this->get('/forgot-password?lang[]=en')->assertOk()->assertHeader('Content-Language', 'id');

        $this->get('/reset-password/fixture-token?email=starter%40example.test&lang=en')
            ->assertOk()->assertHeader('Content-Language', 'en')
            ->assertSee('fixture-token?email=starter%40example.test&amp;lang=id', false);
        $this->get('/login')->assertOk()->assertHeader('Content-Language', 'en');
    }

    public function test_demo_and_live_language_choices_remain_separate_in_one_session(): void
    {
        $this->get('/login?lang=id')->assertOk()->assertHeader('Content-Language', 'id');
        $this->get('/__dev/auth/login')->assertOk()->assertHeader('Content-Language', 'id');
        $this->get('/__dev/auth/login?lang=en')->assertOk()->assertHeader('Content-Language', 'en');
        $this->get('/login')->assertOk()->assertHeader('Content-Language', 'id');
        $this->get('/__dev/auth/login?lang[]=id')->assertOk()->assertHeader('Content-Language', 'en');
        $this->get('/login?lang=en')->assertOk()->assertHeader('Content-Language', 'en');
        $this->get('/__dev/auth/login?lang=id')->assertOk()->assertHeader('Content-Language', 'id');
        $this->get('/login')->assertOk()->assertHeader('Content-Language', 'en');
    }

    public function test_features_default_and_reject_disabled_endpoints(): void
    {
        $this->get('/register')->assertNotFound();
        $this->post('/register')->assertNotFound();
        $this->get('/email/verify')->assertNotFound();
        $this->post('/email/verification-notification')->assertNotFound();
        $this->post('/two-factor-challenge')->assertNotFound();
        $this->get('/login/passkey')->assertNotFound();
        $this->patch('/account/security/passkeys/1', ['name' => 'New name'])->assertNotFound();
        $this->get('/passkeys/login/options')->assertNotFound();
        $this->post('/passkeys/login')->assertNotFound();
        $this->get('/account/security')->assertRedirectToRoute('login');
        $this->get('/account/security/recovery-codes')->assertNotFound();
        $this->get('/login')->assertOk()->assertDontSee(__('auth-screens.passkey.title'));

        config(['fortify.confirmation' => false]);
        $this->get('/user/confirm-password')->assertNotFound();
        $this->post('/user/confirm-password')->assertNotFound();
        $this->get('/user/confirmed-password-status')->assertNotFound();
    }

    public function test_registration_and_verification_have_separate_eligibility_gates(): void
    {
        Notification::fake();
        $this->enableRegistrationAndVerification();
        $input = [
            'name' => 'Starter Account',
            'username' => ' Starter-Account ',
            'email' => ' STARTER@EXAMPLE.TEST ',
            'password' => self::PASSWORD,
            'password_confirmation' => self::PASSWORD,
        ];
        $this->get('/register')->assertOk()->assertSee(route('register.store'))->assertSee('name="username"', false);
        $this->postJson('/register', [...$input, 'username' => 'invalid@example.test'])
            ->assertUnprocessable()->assertJsonValidationErrors('username');
        $this->post('/register', $input)->assertRedirect('/dashboard');

        $user = User::query()->where('email', 'starter@example.test')->sole();
        $this->assertSame('starter-account', $user->username);
        $this->assertFalse($user->hasVerifiedEmail());
        Notification::assertSentTo($user, VerifyEmail::class);

        $this->get('/account')->assertRedirect('/email/verify');
        $this->get('/dashboard')->assertRedirect('/email/verify');
        $this->get('/email/verify')->assertOk()->assertSee(route('verification.send'));
        $hash = sha1($user->email);
        $this->get('/email/verify/'.$user->id.'/'.$hash)->assertForbidden();
        $this->get(URL::temporarySignedRoute('verification.verify', now()->addMinutes(10), ['id' => $user->id, 'hash' => $hash, 'account' => $user->uuid, 'generation' => $user->auth_version]))
            ->assertRedirect();
        $this->assertTrue($user->fresh()->hasVerifiedEmail());
        $this->get('/account')->assertRedirectToRoute('account.profile.show');
        $this->get('/dashboard')->assertOk();
        $this->get('/user/confirm-password')->assertOk()->assertSee(route('password.confirm.store'));
    }

    public function test_email_change_requires_the_current_password_and_clears_verification(): void
    {
        Notification::fake();
        $this->enableRegistrationAndVerification();
        $user = User::factory()->create(['password' => self::PASSWORD]);
        $this->actingAs($user);
        $token = Password::broker('users')->createToken($user);
        $input = ['name' => $user->name, 'username' => $user->username, 'email' => 'NEW@EXAMPLE.TEST'];

        $this->putJson('/user/profile-information', $input)->assertUnprocessable()->assertJsonValidationErrors('current_password');
        $this->putJson('/user/profile-information', [...$input, 'current_password' => self::PASSWORD])->assertOk();
        $this->assertFalse(Password::broker('users')->tokenExists($user, $token));
        $this->assertSame('new@example.test', $user->email);
        $this->assertFalse($user->hasVerifiedEmail());
        Notification::assertSentTo($user, VerifyEmail::class);
    }

    public function test_reset_and_verification_mail_render_in_english_and_indonesian(): void
    {
        $this->enableRegistrationAndVerification();
        $user = User::factory()->unverified()->create();

        $transport = Mail::mailer('array')->getSymfonyTransport();

        foreach (['en', 'id'] as $locale) {
            app()->setLocale($locale);
            $transport->flush();
            $this->post('/forgot-password', ['email' => $user->email])->assertRedirect();
            Password::broker('users')->deleteToken($user);

            $this->actingAs($user)->post('/email/verification-notification')->assertRedirect();
            Auth::forgetGuards();

            $this->assertCount(2, $transport->messages());
            foreach (['reset', 'verify'] as $index => $kind) {
                $mail = $transport->messages()[$index]->getOriginalMessage();
                $this->assertSame(__('auth.'.$kind.'_subject'), $mail->getSubject());
                $this->assertStringContainsString(__('auth.'.$kind.'_description'), $mail->getHtmlBody());
                $this->assertStringContainsString(__('auth.'.$kind.'_description'), $mail->getTextBody());
            }
        }
    }

    private function enableRegistrationAndVerification(): void
    {
        config(['fortify.features' => [...config('fortify.features'), 'registration', 'email-verification']]);

        require base_path('vendor/laravel/fortify/routes/routes.php');
        Route::middleware('web')->group(base_path('routes/web.php'));
        Route::getRoutes()->refreshNameLookups();
    }
}
