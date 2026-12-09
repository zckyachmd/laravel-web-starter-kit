<?php

namespace Tests\Feature\Auth;

use App\Actions\Auth\AccountAccess;
use App\Actions\Auth\AccountCredentials;
use App\Actions\Auth\AccountPasswordBroker;
use App\Actions\Auth\AccountPasswordBrokerManager;
use App\Models\User;
use Closure;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Auth\Events\Verified;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Notifications\Events\NotificationSending;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Symfony\Component\Mailer\Exception\TransportException;
use Tests\TestCase;

class AuthConcurrencyTest extends TestCase
{
    use DatabaseMigrations;

    private const PASSWORD = 'original fixture passphrase';

    private const REPLACEMENT = 'replacement fixture passphrase';

    public function createApplication()
    {
        $previous = $_ENV;
        $_ENV = [...$_ENV, 'AUTH_REGISTRATION' => 'true', 'AUTH_EMAIL_VERIFICATION' => 'true'];

        try {
            return parent::createApplication();
        } finally {
            $_ENV = $previous;
        }
    }

    protected function setUp(): void
    {
        parent::setUp();

        config(['database.connections.contender' => config('database.connections.mysql')]);
        $primary = DB::connection('mysql')->selectOne('SELECT CONNECTION_ID() AS id');
        $contender = DB::connection('contender')->selectOne('SELECT CONNECTION_ID() AS id');
        $this->assertNotSame($primary->id, $contender->id);
    }

    public static function credentialChanges(): array
    {
        return [
            'disable and re-enable' => ['status'],
            'password rotation' => ['password'],
            'email reassignment' => ['email'],
        ];
    }

    public function test_unverified_account_can_change_only_appearance_from_the_auth_layout(): void
    {
        $account = User::factory()->unverified()->create();

        $this->actingAs($account)->get(route('verification.notice'))
            ->assertOk()->assertSee('data-ui-appearance', false)
            ->assertDontSee('href="'.route('account.preferences.edit').'"', false);
        $this->patchJson(route('account.preferences.appearance.update'), ['appearance' => 'dark'])
            ->assertNoContent();
        $this->assertDatabaseHas('user_preferences', ['user_id' => $account->id, 'appearance' => 'dark', 'locale' => null]);
        $this->get(route('verification.notice'))->assertOk()->assertSee('data-theme="dark"', false);
        $this->get(route('account.preferences.edit'))->assertRedirectToRoute('verification.notice');
        $this->put(route('account.preferences.update'), ['appearance' => 'light', 'locale' => 'en', 'timezone' => 'UTC'])
            ->assertRedirectToRoute('verification.notice');
    }

    #[DataProvider('credentialChanges')]
    public function test_reset_issuance_rejects_a_snapshot_invalidated_on_another_connection(string $change): void
    {
        Notification::fake();
        $user = User::factory()->create(['password' => self::PASSWORD]);
        $replacement = null;
        $replacementToken = null;
        $interleaved = $this->whenAccountIsRead($user, function () use ($user, $change, &$replacement, &$replacementToken): void {
            $this->mutateCredentials($user, $change);
            if ($change === 'email') {
                $replacement = User::factory()->create(['email' => $user->email]);
                $replacementToken = $this->broker()->createToken($replacement);
            }
        });

        $this->postJson('/forgot-password', ['email' => $user->email])->assertOk()
            ->assertExactJson(['message' => __('auth.reset_link')]);

        $this->assertTrue($interleaved());
        Notification::assertNothingSent();
        $this->assertDatabaseCount('password_reset_tokens', $change === 'email' ? 1 : 0);
        if ($replacement !== null) {
            $this->assertTrue($this->broker()->tokenExists($replacement, $replacementToken));
        }
    }

    public function test_reset_consumption_is_single_use_when_two_attempts_read_the_same_account(): void
    {
        $user = User::factory()->create(['password' => self::PASSWORD]);
        $token = $this->broker()->createToken($user);
        $newToken = null;
        $resetEvents = 0;

        Event::listen(PasswordReset::class, function () use (&$resetEvents): void {
            $this->assertSame(0, DB::transactionLevel());
            $resetEvents++;
        });

        $interleaved = $this->whenAccountIsRead($user, function () use ($user, $token, &$newToken): void {
            $credentials = ['email' => $user->email, 'token' => $token, ...$this->passwordInput()];
            $status = $this->broker()->reset($credentials, function (User $account) use ($credentials): void {
                app(AccountCredentials::class)->reset($account, $credentials);
            });
            $this->assertSame(Password::PASSWORD_RESET, $status);
            $newToken = $this->broker()->createToken($user->fresh());
        });

        $this->postJson('/reset-password', ['email' => $user->email, 'token' => $token, ...$this->passwordInput('losing fixture passphrase')])
            ->assertUnprocessable()->assertJsonValidationErrors('email');

        $this->assertTrue($interleaved());
        $this->assertSame(0, $resetEvents);
        $this->assertTrue(Hash::check(self::REPLACEMENT, $user->fresh()->password));
        $this->assertTrue($this->broker()->tokenExists($user->fresh(), $newToken));
        $this->assertFalse($this->broker()->tokenExists($user, $token));
    }

    public function test_native_reset_completion_cannot_delete_a_token_issued_after_commit(): void
    {
        $user = User::factory()->create(['password' => self::PASSWORD]);
        $token = $this->broker()->createToken($user);
        $newToken = null;
        Event::listen(PasswordReset::class, function (PasswordReset $event) use (&$newToken): void {
            $this->assertSame(0, DB::transactionLevel());
            $this->compete(function () use ($event, &$newToken): void {
                $newToken = $this->broker()->createToken($event->user);
            });
        });

        $this->post('/reset-password', ['email' => $user->email, 'token' => $token, ...$this->passwordInput()])
            ->assertRedirect('/login');

        $this->assertNotNull($newToken);
        $this->assertTrue($this->broker()->tokenExists($user->fresh(), $newToken));
    }

    public function test_new_token_issued_during_password_change_completion_survives(): void
    {
        $user = User::factory()->create(['password' => self::PASSWORD]);
        $newToken = null;
        User::updated(function (User $account) use ($user, &$newToken): void {
            if ($account->id === $user->id && $account->wasChanged('password')) {
                DB::afterCommit(function () use ($account, &$newToken): void {
                    $this->compete(function () use ($account, &$newToken): void {
                        $newToken = $this->broker()->createToken($account);
                    });
                });
            }
        });

        $this->actingAs($user)->putJson('/user/password', [
            'current_password' => self::PASSWORD,
            ...$this->passwordInput(),
        ])->assertOk();

        $this->assertNotNull($newToken);
        $this->assertTrue($this->broker()->tokenExists($user->fresh(), $newToken));
    }

    public function test_concurrent_issuances_share_the_native_throttle(): void
    {
        Notification::fake();
        $user = User::factory()->create();
        $interleaved = $this->whenAccountIsRead($user, function () use ($user): void {
            $this->assertSame(Password::RESET_LINK_SENT, $this->broker()->sendResetLink(['email' => $user->email]));
        });

        $this->postJson('/forgot-password', ['email' => $user->email])->assertOk()
            ->assertExactJson(['message' => __('auth.reset_link')]);

        $this->assertTrue($interleaved());
        Notification::assertSentToTimes($user, ResetPassword::class, 1);
        $this->assertDatabaseCount('password_reset_tokens', 1);
    }

    public function test_native_reset_throttle_and_expiry_apply_and_mail_waits_for_commit(): void
    {
        $user = User::factory()->create(['password' => self::PASSWORD]);
        $notified = 0;
        Event::listen(NotificationSending::class, function (NotificationSending $event) use (&$notified): void {
            if ($event->notification instanceof ResetPassword) {
                $this->assertSame(0, DB::transactionLevel());
                $this->assertDatabaseCount('password_reset_tokens', 1);
                $notified++;
            }
        });

        $this->postJson('/forgot-password', ['email' => $user->email])->assertOk();
        $this->postJson('/forgot-password', ['email' => $user->email])->assertOk();
        $this->assertSame(1, $notified);

        $token = $this->broker()->createToken($user);
        $this->travel(61)->minutes();
        $this->postJson('/reset-password', ['email' => $user->email, 'token' => $token, ...$this->passwordInput()])
            ->assertUnprocessable()->assertJsonValidationErrors('email');
        $this->travelBack();
        $this->assertTrue(Hash::check(self::PASSWORD, $user->fresh()->password));
    }

    public function test_mail_transport_failure_preserves_the_generic_reset_response(): void
    {
        $user = User::factory()->create();
        $deliveryAttempted = false;
        Event::listen(NotificationSending::class, function () use (&$deliveryAttempted): void {
            $deliveryAttempted = true;
            throw new TransportException('Synthetic transport failure.');
        });

        foreach ([$user->email, 'missing@example.test'] as $email) {
            $this->postJson('/forgot-password', ['email' => $email])->assertOk()
                ->assertExactJson(['message' => __('auth.reset_link')]);
        }

        $this->assertTrue($deliveryAttempted);
    }

    #[DataProvider('credentialChanges')]
    public function test_verification_cannot_certify_an_account_changed_after_request_lookup(string $change): void
    {
        Event::fake([Verified::class]);
        $user = User::factory()->unverified()->create(['password' => self::PASSWORD]);
        $oldLink = $this->verificationLink($user);
        $authKey = Auth::guard('web')->getName();
        $interleaved = $this->whenAccountIsRead($user, fn () => $this->mutateCredentials($user, $change));

        $this->withSession([$authKey => $user->id, 'auth.version' => $user->auth_version])
            ->get($oldLink)->assertForbidden();

        $this->assertTrue($interleaved());
        $user = $user->fresh();
        $this->assertFalse($user->hasVerifiedEmail());
        Event::assertNotDispatched(Verified::class);

        Auth::forgetGuards();
        $this->withSession([$authKey => $user->id, 'auth.version' => $user->auth_version])
            ->get($oldLink)->assertForbidden();
        $this->get($this->verificationLink($user))->assertRedirect();
        $this->get($this->verificationLink($user))->assertRedirect();
        $this->assertTrue($user->fresh()->hasVerifiedEmail());
        Event::assertDispatchedTimes(Verified::class, 1);
    }

    #[DataProvider('credentialChanges')]
    public function test_stale_first_remember_login_cannot_establish_a_session_or_write_a_token(string $change): void
    {
        $user = User::factory()->create(['password' => self::PASSWORD, 'remember_token' => null]);
        $guard = Auth::guard('web');
        $interleaved = $this->whenAccountIsRead($user, fn () => $this->mutateCredentials($user, $change));

        $this->postJson('/login', ['login' => $user->email, 'password' => self::PASSWORD, 'remember' => true])
            ->assertUnprocessable()->assertJsonPath('errors.login.0', __('auth.failed'))
            ->assertSessionMissing($guard->getName())->assertCookieMissing($guard->getRecallerName());

        $this->assertTrue($interleaved());
        $this->assertGuest();
        $this->assertNull($user->fresh()->last_login_at);

        $current = $user->fresh();
        $revokedToken = $current->getRememberToken();
        $guard->getProvider()->updateRememberToken($user, 'stale token fixture');
        $this->assertSame($revokedToken, $current->fresh()->getRememberToken());

        $this->post('/login', [
            'login' => $current->email,
            'password' => $change === 'password' ? self::REPLACEMENT : self::PASSWORD,
            'remember' => true,
        ])->assertRedirect('/dashboard')->assertCookie($guard->getRecallerName())
            ->assertSessionHas('auth.version', $current->auth_version);
        $this->assertAuthenticatedAs($current);
    }

    public function test_provider_rehash_cannot_restore_a_concurrently_replaced_password(): void
    {
        $user = User::factory()->create(['password' => self::PASSWORD]);
        $guard = Auth::guard('web');
        $interleaved = $this->whenAccountIsRead($user, fn () => $this->mutateCredentials($user, 'password'));

        $this->assertFalse($guard->validate(['email' => $user->email, 'password' => self::REPLACEMENT]));
        $this->assertTrue($interleaved());
        $guard->getProvider()->rehashPasswordIfRequired($user, ['password' => self::PASSWORD], force: true);

        $this->assertTrue(Hash::check(self::REPLACEMENT, $user->fresh()->password));
        $this->assertFalse(Hash::check(self::PASSWORD, $user->fresh()->password));
    }

    public function test_first_remember_login_persists_a_token_for_the_current_generation(): void
    {
        $user = User::factory()->create(['password' => self::PASSWORD, 'remember_token' => null]);
        $guard = Auth::guard('web');
        $name = $guard->getRecallerName();
        $response = $this->post('/login', ['login' => $user->email, 'password' => self::PASSWORD, 'remember' => true]);
        $response->assertRedirect('/dashboard')->assertCookie($name);
        $this->assertNotNull($user->fresh()->getRememberToken());

        $this->app['session.store']->flush();
        Auth::forgetGuards();

        $this->withCredentials()->withCookie($name, $response->getCookie($name)->getValue())
            ->getJson('/user/confirmed-password-status')->assertOk()->assertSessionHas('auth.version', 0);
        $this->assertAuthenticatedAs($user);
    }

    public function test_mysql_aliases_cannot_authenticate_and_normalized_attempts_share_the_identity_limit(): void
    {
        $user = User::factory()->create(['username' => 'cafe-starter', 'email' => 'cafe@example.test', 'password' => self::PASSWORD]);
        $column = DB::selectOne("SHOW FULL COLUMNS FROM users WHERE Field = 'email'");
        $this->assertSame('utf8mb4_unicode_ci', $column->Collation);
        $this->assertTrue(User::query()->where('email', 'café@example.test')->whereKey($user->id)->exists());
        $this->assertTrue(User::query()->where('username', 'café-starter')->whereKey($user->id)->exists());

        foreach (['café@example.test', 'café-starter'] as $alias) {
            $this->postJson('/login', ['login' => $alias, 'password' => self::PASSWORD])
                ->assertUnprocessable()->assertJsonPath('errors.login.0', __('auth.failed'));
        }

        Notification::fake();
        $this->postJson('/forgot-password', ['email' => 'café@example.test'])->assertOk();
        Notification::assertNothingSent();

        foreach ([' CAFE-STARTER ', 'CAFE-STARTER', 'cafe-starter', 'cAfE-sTaRtEr', ' cafe-starter'] as $login) {
            $this->postJson('/login', ['login' => $login, 'password' => 'wrong'])->assertUnprocessable();
        }

        $this->postJson('/login', ['login' => 'cafe-starter', 'password' => self::PASSWORD])->assertTooManyRequests();
        $this->assertGuest();
    }

    public function test_concurrent_registration_username_collision_is_localized(): void
    {
        $other = User::factory()->create();
        app()->setLocale('id');
        $collided = false;
        User::creating(function () use ($other, &$collided): void {
            $collided = true;
            $this->compete(fn () => User::query()->whereKey($other->id)->update(['username' => 'collision']));
        });

        $this->postJson('/register', [
            'name' => 'Contender',
            'username' => 'COLLISION',
            'email' => 'contender@example.test',
            ...$this->passwordInput(),
        ])->assertUnprocessable()->assertJsonPath('errors.username.0', __('auth.username_taken'));

        $this->assertTrue($collided);
        $this->assertDatabaseMissing('users', ['email' => 'contender@example.test']);
    }

    public function test_profile_save_with_stale_credentials_cannot_overwrite_a_new_email(): void
    {
        Notification::fake();
        $snapshot = User::factory()->create(['email' => 'Legacy@Example.test', 'password' => self::PASSWORD]);
        $this->compete(fn () => User::query()->whereKey($snapshot->id)->update(['email' => 'replacement@example.test']));

        try {
            app(AccountCredentials::class)->updateProfileInformation($snapshot, [
                'name' => 'Stale profile name',
                'username' => $snapshot->username,
                'email' => 'legacy@example.test',
                'current_password' => self::PASSWORD,
            ]);
            $this->fail('Expected the locked credential check to reject a stale profile snapshot.');
        } catch (HttpException $exception) {
            $this->assertSame(403, $exception->getStatusCode());
        }

        $this->assertDatabaseHas('users', [
            'id' => $snapshot->id, 'email' => 'replacement@example.test', 'name' => $snapshot->name,
        ]);
        Notification::assertNothingSent();
    }

    public function test_concurrent_profile_email_collision_rolls_back_revocation_and_mail(): void
    {
        Notification::fake();
        $user = User::factory()->create(['password' => self::PASSWORD]);
        $other = User::factory()->create();
        $token = $this->broker()->createToken($user);
        $collided = false;
        User::updating(function (User $account) use ($other, &$collided): void {
            if ($account->isDirty('email')) {
                $collided = true;
                $this->compete(fn () => User::query()->whereKey($other->id)->update(['email' => 'café@example.test']));
            }
        });

        $this->actingAs($user)->putJson('/user/profile-information', [
            'name' => $user->name,
            'email' => 'cafe@example.test',
            'username' => $user->username,
            'current_password' => self::PASSWORD,
        ])->assertUnprocessable()->assertJsonPath('errors.email.0', __('auth.email_taken'));

        $this->assertTrue($collided);
        $this->assertSame($user->email, $user->fresh()->email);
        $this->assertSame(0, $user->fresh()->auth_version);
        $this->assertTrue($this->broker()->tokenExists($user->fresh(), $token));
        Notification::assertNothingSent();
    }

    private function whenAccountIsRead(User $user, Closure $mutation): Closure
    {
        $interleaved = false;
        User::retrieved(function (User $snapshot) use ($user, $mutation, &$interleaved): void {
            if (! $interleaved && $snapshot->id === $user->id) {
                $interleaved = true;
                $this->assertSame(0, DB::transactionLevel());
                $this->compete($mutation);
            }
        });

        return function () use (&$interleaved): bool {
            return $interleaved;
        };
    }

    private function compete(Closure $work): void
    {
        $original = Password::getFacadeRoot();
        DB::setDefaultConnection('contender');
        Password::swap(new AccountPasswordBrokerManager($this->app));

        try {
            $work();
        } finally {
            DB::setDefaultConnection('mysql');
            Password::swap($original);
        }
    }

    private function broker(): AccountPasswordBroker
    {
        // Resolve a fresh native repository against whichever connection owns this operation.
        return (new AccountPasswordBrokerManager($this->app))->broker('users');
    }

    private function mutateCredentials(User $user, string $change): void
    {
        if ($change === 'status') {
            app(AccountAccess::class)->setActive($user, false);
            app(AccountAccess::class)->setActive($user, true);

            return;
        }

        DB::transaction(function () use ($user, $change): void {
            $account = User::query()->lockForUpdate()->findOrFail($user->id);
            if ($change === 'password') {
                $account->password = self::REPLACEMENT;
            }
            app(AccountAccess::class)->revoke($account);
            if ($change === 'email') {
                $account->email = 'replacement-'.$account->id.'@example.test';
                $account->email_verified_at = null;
                $account->save();
            }
        });
    }

    private function passwordInput(string $password = self::REPLACEMENT): array
    {
        return ['password' => $password, 'password_confirmation' => $password];
    }

    private function verificationLink(User $user): string
    {
        return (new VerifyEmail)->toMail($user)->actionUrl;
    }
}
