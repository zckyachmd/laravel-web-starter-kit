<?php

namespace Tests\Feature\Account;

use App\Models\User;
use Illuminate\Support\Facades\Route;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class ProfilePilotTest extends TestCase
{
    #[DataProvider('deployments')]
    public function test_profile_facts_pilot_is_opt_in_and_account_only(string $mode, string $flag, bool $available): void
    {
        $this->bootDeployment($mode, $flag);

        $this->assertSame($available, Route::has('account.profile.pilot'));
        $this->assertSame($available, Route::has('account.profile.react'));
        $this->assertSame($available, Route::has('api.v1.account.profile.update'));
        $guest = $this->get('/account/profile/pilot');

        if (! $available) {
            $guest->assertNotFound();
            $this->get('/account/profile/pilot/edit')->assertNotFound();
            $this->get('/account/profile/react')->assertNotFound();
            $this->getJson('/api/v1/account/profile')->assertNotFound()->assertExactJson(['code' => 'not_found']);
            $this->patchJson('/api/v1/account/profile')->assertNotFound();

            return;
        }

        $guest->assertRedirectToRoute('login');
        $this->get('/account/profile/react')->assertRedirectToRoute('login');
        $this->getJson('/api/v1/account/profile')->assertUnauthorized()->assertExactJson(['code' => 'unauthenticated']);
        $this->get('/account/profile/pilot/edit')->assertRedirectToRoute('login');
        $this->actingAs(User::factory()->make([
            'name' => 'Profile reviewer',
            'username' => null,
            'email' => 'profile-reviewer@example.test',
        ]));
        $json = $this->getJson('/api/v1/account/profile?user=someone-else')->assertOk()->assertExactJson(['data' => [
            'name' => 'Profile reviewer',
            'username' => null,
            'email' => 'profile-reviewer@example.test',
            'email_verification' => 'verified',
            'avatar_url' => null,
            'can_edit_profile' => true,
            'has_security_page' => Route::has('account.security'),
        ]]);
        $this->assertTrue($json->headers->hasCacheControlDirective('no-store'));

        $response = $this->get('/account/profile/pilot')->assertOk()
            ->assertSee('id="profile-facts-fallback"', false)
            ->assertSee('id="profile-facts-pilot"', false)
            ->assertSee('profile-reviewer@example.test')
            ->assertSee(route('account.avatar.edit'));
        $this->assertTrue($response->headers->hasCacheControlDirective('no-store'));

        $this->get('/account/profile/pilot/edit')->assertOk()
            ->assertSee('data-profile-edit-field="name"', false)
            ->assertSee('data-profile-edit-field="username"', false)
            ->assertDontSee('data-profile-edit-field="email"', false)
            ->assertSee(route('user-profile-information.update'));
        $this->get('/account/profile/edit')->assertOk()->assertDontSee('data-profile-edit-field', false);

        $shell = $this->get('/account/profile/react')->assertOk()->assertViewIs('pages.workspace-react')
            ->assertSee('id="workspace-app"', false)
            ->assertSee('data-profile-pilot', false)
            ->assertSee('<title>'.__('account.profile.title').'</title>', false)
            ->assertSeeInOrder(['<noscript>', 'href="'.route('account.profile.show').'"', '</noscript>'], false)
            ->assertDontSee('id="profile-app"', false)
            ->assertDontSee('profile-reviewer@example.test')
            ->assertDontSee('id="profile-facts-fallback"', false);
        $this->assertTrue($shell->headers->hasCacheControlDirective('no-store'));

        $this->get('/account/profile')->assertOk()->assertDontSee('id="profile-facts-pilot"', false);
        $this->get('/account/profile/photo/edit')->assertOk()->assertDontSee('id="profile-facts-pilot"', false);
    }

    public function test_profile_pilot_keeps_the_email_verification_guard(): void
    {
        $this->bootDeployment('hybrid', 'true', 'true');
        $this->actingAs(User::factory()->unverified()->make())
            ->get('/account/profile/pilot')->assertRedirectToRoute('verification.notice');
        $this->get('/account/profile/react')->assertRedirectToRoute('verification.notice');
        $this->get('/api/v1/account/profile')->assertForbidden()->assertExactJson(['code' => 'forbidden']);
    }

    public function test_profile_edit_pilot_is_absent_when_profile_updates_are_off(): void
    {
        $this->bootDeployment('hybrid', 'true', 'false', 'false');

        $this->assertTrue(Route::has('account.profile.pilot'));
        $this->assertFalse(Route::has('account.profile.pilot.edit'));
        $this->assertFalse(Route::has('api.v1.account.profile.update'));
        $this->patchJson('/api/v1/account/profile')->assertStatus(405);
        $owner = User::factory()->make(['email' => 'profile-reviewer@example.test']);
        $this->actingAs($owner)
            ->getJson('/api/v1/account/profile')->assertOk()->assertJsonPath('data.can_edit_profile', false);
        $this->patchJson('/api/v1/account/profile', [
            'name' => $owner->name,
            'username' => $owner->username,
            'email' => 'changed@example.test',
            'current_password' => 'password',
        ])->assertStatus(405);
        $this->assertSame('profile-reviewer@example.test', $owner->email);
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

    private function bootDeployment(string $mode, string $flag, string $verification = 'false', string $updates = 'true'): void
    {
        $previous = $_ENV;
        $_ENV = [...$_ENV, 'APP_MODE' => $mode, 'APP_PROFILE_PILOT' => $flag, 'AUTH_EMAIL_VERIFICATION' => $verification, 'AUTH_PROFILE_UPDATE' => $updates];

        try {
            $this->refreshApplication();
            $this->withoutVite();
        } finally {
            $_ENV = $previous;
        }
    }
}
