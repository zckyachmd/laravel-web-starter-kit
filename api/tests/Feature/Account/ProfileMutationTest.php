<?php

namespace Tests\Feature\Account;

use App\Models\User;
use App\Models\UserProfile;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class ProfileMutationTest extends TestCase
{
    use RefreshDatabase;

    private const string URL = '/api/v1/account/profile';

    public function test_saves_only_the_owner_name_and_username_with_the_current_password(): void
    {
        $owner = User::factory()->create(['username' => null, 'password' => ' current password '])->refresh();
        $other = User::factory()->create()->refresh();
        $profile = UserProfile::factory()->for($owner)->create()->refresh();
        $before = $owner->getAttributes();
        $this->actingAs($owner)->withSession(['auth.password_confirmed_at' => 123]);

        $response = $this->patchJson(self::URL.'?user_id='.$other->id, [
            'name' => 'Éka Wijanarko',
            'username' => ' EKA.42 ',
            'current_password' => ' current password ',
        ])->assertOk()->assertExactJson(['data' => [
            'name' => 'Éka Wijanarko', 'username' => 'eka.42', 'email' => $owner->email,
        ]])
            ->assertSessionHas('auth.password_confirmed_at', 123);

        $this->assertTrue($response->headers->hasCacheControlDirective('no-store'));
        $this->assertAuthenticatedAs($owner);
        $this->assertSame($other->getAttributes(), $other->fresh()->getAttributes());
        $this->assertSame($profile->getAttributes(), $profile->fresh()->getAttributes());
        $this->assertEquals(
            array_diff_key($before, array_flip(['name', 'username', 'updated_at'])),
            array_diff_key($owner->fresh()->getAttributes(), array_flip(['name', 'username', 'updated_at'])),
        );
    }

    public function test_email_change_uses_fortify_verification_and_rotates_the_current_session(): void
    {
        Notification::fake();
        $owner = User::factory()->create()->refresh();
        $previousAuthVersion = $owner->auth_version;
        $session = $this->app['session.store'];
        $previousSessionId = $session->getId();
        $this->actingAs($owner)->withSession(['auth.password_confirmed_at' => time()]);

        $this->patchJson(self::URL, [
            'name' => $owner->name,
            'username' => $owner->username,
            'email' => ' NEW@EXAMPLE.TEST ',
            'current_password' => 'password',
        ])->assertOk()->assertExactJson(['data' => [
            'name' => $owner->name, 'username' => $owner->username, 'email' => 'new@example.test',
            'verification_url' => route('verification.notice', absolute: false),
        ]])->assertSessionHas('auth.version', $previousAuthVersion + 1)
            ->assertSessionMissing('auth.password_confirmed_at');

        $this->assertNotSame($previousSessionId, $session->getId());
        $this->assertAuthenticatedAs($owner);
        $this->assertSame('new@example.test', $owner->fresh()->email);
        $this->assertNull($owner->fresh()->email_verified_at);
        $this->assertSame($previousAuthVersion + 1, $owner->fresh()->auth_version);
        Notification::assertSentTo($owner, VerifyEmail::class);
        $this->getJson(self::URL)->assertForbidden();
    }

    public function test_canonical_validation_fails_without_writing(): void
    {
        $owner = User::factory()->create()->refresh();
        $other = User::factory()->create(['username' => 'someone']);
        $this->actingAs($owner)->withSession(['auth.password_confirmed_at' => time()]);
        $input = ['name' => 'Updated Profile', 'username' => 'updated'];

        $this->patchJson(self::URL, $input + ['current_password' => 'wrong'])
            ->assertUnprocessable()->assertJsonPath('code', 'validation_failed')
            ->assertJsonValidationErrors('current_password')->assertSessionMissing('_old_input');
        $this->patchJson(self::URL, [...$input, 'username' => ' SOMEONE ', 'current_password' => 'password'])
            ->assertUnprocessable()->assertJsonValidationErrors('username');
        $this->patchJson(self::URL, [...$input, 'name' => str_repeat('é', 256), 'username' => '-invalid'])
            ->assertUnprocessable()->assertJsonValidationErrors(['name', 'username']);
        $this->patchJson(self::URL, $input + ['current_password' => 'password', 'email' => 'not-an-email'])
            ->assertUnprocessable()->assertJsonValidationErrors('email');
        $this->patchJson(self::URL, $input + ['current_password' => 'password', 'email' => $other->email])
            ->assertUnprocessable()->assertJsonValidationErrors('email');
        $this->assertSame($owner->getAttributes(), $owner->fresh()->getAttributes());
    }

    public function test_the_json_body_allowlist_rejects_extra_and_query_fields_without_writing(): void
    {
        $owner = User::factory()->create()->refresh();
        $this->actingAs($owner)->withSession(['auth.password_confirmed_at' => time()]);
        $input = ['name' => 'Updated Profile', 'username' => 'updated'];

        $this->patchJson(self::URL, $input + ['current_password' => 'password', 'is_active' => false])
            ->assertUnprocessable()->assertJsonValidationErrors('profile');
        $this->patchJson(self::URL.'?name=Query+name&username=query', ['current_password' => 'password'])
            ->assertUnprocessable()->assertJsonValidationErrors(['name', 'username']);

        $this->assertSame($owner->getAttributes(), $owner->fresh()->getAttributes());
    }

    public function test_legacy_email_is_not_normalized_without_explicit_confirmation(): void
    {
        $owner = User::factory()->create(['email' => 'Legacy@Example.test'])->refresh();

        Notification::fake();
        $before = $owner->getAttributes();
        $this->actingAs($owner);

        foreach ([$this->input(), $this->input() + ['email' => $owner->email],
            $this->input() + ['email' => $owner->email, 'confirm_legacy_email' => 'true']] as $payload) {
            $this->patchJson(self::URL, $payload)->assertConflict()->assertExactJson(['code' => 'profile_conflict']);
        }

        $this->patchJson(self::URL, $this->input() + ['confirm_legacy_email' => true])
            ->assertUnprocessable()->assertJsonValidationErrors('email');
        $this->patchJson(self::URL, $this->input('wrong') + ['email' => $owner->email, 'confirm_legacy_email' => true])
            ->assertUnprocessable()->assertJsonValidationErrors('current_password')->assertSessionMissing('_old_input');

        $this->assertSame($before, $owner->fresh()->getAttributes());
        Notification::assertNothingSent();
    }

    public function test_confirming_case_only_normalization_has_the_same_effects_as_a_native_email_change(): void
    {
        Notification::fake();
        $owner = User::factory()->create(['email' => 'Legacy@Example.test'])->refresh();
        $before = $owner->getAttributes();
        $session = $this->app['session.store'];
        $this->actingAs($owner)->withSession(['auth.password_confirmed_at' => time()]);
        $previousSession = $session->getId();

        $this->patchJson(self::URL, $this->input() + ['email' => $owner->email, 'confirm_legacy_email' => true])
            ->assertOk()->assertExactJson(['data' => [
                'name' => 'Updated Profile', 'username' => 'updated', 'email' => 'legacy@example.test',
                'verification_url' => route('verification.notice', absolute: false),
            ]])->assertSessionHas('auth.version', $before['auth_version'] + 1)
            ->assertSessionMissing('auth.password_confirmed_at');

        $account = $owner->fresh();
        $this->assertNull($account->email_verified_at);
        $this->assertSame($before['auth_version'] + 1, $account->auth_version);
        $this->assertNotSame($before['remember_token'], $account->getRememberToken());
        $this->assertNotSame($previousSession, $session->getId());
        $this->assertAuthenticatedAs($owner);
        Notification::assertSentToTimes($owner, VerifyEmail::class, 1);
        $this->get(route('verification.notice', absolute: false))->assertOk();
    }

    public function test_a_confirmed_legacy_edit_cannot_claim_an_existing_address(): void
    {
        Notification::fake();
        $owner = User::factory()->create(['email' => 'Legacy@Example.test'])->refresh();
        $other = User::factory()->create(['email' => 'other@example.test'])->refresh();

        $this->actingAs($owner)->patchJson(self::URL, $this->input() + [
            'email' => ' OTHER@EXAMPLE.TEST ', 'confirm_legacy_email' => true,
        ])->assertUnprocessable()->assertJsonValidationErrors('email');

        $this->assertSame($owner->getAttributes(), $owner->fresh()->getAttributes());
        $this->assertSame($other->getAttributes(), $other->fresh()->getAttributes());
        Notification::assertNothingSent();
    }

    public function test_session_and_verification_guards_apply_to_writes(): void
    {
        $this->patchJson(self::URL, $this->input())->assertUnauthorized();
        $owner = User::factory()->unverified()->create();
        $this->actingAs($owner)->patchJson(self::URL, $this->input())->assertForbidden();

        $owner->forceFill(['email_verified_at' => now(), 'auth_version' => 2])->save();
        $this->withSession([Auth::guard('web')->getName() => $owner->id, 'auth.version' => 1])
            ->patchJson(self::URL, $this->input())->assertUnauthorized();
        $this->assertNotSame('Updated Profile', $owner->fresh()->name);
    }

    public function test_csrf_middleware_requires_proof_with_a_signed_in_session(): void
    {
        $owner = User::factory()->create()->refresh();
        $this->actingAs($owner)->withSession(['_token' => 'profile-csrf-token']);
        // Laravel normally skips CSRF verification when running PHPUnit.
        $this->app->instance('env', 'local');

        try {
            $this->patchJson(self::URL, $this->input())->assertStatus(419);
            $this->patchJson(self::URL, $this->input(), ['X-CSRF-TOKEN' => 'wrong'])->assertStatus(419);
            $this->assertNotSame('Updated Profile', $owner->fresh()->name);
            $cookie = $this->getJson(self::URL)->assertOk()->getCookie('XSRF-TOKEN', false);
            $this->assertNotNull($cookie);
            $this->patchJson(self::URL, $this->input(), ['X-XSRF-TOKEN' => $cookie->getValue()])->assertOk();
        } finally {
            $this->app->instance('env', 'testing');
        }
    }

    public function test_fortify_and_api_share_the_profile_write_limit(): void
    {
        $owner = User::factory()->create()->refresh();
        $this->actingAs($owner);

        for ($attempt = 0; $attempt < 3; $attempt++) {
            $this->putJson(route('user-profile-information.update'), $this->input('wrong') + ['email' => $owner->email])
                ->assertUnprocessable();
            $this->patchJson(self::URL, $this->input('wrong'))->assertUnprocessable();
        }

        $this->patchJson(self::URL, $this->input())->assertTooManyRequests()->assertHeader('Retry-After');
        $this->putJson(route('user-profile-information.update'), $this->input() + ['email' => $owner->email])
            ->assertTooManyRequests();
        $this->assertNotSame('Updated Profile', $owner->fresh()->name);
    }

    /** @return array{name: string, username: string, current_password: string} */
    private function input(string $password = 'password'): array
    {
        return ['name' => 'Updated Profile', 'username' => 'updated', 'current_password' => $password];
    }

    public function createApplication()
    {
        $previous = $_ENV;
        $_ENV = [...$_ENV, 'APP_MODE' => 'hybrid', 'APP_PROFILE_PILOT' => 'true',
            'AUTH_EMAIL_VERIFICATION' => 'true', 'AUTH_PROFILE_UPDATE' => 'true'];

        try {
            return parent::createApplication();
        } finally {
            $_ENV = $previous;
        }
    }
}
