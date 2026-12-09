<?php

namespace Tests\Feature\Admin;

use App\Actions\Access\SyncAccessCatalog;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

class UsersApiTest extends TestCase
{
    use RefreshDatabase;

    public function createApplication()
    {
        $previous = $_ENV;
        $_ENV = [
            ...$_ENV,
            'APP_MODE' => 'hybrid',
            'APP_REACT_WORKSPACE' => 'true',
            'AUTH_EMAIL_VERIFICATION' => 'true',
        ];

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

    public function test_each_permission_is_required_on_the_directory_and_api(): void
    {
        $member = User::factory()->create()->assignRole(SyncAccessCatalog::USER);
        $this->assertDeniedOnBothRoutes($member);

        foreach ([SyncAccessCatalog::ADMIN_ACCESS, SyncAccessCatalog::USER_DIRECTORY] as $permission) {
            $limited = User::factory()->create()->givePermissionTo(Permission::findByName($permission, 'web'));
            $this->assertDeniedOnBothRoutes($limited);
        }

        $unverified = User::factory()->unverified()->create()->assignRole(SyncAccessCatalog::ADMIN);
        $this->actingAs($unverified)->get('/api/v1/users', ['Accept' => 'text/html'])
            ->assertForbidden()->assertExactJson(['code' => 'forbidden']);
        $this->get('/admin/users')->assertRedirectToRoute('verification.notice');
    }

    public function test_canonical_detail_keeps_not_found_status_and_uses_the_react_view_for_an_existing_user(): void
    {
        $admin = User::factory()->create()->assignRole(SyncAccessCatalog::ADMIN);
        $member = User::factory()->create();

        $this->withoutVite()->actingAs($admin)->get(route('admin.users.show', ['user' => $member->uuid]))
            ->assertOk()->assertViewIs('pages.workspace-react')->assertDontSee($member->email);
        $this->get(route('admin.users.show', ['user' => (string) Str::uuid()]))->assertNotFound();
    }

    public function test_fortify_session_can_read_the_api_and_a_revoked_session_cannot(): void
    {
        $admin = User::factory()->create(['password' => 'synthetic test passphrase'])->assignRole(SyncAccessCatalog::ADMIN);

        $sessionCookie = config('session.cookie');
        $login = $this->post('/login', ['login' => $admin->username, 'password' => 'synthetic test passphrase'])
            ->assertRedirectToRoute('dashboard')->assertCookie($sessionCookie);
        $this->withCookie($sessionCookie, $login->getCookie($sessionCookie)->getValue());
        Auth::forgetGuards();
        $this->get('/api/v1/users')->assertOk()->assertJsonPath('data.0.uuid', $admin->uuid);

        $admin->forceFill(['auth_version' => $admin->auth_version + 1])->save();
        Auth::forgetGuards();
        $this->get('/api/v1/users')->assertUnauthorized()->assertExactJson(['code' => 'unauthenticated']);
        $this->get('/admin/users')->assertRedirectToRoute('login');
    }

    public function test_losing_a_role_permission_removes_directory_access_without_signing_out(): void
    {
        $this->withoutVite();
        $role = Role::create(['name' => 'directory-reviewer', 'guard_name' => SyncAccessCatalog::GUARD]);
        $directory = Permission::findByName(SyncAccessCatalog::USER_DIRECTORY, SyncAccessCatalog::GUARD);
        $role->givePermissionTo(SyncAccessCatalog::ADMIN_ACCESS, $directory);
        $reviewer = User::factory()->create(['password' => 'synthetic test passphrase'])->assignRole($role);
        $member = User::factory()->create();

        $cookie = config('session.cookie');
        $login = $this->post('/login', ['login' => $reviewer->username, 'password' => 'synthetic test passphrase'])
            ->assertRedirectToRoute('dashboard')->assertCookie($cookie);
        $this->withCookie($cookie, $login->getCookie($cookie)->getValue());

        $list = '/admin/users';
        $detail = $list.'/'.$member->uuid;
        $api = '/api/v1/users';
        $shell = '/api/v1/account/profile-shell';

        Auth::forgetGuards();
        $this->get($list)->assertOk();
        $this->get($detail)->assertOk();
        $this->getJson($api)->assertOk();
        $this->getJson($api.'/'.$member->uuid)->assertOk()->assertJsonPath('data.uuid', $member->uuid);
        $visible = $this->getJson($shell)->assertOk();
        $this->assertContains($list, collect($visible->json('data.navigation'))->pluck('links')->flatten(1)->pluck('url'));
        $this->assertContains($list, array_column($visible->json('data.commands'), 'url'));

        // The existing session survives; only its effective role permissions change.
        $role->revokePermissionTo($directory);
        Auth::forgetGuards();

        $this->get('/dashboard')->assertOk();
        $hidden = $this->getJson($shell)->assertOk()->assertJsonPath('data.account.name', $reviewer->name);
        $this->assertTrue($hidden->headers->hasCacheControlDirective('no-store'));
        $this->assertNotContains($list, collect($hidden->json('data.navigation'))->pluck('links')->flatten(1)->pluck('url'));
        $this->assertNotContains($list, array_column($hidden->json('data.commands'), 'url'));
        $this->get($list)->assertForbidden();
        $this->get($detail)->assertForbidden();
        foreach ([$api, $api.'/'.$member->uuid] as $path) {
            $denied = $this->getJson($path)->assertForbidden()->assertExactJson(['code' => 'forbidden']);
            $this->assertTrue($denied->headers->hasCacheControlDirective('no-store'));
        }

        $role->givePermissionTo($directory);
        Auth::forgetGuards();
        $this->getJson($api.'/'.$member->uuid)->assertOk()->assertJsonPath('data.uuid', $member->uuid);
        $restored = $this->getJson($shell)->assertOk();
        $this->assertContains($list, array_column($restored->json('data.commands'), 'url'));
    }

    public function test_detail_is_read_only_and_uses_the_same_guards_and_cache_policy(): void
    {
        $admin = User::factory()->create()->assignRole(SyncAccessCatalog::ADMIN);
        $member = User::factory()->create(['last_login_at' => null])->assignRole(SyncAccessCatalog::USER);
        $url = '/api/v1/users/'.$member->uuid;

        $guest = $this->get($url, ['Accept' => 'text/html'])
            ->assertUnauthorized()->assertExactJson(['code' => 'unauthenticated']);
        $this->assertTrue($guest->headers->hasCacheControlDirective('no-store'));

        $this->actingAs($member)->get($url, ['Accept' => 'text/html'])
            ->assertForbidden()->assertExactJson(['code' => 'forbidden']);

        $unverified = User::factory()->unverified()->create()->assignRole(SyncAccessCatalog::ADMIN);
        $this->actingAs($unverified)->get($url, ['Accept' => 'text/html'])
            ->assertForbidden()->assertExactJson(['code' => 'forbidden']);

        $response = $this->actingAs($admin)->get($url)->assertOk()->assertExactJson([
            'data' => [
                'uuid' => $member->uuid,
                'name' => $member->name,
                'username' => $member->username,
                'email' => $member->email,
                'is_active' => true,
                'roles' => ['user'],
                'last_login_at' => null,
            ],
        ]);
        $this->assertTrue($response->headers->hasCacheControlDirective('no-store'));

        $this->get('/api/v1/users/'.Str::uuid(), ['Accept' => 'text/html'])
            ->assertNotFound()->assertExactJson(['code' => 'not_found']);
        $this->get('/api/v1/users/not-a-uuid', ['Accept' => 'text/html'])
            ->assertNotFound()->assertExactJson(['code' => 'not_found']);
    }

    public function test_filtered_rows_use_the_wire_allowlist_and_a_stable_last_login_order(): void
    {
        $actor = User::factory()->create()->assignRole(SyncAccessCatalog::SUPER_ADMIN);
        $login = '2026-12-02 09:30:00';
        $first = User::factory()->create(['name' => 'Zed_100%', 'last_login_at' => $login])
            ->assignRole(SyncAccessCatalog::USER, SyncAccessCatalog::ADMIN);
        $second = User::factory()->create(['name' => 'Abby', 'username' => 'abby_100%', 'last_login_at' => $login])
            ->assignRole(SyncAccessCatalog::USER);
        $never = User::factory()->create(['email' => 'never_100%@example.invalid', 'last_login_at' => null])
            ->assignRole(SyncAccessCatalog::USER);
        User::factory()->create(['name' => 'UnescapedX100Y'])->assignRole(SyncAccessCatalog::USER);
        User::factory()->create(['name' => 'Inactive_100%', 'is_active' => false])->assignRole(SyncAccessCatalog::USER);
        User::factory()->create(['name' => 'Unassigned_100%']);

        $response = $this->actingAs($actor)->withSession(['_previous.url' => url('/admin/users')])
            ->get('/api/v1/users?q=%20_100%25%20&status=active&role=user&sort=last_login&per_page=25&page=999&credential=discard-me')
            ->assertOk()
            ->assertExactJson([
                'data' => [
                    ['uuid' => $first->uuid, 'name' => $first->name, 'email' => $first->email,
                        'is_active' => true, 'roles' => ['admin', 'user'], 'last_login_at' => '2026-12-02T09:30:00Z'],
                    ['uuid' => $second->uuid, 'name' => $second->name, 'email' => $second->email,
                        'is_active' => true, 'roles' => ['user'], 'last_login_at' => '2026-12-02T09:30:00Z'],
                    ['uuid' => $never->uuid, 'name' => $never->name, 'email' => $never->email,
                        'is_active' => true, 'roles' => ['user'], 'last_login_at' => null],
                ],
                'pagination' => ['page' => 1, 'per_page' => 25, 'last_page' => 1, 'total' => 3],
                'query' => ['q' => '_100%', 'status' => 'active', 'role' => 'user', 'sort' => 'last_login', 'per_page' => 25],
            ])->assertSessionHas('_previous.url', url('/admin/users'));
        $this->assertTrue($response->headers->hasCacheControlDirective('no-store'));

        $this->get('/api/v1/users?q=_100%25&role=user&status=active&sort=last_login&dir=asc')
            ->assertOk()->assertJsonPath('data.2.uuid', $never->uuid);
    }

    public function test_page_size_bounds_rows_and_past_end_requests_return_the_last_page(): void
    {
        $admin = User::factory()->create()->assignRole(SyncAccessCatalog::ADMIN);
        User::factory()->count(11)->create(['name' => 'Page fixture']);

        $this->actingAs($admin)->get('/api/v1/users?q=Page%20fixture')
            ->assertOk()->assertJsonCount(10, 'data')
            ->assertJsonPath('pagination', ['page' => 1, 'per_page' => 10, 'last_page' => 2, 'total' => 11]);
        $this->get('/api/v1/users?q=Page%20fixture&page=10000')
            ->assertOk()->assertJsonCount(1, 'data')
            ->assertJsonPath('pagination', ['page' => 2, 'per_page' => 10, 'last_page' => 2, 'total' => 11]);
        $this->get('/api/v1/users?q=Missing%20fixture&page=3')
            ->assertOk()->assertExactJson([
                'data' => [],
                'pagination' => ['page' => 1, 'per_page' => 10, 'last_page' => 1, 'total' => 0],
                'query' => ['q' => 'Missing fixture'],
            ]);
    }

    public function test_invalid_queries_return_only_valid_explicit_context_without_pagination(): void
    {
        $admin = User::factory()->create()->assignRole(SyncAccessCatalog::ADMIN);

        $response = $this->actingAs($admin)
            ->get('/api/v1/users?q=%20Rina%20&status=paused&role=user&sort[]=name&dir=&per_page=25&page=3&token=discard-me')
            ->assertUnprocessable()->assertExactJson([
                'code' => 'invalid_query',
                'invalid_fields' => ['status', 'sort'],
                'canonical_query' => ['q' => 'Rina', 'role' => 'user', 'per_page' => 25],
            ]);
        $this->assertTrue($response->headers->hasCacheControlDirective('no-store'));
        $this->get('/api/v1/users?page=10001')
            ->assertUnprocessable()
            ->assertContent('{"code":"invalid_query","invalid_fields":["page"],"canonical_query":{}}');
        $this->get('/api/v1/users?q=%FF&per_page=500')
            ->assertUnprocessable()
            ->assertContent('{"code":"invalid_query","invalid_fields":["q","per_page"],"canonical_query":{}}');
        $this->get('/api/v1/users?q=%20%20&status=&per_page=%20&page=')
            ->assertOk()->assertSee('"query":{}', false);
    }

    private function assertDeniedOnBothRoutes(User $user): void
    {
        $response = $this->actingAs($user)->get('/api/v1/users?sort[]=invalid')
            ->assertForbidden()->assertExactJson(['code' => 'forbidden']);
        $this->assertTrue($response->headers->hasCacheControlDirective('no-store'));
        $this->get('/admin/users')->assertForbidden();
    }
}
