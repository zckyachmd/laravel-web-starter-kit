<?php

namespace Tests\Feature\Access;

use App\Actions\Access\SyncAccessCatalog;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

class AccessCatalogTest extends TestCase
{
    use RefreshDatabase;

    public function test_unknown_catalog_is_rejected_before_catalog_writes(): void
    {
        $this->artisan('app:sync', ['catalog' => ['access', 'unknown']])
            ->expectsOutput(__('installer.catalog_unknown'))
            ->assertExitCode(2);

        $this->assertDatabaseCount('roles', 0);
        $this->assertDatabaseCount('users', 0);
    }

    public function test_sync_is_idempotent_and_leaves_custom_permissions_and_users_unchanged(): void
    {
        $this->artisan('app:sync', ['catalog' => ['access']])->assertSuccessful();
        $this->assertDatabaseCount('users', 0);

        $custom = Role::create(['name' => 'reviewer', 'guard_name' => SyncAccessCatalog::GUARD]);
        $permission = Permission::findOrCreate('read-review', SyncAccessCatalog::GUARD);
        $custom->givePermissionTo($permission);

        $reviewer = User::factory()->create();
        $reviewer->assignRole($custom);
        $this->assertTrue($reviewer->can('read-review'));
        $this->assertFalse($reviewer->can(SyncAccessCatalog::ADMIN_ACCESS));

        $this->artisan('app:sync', ['catalog' => ['access']])->assertSuccessful();

        $this->assertDatabaseCount('users', 1);
        $this->assertDatabaseCount('roles', 4);
        $this->assertTrue($reviewer->fresh()->can('read-review'));
        $this->assertFalse($reviewer->fresh()->can(SyncAccessCatalog::ADMIN_ACCESS));
    }

    public function test_protected_role_names_guards_and_deletion_cannot_be_changed(): void
    {
        $this->artisan('app:sync', ['catalog' => ['access']])->assertSuccessful();

        foreach ([SyncAccessCatalog::SUPER_ADMIN, SyncAccessCatalog::ADMIN, SyncAccessCatalog::USER] as $name) {
            foreach (['rename', 'guard', 'delete'] as $operation) {
                $role = Role::query()->where('name', $name)->sole();

                try {
                    match ($operation) {
                        'rename' => $role->update(['name' => 'changed']),
                        'guard' => $role->update(['guard_name' => 'other']),
                        'delete' => $role->delete(),
                    };
                    $this->fail("The installer role {$name} allowed {$operation}.");
                } catch (ValidationException $error) {
                    $this->assertArrayHasKey('role', $error->errors());
                }

                $this->assertDatabaseHas('roles', ['id' => $role->id, 'name' => $name, 'guard_name' => SyncAccessCatalog::GUARD]);
            }
        }

        $custom = Role::create(['name' => 'temporary', 'guard_name' => SyncAccessCatalog::GUARD]);
        $custom->update(['name' => 'renamed']);
        $this->assertSame('renamed', $custom->fresh()->name);
        $custom->delete();
        $this->assertDatabaseMissing('roles', ['id' => $custom->id]);
    }
}
