<?php

namespace Tests\Feature\Account;

use App\Actions\Access\SyncAccessCatalog;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

class ProfileShellTest extends TestCase
{
    use RefreshDatabase;

    public function createApplication()
    {
        $previous = $_ENV;
        $_ENV = [...$_ENV, 'APP_MODE' => 'hybrid', 'APP_PROFILE_PILOT' => 'true', 'AUTH_EMAIL_VERIFICATION' => 'true'];

        try {
            return parent::createApplication();
        } finally {
            $_ENV = $previous;
        }
    }

    protected function setUp(): void
    {
        parent::setUp();
        app(SyncAccessCatalog::class)();
    }

    public function test_shell_bootstrap_is_session_authenticated_and_does_not_expose_users_to_non_admins(): void
    {
        $guest = $this->get('/api/v1/account/profile-shell')->assertUnauthorized()
            ->assertExactJson(['code' => 'unauthenticated']);
        $this->assertTrue($guest->headers->hasCacheControlDirective('no-store'));

        $member = User::factory()->create(['name' => 'Private Shell Name'])->assignRole(SyncAccessCatalog::USER);
        $response = $this->actingAs($member)->getJson('/api/v1/account/profile-shell')->assertOk()
            ->assertJsonPath('data.account.name', 'Private Shell Name')
            ->assertJsonPath('data.account.logout', route('logout', absolute: false))
            ->assertJsonPath('data.appearance.url', route('account.preferences.appearance.update', absolute: false))
            ->assertJsonPath('data.csrf_token', session()->token());

        $this->assertTrue($response->headers->hasCacheControlDirective('no-store'));
        $this->assertEqualsCanonicalizing([__('workspace.title'), __('workspace.resources')], array_column($response->json('data.navigation'), 'label'));
        $this->assertFalse(collect($response->json('data.navigation'))->contains(fn (array $group): bool => collect($group['links'])->contains(fn (array $link): bool => str_contains($link['url'], '/admin/users'))));
    }

    public function test_users_navigation_requires_both_admin_permissions_and_verification(): void
    {
        $limited = User::factory()->create()->givePermissionTo(Permission::findByName(SyncAccessCatalog::ADMIN_ACCESS, 'web'));
        $this->actingAs($limited)->getJson('/api/v1/account/profile-shell')->assertOk()
            ->assertJsonPath('data.navigation.1.label', __('workspace.resources'))
            ->assertJsonMissing(['url' => route('admin.users.index', absolute: false)]);

        $admin = User::factory()->create()->assignRole(SyncAccessCatalog::ADMIN);
        $this->actingAs($admin)->getJson('/api/v1/account/profile-shell')->assertOk()
            ->assertJsonPath('data.navigation.1.label', __('workspace.administration'))
            ->assertJsonPath('data.navigation.1.links.0.url', route('admin.users.index', absolute: false));

        $unverified = User::factory()->unverified()->create()->assignRole(SyncAccessCatalog::ADMIN);
        $forbidden = $this->actingAs($unverified)->get('/api/v1/account/profile-shell')->assertForbidden()
            ->assertExactJson(['code' => 'forbidden']);
        $this->assertTrue($forbidden->headers->hasCacheControlDirective('no-store'));
    }
}
