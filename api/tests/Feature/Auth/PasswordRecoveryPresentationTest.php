<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Tests\TestCase;

class PasswordRecoveryPresentationTest extends TestCase
{
    use RefreshDatabase;

    public function test_recovery_screens_render_native_forms_and_react_mounts_by_default(): void
    {
        $this->withoutVite();
        config(['app.react_workspace' => true]);

        $this->get('/forgot-password?lang=id')
            ->assertOk()
            ->assertSeeText('Lupa kata sandi?')
            ->assertSee('data-password-recovery-controls', false)
            ->assertSee('name="_token"', false)
            ->assertSee('name="email"', false)
            ->assertDontSee('data-auth-text-field', false);

        $this->withSession(['status' => __('auth.reset_link', [], 'id')])
            ->get('/forgot-password')
            ->assertOk()
            ->assertSeeText('Periksa emailmu')
            ->assertSee('data-password-recovery-feedback', false)
            ->assertSee('data-password-recovery-navigation', false)
            ->assertDontSee('data-password-recovery-controls', false);

        $user = User::factory()->create(['email' => 'recovery@example.test']);
        $token = Password::broker()->createToken($user);
        $url = route('password.reset', ['token' => $token, 'email' => strtoupper($user->email), 'lang' => 'en']);
        $this->withSession(['_old_input' => ['email' => 'tampered@example.test']])->get($url)
            ->assertOk()
            ->assertHeader('Cache-Control', 'no-store, private')
            ->assertHeader('Referrer-Policy', 'no-referrer')
            ->assertSee(route('password.update'))
            ->assertSee('data-password-recovery-controls', false)
            ->assertSee('name="token" value="'.$token.'"', false)
            ->assertSee('value="recovery@example.test"', false)
            ->assertDontSee('tampered@example.test')
            ->assertSee('readonly', false)
            ->assertSee('autocomplete="new-password"', false);

        $this->assertTrue(Password::broker()->tokenExists($user, $token), 'A GET must not consume a reset token.');
    }

    public function test_invalid_missing_mismatched_expired_and_used_links_share_the_same_screen(): void
    {
        $this->withoutVite();
        config(['app.react_workspace' => true, 'auth.passwords.users.expire' => 1]);
        $owner = User::factory()->create(['email' => 'recovery@example.test']);
        $other = User::factory()->create();
        $token = Password::broker()->createToken($owner);
        $url = fn ($token, $email) => route('password.reset', ['token' => $token, 'email' => $email, 'lang' => 'id']);

        foreach ([
            $url('not-a-token', $owner->email),
            $url($token, $other->email),
            $url($token, 'missing@example.test'),
            $url($token, [$owner->email]),
            $url($token, null),
        ] as $invalid) {
            $this->assertInvalidResetScreen($invalid);
        }

        $this->travel(2)->minutes();
        $this->assertInvalidResetScreen($url($token, $owner->email));
        $this->travelBack();

        $newPassword = 'fixture replacement passphrase';
        $this->post(route('password.update'), [
            'token' => $token, 'email' => $owner->email, 'password' => $newPassword, 'password_confirmation' => $newPassword,
        ])->assertRedirect(route('login'));
        $this->assertTrue(Hash::check($newPassword, $owner->fresh()->password));
        $this->assertInvalidResetScreen($url($token, $owner->email));
    }

    public function test_post_rejected_after_the_link_expires_shows_the_same_recovery_path(): void
    {
        $this->withoutVite();
        config(['auth.passwords.users.expire' => 1]);
        $user = User::factory()->create();
        $token = Password::broker()->createToken($user);

        $this->get(route('password.reset', ['token' => $token, 'email' => $user->email, 'lang' => 'id']))
            ->assertOk()->assertSee('name="token"', false);

        $this->travel(2)->minutes();
        $this->followingRedirects()->post(route('password.update'), [
            'token' => $token, 'email' => $user->email,
            'password' => 'fixture replacement passphrase', 'password_confirmation' => 'fixture replacement passphrase',
        ])->assertOk()->assertSeeText('Tautan ini tidak bisa dipakai')
            ->assertDontSee('name="password"', false);
    }

    public function test_recovery_mounts_can_be_disabled_without_disabling_fortify(): void
    {
        $this->withoutVite();
        config(['app.react_workspace' => false, 'app.auth_fields_pilot' => false]);
        $user = User::factory()->create();
        $token = Password::broker()->createToken($user);

        $this->get(route('password.reset', ['token' => $token, 'email' => $user->email]))
            ->assertOk()
            ->assertSee(route('password.update'))
            ->assertSee('name="token" value="'.$token.'"', false)
            ->assertSee('readonly', false)
            ->assertDontSee('data-password-recovery-controls', false);
    }

    private function assertInvalidResetScreen(string $url): void
    {
        $this->get($url)->assertOk()
            ->assertSeeText('Tautan ini tidak bisa dipakai')
            ->assertSeeText('Minta tautan baru')
            ->assertSee('href="'.route('password.request').'"', false)
            ->assertDontSee('name="token"', false)
            ->assertDontSee('name="email"', false)
            ->assertDontSee('name="password"', false);
    }
}
