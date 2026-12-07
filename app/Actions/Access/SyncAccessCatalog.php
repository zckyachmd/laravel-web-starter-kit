<?php

namespace App\Actions\Access;

use App\Models\Role;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;

class SyncAccessCatalog
{
    public const GUARD = 'web';

    public const SUPER_ADMIN = 'super-admin';

    public const ADMIN = 'admin';

    public const USER = 'user';

    public const ADMIN_ACCESS = 'access-admin';

    public const USER_DIRECTORY = 'users.view';

    public function __invoke(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        DB::transaction(function (): void {
            $access = [
                Permission::findOrCreate(self::ADMIN_ACCESS, self::GUARD),
                Permission::findOrCreate(self::USER_DIRECTORY, self::GUARD),
            ];

            foreach ([self::SUPER_ADMIN, self::ADMIN, self::USER] as $name) {
                $role = Role::findOrCreate($name, self::GUARD);

                if ($name !== self::USER) {
                    foreach ($access as $entry) {
                        if (! $role->hasPermissionTo($entry)) {
                            $role->givePermissionTo($entry);
                        }
                    }
                }
            }
        }, 3);

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}
