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

        $forgot = $this->get('/forgot-password?lang=id')
            ->assertOk()
            ->assertSeeText('Lupa kata sandi?')
            ->assertSee('data-password-recovery-controls="forgot-password"', false)
            ->assertSee('id="password-recovery-data"', false)
            ->assertSee('name="_token"', false)
            ->assertSee('name="email"', false)
            ->assertDontSee('data-auth-text-field', false);

        $this->assertOnlyRecoveryPresentation($forgot->getContent(), ['email']);

        $sent = $this->withSession(['status' => __('auth.reset_link', [], 'id')])
            ->get('/forgot-password')
            ->assertOk()
            ->assertSeeText('Periksa emailmu')
            ->assertSeeText('Kembali ke halaman masuk')
            ->assertSee('data-password-recovery-body hidden', false)
            ->assertDontSee('data-password-recovery-controls', false);
        $this->assertOnlyRecoveryPresentation($sent->getContent(), []);

        $user = User::factory()->create(['email' => 'recovery@example.test']);
        $token = Password::broker()->createToken($user);
        $url = route('password.reset', ['token' => $token, 'email' => strtoupper($user->email), 'lang' => 'en']);
        $reset = $this->withSession(['_old_input' => ['email' => 'tampered@example.test']])->get($url)
            ->assertOk()
            ->assertHeader('Cache-Control', 'no-store, private')
            ->assertHeader('Referrer-Policy', 'no-referrer')
            ->assertSee(route('password.update'))
            ->assertSee('data-password-recovery-controls="reset-password"', false)
            ->assertSee('name="token" value="'.$token.'"', false)
            ->assertSee('value="recovery@example.test"', false)
            ->assertDontSee('tampered@example.test')
            ->assertSee('readonly', false)
            ->assertSee('autocomplete="new-password"', false);

        $this->assertOnlyRecoveryPresentation($reset->getContent(), ['new_password', 'password_confirmation'], [$token, $user->email]);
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
            ->assertDontSee('data-password-recovery-controls', false)
            ->assertDontSee('id="password-recovery-data"', false);
    }

    /** @param list<string> $fields @param list<string> $secrets */
    private function assertOnlyRecoveryPresentation(string $html, array $fields, array $secrets = []): void
    {
        $this->assertSame(1, preg_match('/<script type="application\/json" id="password-recovery-data">([^<]+)<\/script>/', $html, $matches));

        /** @var array{screen: string, language: string, fields: array<string, array<string, string|null>>, submitLabel: ?string, body: array<string, mixed>} $page */
        $page = json_decode($matches[1], true, flags: JSON_THROW_ON_ERROR);
        $this->assertSame(['screen', 'language', 'fields', 'submitLabel', 'body'], array_keys($page));
        $this->assertSame(['status', 'message', 'errors', 'errorHeading', 'request', 'back'], array_keys($page['body']));
        $this->assertSame($fields, array_keys($page['fields']));
        foreach ($page['fields'] as $field) {
            $this->assertSame(['label', 'hint', 'error'], array_keys($field));
        }
        foreach ($secrets as $secret) {
            $this->assertStringNotContainsString($secret, $matches[1]);
        }
    }

    private function assertInvalidResetScreen(string $url): void
    {
        $invalid = $this->get($url)->assertOk()
            ->assertSeeText('Tautan ini tidak bisa dipakai')
            ->assertSeeText('Minta tautan baru')
            ->assertSee('href="'.route('password.request').'"', false)
            ->assertSee('data-password-recovery-body hidden', false)
            ->assertDontSee('data-password-recovery-controls', false)
            ->assertDontSee('name="token"', false)
            ->assertDontSee('name="email"', false)
            ->assertDontSee('name="password"', false);
        $this->assertOnlyRecoveryPresentation($invalid->getContent(), []);
    }
}
