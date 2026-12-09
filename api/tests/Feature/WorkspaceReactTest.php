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
        $paths = ['/account/profile', '/account/profile/edit', '/account/profile/photo/edit', '/account/preferences'];

        foreach ($paths as $path) {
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
        foreach ($paths as $path) {
            $response = $this->get($path)->assertOk();
            $this->assertTrue($response->headers->hasCacheControlDirective('no-store'));

            if ($react) {
                $response->assertSee('id="workspace-app"', false)->assertDontSee('workspace-reviewer@example.test');
            } else {
                $response->assertDontSee('id="workspace-app"', false);
            }
        }

        if ($react) {
            $this->getJson('/api/v1/account/profile-shell')->assertOk()->assertJsonPath('data.timezone', 'UTC');
        }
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

    public function test_password_route_stays_blade_until_opted_in_and_rolls_back_with_the_workspace(): void
    {
        foreach ([[true, false], [true, true], [false, true]] as [$workspace, $security]) {
            $this->bootWorkspace('hybrid', $workspace, security: $security);
            $this->get('/account/password')->assertRedirectToRoute('login');
            $this->actingAs(User::factory()->make());
            $page = $this->get('/account/password')->assertOk();

            if ($workspace && $security) {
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
            'rollback' => ['hybrid', false],
        ];
    }

    private function bootWorkspace(string $mode, bool $react, bool $verification = false, bool $updates = true, bool $security = false): void
    {
        $previous = $_ENV;
        $_ENV = [
            ...$_ENV,
            'APP_MODE' => $mode,
            'APP_REACT_WORKSPACE' => $react ? 'true' : 'false',
            'APP_REACT_SECURITY' => $security ? 'true' : 'false',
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
