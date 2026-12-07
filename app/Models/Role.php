<?php

namespace App\Models;

use App\Actions\Access\SyncAccessCatalog;
use Illuminate\Validation\ValidationException;
use Spatie\Permission\Models\Role as PermissionRole;

class Role extends PermissionRole
{
    protected static function booted(): void
    {
        static::updating(function (self $role): void {
            if ($role->isStarterRole() && $role->isDirty(['name', 'guard_name'])) {
                throw ValidationException::withMessages(['role' => __('installer.protected_role')]);
            }
        });

        static::deleting(function (self $role): void {
            if ($role->isStarterRole()) {
                throw ValidationException::withMessages(['role' => __('installer.protected_role')]);
            }
        });
    }

    private function isStarterRole(): bool
    {
        return $this->getRawOriginal('guard_name') === SyncAccessCatalog::GUARD
            && in_array($this->getRawOriginal('name'), [
                SyncAccessCatalog::SUPER_ADMIN,
                SyncAccessCatalog::ADMIN,
                SyncAccessCatalog::USER,
            ], true);
    }
}
