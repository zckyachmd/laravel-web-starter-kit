<?php

namespace Tests\Feature\Foundation;

use App\Actions\Access\SyncAccessCatalog;
use App\Actions\Auth\AccountAccess;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Testing\PendingCommand;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class InstallApplicationTest extends TestCase
{
    use RefreshDatabase;

    public function test_database_seed_adds_catalog_but_no_account_and_preserves_other_roles(): void
    {
        $this->seed();
        $existing = Role::findOrCreate('reviewer', SyncAccessCatalog::GUARD);
        $this->seed();

        $this->assertDatabaseCount('users', 0);
        $this->assertDatabaseCount('roles', 4);
        $this->assertDatabaseHas('roles', ['id' => $existing->id, 'name' => 'reviewer']);
        $this->assertDatabaseHas('permissions', ['name' => SyncAccessCatalog::ADMIN_ACCESS, 'guard_name' => 'web']);
        $this->assertFalse(config('permission.teams'));
    }

    public function test_it_creates_an_initial_admin_and_reruns_do_not_change_credentials(): void
    {
        $password = Str::random(24);
        $this->install('ADMIN.LOCAL', 'ADMIN@example.test', $password, $password)
            ->expectsOutput(__('installer.created'))
            ->assertSuccessful();

        $admin = User::query()->sole();
        $this->assertSame('admin.local', $admin->username);
        $this->assertSame('admin@example.test', $admin->email);
        $this->assertTrue($admin->hasVerifiedEmail());
        $this->assertTrue(Hash::check($password, $admin->password));
        $this->assertTrue($admin->hasRole(SyncAccessCatalog::SUPER_ADMIN));
        $this->assertTrue($admin->can(SyncAccessCatalog::ADMIN_ACCESS));
        $this->assertInstallerLockIsFree();

        $this->artisan('app:install', ['--no-interaction' => true])
            ->expectsOutput(__('installer.already_provisioned'))
            ->assertSuccessful();
        $this->assertSame($admin->password, $admin->fresh()->password);
        $this->assertDatabaseCount('users', 1);
        $this->post('/login', ['login' => 'admin.local', 'password' => $password])->assertRedirectToRoute('dashboard');
        $this->assertAuthenticatedAs($admin);
    }

    public function test_install_cannot_reconnect_during_setup_and_releases_its_mysql_lock_on_failure(): void
    {
        $this->mock(SyncAccessCatalog::class, function ($catalog): void {
            $catalog->shouldReceive('__invoke')->once()->andReturnUsing(fn () => DB::connection()->reconnect());
        });

        $this->artisan('app:install', ['--no-interaction' => true])
            ->expectsOutput(__('installer.database_unavailable'))
            ->assertFailed();

        $this->assertInstallerLockIsFree();
        $this->assertDatabaseCount('users', 0);
    }

    public function test_install_will_not_recover_or_bypass_a_disabled_initial_admin(): void
    {
        $password = Str::random(24);
        $this->install('first.admin', 'first@example.test', $password, $password)->assertSuccessful();
        $admin = User::query()->sole();
        app(AccountAccess::class)->setActive($admin, false);
        $disabled = $admin->fresh();
        $this->assertFalse($disabled->is_active);
        $credentialState = $disabled->only(['username', 'email', 'email_verified_at', 'password', 'auth_version', 'remember_token']);

        $this->artisan('app:install', ['--no-interaction' => true])
            ->expectsOutput(__('installer.already_provisioned'))
            ->assertSuccessful();

        $this->assertDatabaseCount('users', 1);
        $after = User::role(SyncAccessCatalog::SUPER_ADMIN, SyncAccessCatalog::GUARD)->sole();
        $this->assertTrue($after->is($disabled));
        $this->assertFalse($after->is_active);
        $this->assertEquals($credentialState, $after->only(array_keys($credentialState)));
        $this->postJson('/login', ['login' => $after->username, 'password' => $password])->assertUnprocessable();
        $this->assertGuest();
    }

    public function test_missing_application_key_stops_before_creating_an_account(): void
    {
        config(['app.key' => null]);

        $this->artisan('app:install')
            ->expectsOutput(__('installer.key_required'))
            ->assertFailed();

        $this->assertDatabaseCount('users', 0);
    }

    public function test_noninteractive_install_never_creates_a_default_account(): void
    {
        $this->artisan('app:install', ['--no-interaction' => true])
            ->expectsOutput(__('installer.interactive_required'))
            ->assertFailed();

        $this->assertDatabaseCount('users', 0);
    }

    public function test_existing_user_is_not_promoted_and_password_confirmation_is_required(): void
    {
        $user = User::factory()->create(['username' => 'admin.local']);
        $password = Str::random(24);
        $this->install('ADMIN.LOCAL', 'other@example.test', $password, $password)->assertFailed();
        $this->install('first.admin', 'new@example.test', $password, Str::random(24))->assertFailed();

        $this->assertFalse($user->fresh()->hasRole(SyncAccessCatalog::SUPER_ADMIN));
        $this->assertDatabaseCount('users', 1);
    }

    public function test_public_only_install_succeeds_without_creating_an_admin(): void
    {
        config(['app.mode' => 'public']);

        $this->artisan('app:install', ['--no-interaction' => true])
            ->expectsOutput(__('installer.public_only'))
            ->assertSuccessful();

        $this->assertDatabaseCount('users', 0);
        $this->assertDatabaseHas('roles', ['name' => SyncAccessCatalog::SUPER_ADMIN, 'guard_name' => 'web']);
    }

    private function assertInstallerLockIsFree(): void
    {
        $lock = substr('starter-kit:install:'.hash('sha256', DB::connection()->getDatabaseName()), 0, 64);
        $state = DB::selectOne('SELECT IS_FREE_LOCK(?) AS available', [$lock], false);
        $this->assertSame(1, (int) $state->available);
    }

    private function install(string $username, string $email, string $password, string $confirmation): PendingCommand
    {
        return $this->artisan('app:install')
            ->expectsQuestion(__('installer.name'), 'First Admin')
            ->expectsQuestion(__('installer.username'), $username)
            ->expectsQuestion(__('installer.email'), $email)
            ->expectsQuestion(__('installer.password'), $password)
            ->expectsQuestion(__('installer.password_confirmation'), $confirmation);
    }
}
