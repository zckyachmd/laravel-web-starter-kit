<?php

namespace Tests\Feature\Admin;

use App\Actions\Access\SyncAccessCatalog;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

class UserDirectoryTest extends TestCase
{
    use RefreshDatabase;

    public function createApplication()
    {
        $previous = $_ENV;
        $_ENV['APP_REACT_WORKSPACE'] = 'false';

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

    public function test_the_directory_and_details_require_the_specific_read_permission(): void
    {
        $member = User::factory()->create();
        $this->get(route('admin.users.index'))->assertRedirectToRoute('login');

        $limited = User::factory()->create();
        $limited->givePermissionTo(Permission::findByName(SyncAccessCatalog::ADMIN_ACCESS, 'web'));
        $this->actingAs($limited)->get(route('admin.users.index'))->assertForbidden();
        $this->get(route('admin.users.show', ['user' => $member->uuid]))->assertForbidden();
        $this->get(route('dashboard'))->assertOk()->assertDontSee(route('admin.users.index'));
    }

    public function test_admin_can_filter_sort_and_open_details_by_uuid_without_showing_secrets(): void
    {
        $admin = $this->administrator();
        $match = User::factory()->create(['name' => 'Rina Literal Percent%', 'is_active' => false, 'last_login_at' => now()->subDay()]);
        $match->assignRole(SyncAccessCatalog::USER);
        $similar = User::factory()->create(['name' => 'Rina Literal PercentX', 'is_active' => false]);
        $similar->assignRole(SyncAccessCatalog::USER);

        $query = ['q' => 'Percent%', 'status' => 'inactive', 'role' => 'user', 'sort' => 'last_login', 'dir' => 'desc'];
        $this->actingAs($admin)->get(route('admin.users.index', $query))->assertOk()
            ->assertSee($match->name)->assertDontSee($similar->name)
            ->assertSee('aria-sort="descending"', false)
            ->assertSee(route('admin.users.show', ['user' => $match->uuid, ...$query]));
        $this->get(route('admin.users.show', ['user' => $match->uuid, ...$query]))->assertOk()
            ->assertSee($match->email)->assertSee(route('admin.users.index', $query))->assertDontSee($match->password);
        $this->get(route('admin.users.show', ['user' => $match->id]))->assertNotFound();
    }

    public function test_pagination_keeps_only_validated_search_context(): void
    {
        $admin = $this->administrator();
        for ($i = 1; $i <= 12; $i++) {
            User::factory()->create(['name' => sprintf('Directory sample %02d', $i)]);
        }

        $this->actingAs($admin)->get(route('admin.users.index', ['q' => 'Directory sample', 'page' => 2, 'junk' => 'untrusted-value']))
            ->assertOk()->assertSee('Directory sample 11')->assertDontSee('Directory sample 01')->assertDontSee('untrusted-value');
        $this->get(route('admin.users.index', ['q' => 'Directory sample', 'page' => 999]))
            ->assertRedirect(route('admin.users.index', ['q' => 'Directory sample', 'page' => 2]));
        $this->get(route('admin.users.index', ['sort' => ['name']]))->assertRedirectToRoute('admin.users.index');
    }

    public function test_invalid_filter_values_are_removed_without_discarding_the_valid_context(): void
    {
        $admin = $this->administrator();
        $admin->preferences()->create(['locale' => 'id']);
        $match = User::factory()->create(['name' => 'Active directory match']);
        $other = User::factory()->create(['name' => 'Unrelated result']);
        $retained = ['q' => $match->name, 'dir' => 'desc'];
        $index = route('admin.users.index');

        $this->actingAs($admin)->get(route('admin.users.index', [
            ...$retained, 'status' => 'paused', 'sort' => 'invalid', 'per_page' => 500, 'page' => 99,
        ]))->assertRedirect(route('admin.users.index', $retained));
        $this->get(route('admin.users.index', $retained))->assertOk()
            ->assertSee('Sebagian setelan direktori direset')->assertSee($match->name)->assertDontSee($other->name);
        $this->get($index)->assertOk()->assertDontSee('data-user-directory-filter-feedback', false);
    }

    public function test_directory_and_api_canonicalize_the_same_search_and_detail_context(): void
    {
        $admin = $this->administrator();
        $match = User::factory()->create(['name' => 'Canonical fixture']);
        $context = ['q' => $match->name, 'status' => 'active'];
        $untrimmed = urlencode("\u{00A0}{$match->name}\u{3000}");

        $this->actingAs($admin)->get("/api/v1/users?q={$untrimmed}&status=active&dir=%C2%A0")
            ->assertOk()->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.uuid', $match->uuid)
            ->assertJsonPath('query', $context);

        $this->get("/admin/users?q={$untrimmed}&status=active&dir=%C2%A0")
            ->assertOk()->assertSee(route('admin.users.show', ['user' => $match->uuid, ...$context]));
        $this->get("/admin/users/{$match->uuid}?q={$untrimmed}&status=active&dir=%C2%A0")
            ->assertOk()->assertSee(route('admin.users.index', $context));
    }

    public function test_directory_and_api_reject_invalid_encoding_in_the_query(): void
    {
        $admin = $this->administrator();
        $suffix = 'q=%FF&role=user&sort%5B%5D=name&page=3&irrelevant=discard-me';

        $this->actingAs($admin)->get("/api/v1/users?{$suffix}", ['Accept' => 'text/html'])
            ->assertUnprocessable()->assertExactJson([
                'code' => 'invalid_query',
                'invalid_fields' => ['q', 'sort'],
                'canonical_query' => ['role' => 'user'],
            ]);

        $this->getJson("/admin/users?{$suffix}")
            ->assertUnprocessable()->assertJsonStructure(['message', 'errors' => ['q', 'sort']])
            ->assertJsonMissingPath('code');

        $redirect = $this->get("/admin/users?{$suffix}")
            ->assertRedirectToRoute('admin.users.index', ['role' => 'user'])
            ->assertSessionHasErrorsIn('userDirectoryFilters', ['q', 'sort'])
            ->assertSessionMissing('_old_input');
        $cookie = config('session.cookie');
        $this->withCookie($cookie, $redirect->getCookie($cookie)->getValue())
            ->get('/admin/users?role=user')->assertOk()
            ->assertSee('data-user-directory-filter-feedback', false)
            ->assertDontSee('discard-me');
    }

    public function test_directory_uses_real_bilingual_navigation_and_an_empty_state(): void
    {
        $admin = $this->administrator();
        $admin->preferences()->create(['locale' => 'id']);
        $this->actingAs($admin)->get(route('admin.users.index', ['q' => 'missing-account']))
            ->assertOk()->assertSee('Cari pengguna')->assertSee('Tidak ada pengguna yang cocok')->assertSee(route('admin.users.index'));
    }

    private function administrator(): User
    {
        $user = User::factory()->create();
        $user->assignRole(SyncAccessCatalog::ADMIN);

        return $user;
    }
}
