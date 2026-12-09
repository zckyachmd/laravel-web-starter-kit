<?php

namespace Tests\Feature;

use App\Models\User;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class WorkspaceReactTest extends TestCase
{
    #[DataProvider('deployments')]
    public function test_canonical_account_routes_use_the_workspace_host(string $mode, bool $react): void
    {
        $this->bootWorkspace($mode, $react);
        $paths = [
            '/account/profile' => ['data-account-profile-actions', 'workspace-reviewer@example.test'],
            '/account/profile/edit' => ['data-account-profile-edit', 'name="current_password"'],
            '/account/profile/photo/edit' => ['id="account-avatar-form"', 'enctype="multipart/form-data"', 'name="photo"'],
            '/account/preferences' => ['data-account-preferences-form', 'name="locale"', 'name="timezone"'],
        ];

        foreach (array_keys($paths) as $path) {
            $response = $this->get($path);
            if ($mode === 'public') {
                $response->assertNotFound();
            } else {
                $response->assertRedirectToRoute('login');
            }
        }

        if ($mode === 'public') {
            $this->getJson('/api/v1/account/profile-shell')->assertNotFound();

            return;
        }

        $this->actingAs(User::factory()->make(['email' => 'workspace-reviewer@example.test']));
        foreach ($paths as $path => $nativeMarkers) {
            $response = $this->get($path)->assertOk();
            $this->assertTrue($response->headers->hasCacheControlDirective('no-store'));

            if ($react) {
                $response->assertSee('id="workspace-app"', false)->assertDontSee('workspace-reviewer@example.test');
            } else {
                $response->assertDontSee('id="workspace-app"', false)->assertSee($nativeMarkers, false);
            }
        }

        if ($react) {
            $this->getJson('/api/v1/account/profile-shell')->assertOk()->assertJsonPath('data.timezone', 'UTC');
        } else {
            $this->getJson('/api/v1/account/profile-shell')->assertNotFound();
            $this->getJson('/api/v1/account/preferences')->assertNotFound();
        }
    }

    public function test_workspace_boot_recovery_keeps_native_actions_and_noindex(): void
    {
        $this->bootWorkspace('hybrid', true);
        $this->get('/account/preferences')->assertRedirectToRoute('login')->assertDontSee('id="workspace-boot"', false);
        $this->actingAs(User::factory()->make());

        $preferences = $this->get('/account/preferences?fixture=one&next=two')->assertOk()
            ->assertHeader('X-Robots-Tag', 'noindex')
            ->assertSeeInOrder(['id="workspace-app"', 'id="workspace-boot"', 'id="workspace-boot-title"'], false)
            ->assertSee('<noscript><p', false)
            ->assertSeeText(__('workspace.javascript_required'))
            ->assertSee('href="/dashboard"', false);
        $preferences->assertSee('href="'.e(url('/account/preferences').'?fixture=one&next=two').'"', false);

        $this->get('/dashboard')->assertOk()
            ->assertSee('id="workspace-boot"', false)
            ->assertSeeText(__('workspace.boot_reload'))
            ->assertDontSeeText(__('workspace.boot_dashboard'));
    }

    public function test_workspace_preserves_feature_and_verification_guards(): void
    {
        $this->bootWorkspace('hybrid', true, verification: true, updates: false);
        $this->actingAs(User::factory()->unverified()->make());
        $this->get('/account/profile')->assertRedirectToRoute('verification.notice');
        $this->get('/account/profile/photo/edit')->assertRedirectToRoute('verification.notice');
        $this->get('/account/preferences')->assertRedirectToRoute('verification.notice');
        $this->get('/account/profile/edit')->assertNotFound();
        $this->getJson('/api/v1/account/profile-shell')->assertForbidden();
    }

    public function test_password_route_uses_react_and_rolls_back_with_the_workspace(): void
    {
        foreach ([true, false] as $workspace) {
            $this->bootWorkspace('hybrid', $workspace);
            $this->get('/account/password')->assertRedirectToRoute('login');
            $this->actingAs(User::factory()->make());
            $page = $this->get('/account/password')->assertOk();

            if ($workspace) {
                $page->assertViewIs('pages.workspace-react')->assertSee('data-security-password', false);
            } else {
                $page->assertViewIs('pages.account.security.password')->assertDontSee('data-security-password', false);
            }
        }
    }

    /** @return array<string, array{string, bool}> */
    public static function deployments(): array
    {
        return [
            'hybrid' => ['hybrid', true],
            'internal' => ['internal', true],
            'public' => ['public', true],
            'hybrid rollback' => ['hybrid', false],
            'internal rollback' => ['internal', false],
        ];
    }

    private function bootWorkspace(string $mode, bool $react, bool $verification = false, bool $updates = true): void
    {
        $previous = $_ENV;
        $_ENV = [
            ...$_ENV,
            'APP_MODE' => $mode,
            'APP_REACT_WORKSPACE' => $react ? 'true' : 'false',
            'APP_PROFILE_PILOT' => 'false',
            'APP_PREFERENCES_PILOT' => 'false',
            'AUTH_EMAIL_VERIFICATION' => $verification ? 'true' : 'false',
            'AUTH_PROFILE_UPDATE' => $updates ? 'true' : 'false',
        ];

        try {
            $this->refreshApplication();
            $this->withoutVite();
        } finally {
            $_ENV = $previous;
        }
    }
}
