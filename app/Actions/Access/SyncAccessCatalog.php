<?php

namespace App\Actions\Access;

use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class SyncAccessCatalog
{
    public const GUARD = 'web';

    public const SUPER_ADMIN = 'super-admin';

    public const ADMIN = 'admin';

    public const USER = 'user';

    public const ADMIN_ACCESS = 'access-admin';

    public function __invoke(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        DB::transaction(function (): void {
            $entry = Permission::findOrCreate(self::ADMIN_ACCESS, self::GUARD);

            foreach ([self::SUPER_ADMIN, self::ADMIN, self::USER] as $name) {
                $role = Role::findOrCreate($name, self::GUARD);

                if ($name !== self::USER && ! $role->hasPermissionTo($entry)) {
                    $role->givePermissionTo($entry);
                }
            }
        }, 3);

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}
