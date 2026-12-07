<?php

namespace Tests\Feature;

use App\Actions\Access\SyncAccessCatalog;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

class UserDirectoryTest extends TestCase
{
    use RefreshDatabase;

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
