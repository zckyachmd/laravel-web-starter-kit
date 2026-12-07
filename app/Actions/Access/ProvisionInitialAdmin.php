<?php

namespace App\Actions\Access;

use App\Actions\Auth\AccountCredentials;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use SensitiveParameter;
use Spatie\Permission\Models\Role;

class ProvisionInitialAdmin
{
    public function __construct(private readonly AccountCredentials $credentials) {}

    public function exists(): bool
    {
        return User::query()->role(SyncAccessCatalog::SUPER_ADMIN, SyncAccessCatalog::GUARD)->exists();
    }

    /** @param  array<string, mixed>  $input */
    public function __invoke(#[SensitiveParameter] array $input): ?User
    {
        return DB::transaction(function () use ($input): ?User {
            $role = Role::query()
                ->where('name', SyncAccessCatalog::SUPER_ADMIN)
                ->where('guard_name', SyncAccessCatalog::GUARD)
                ->lockForUpdate()
                ->firstOrFail();

            // Never re-enable, reset, or provision around an existing administrator.
            if ($this->exists()) {
                return null;
            }

            $user = $this->credentials->create($input);

            // A trusted operator supplies this address directly at the local console.
            $user->forceFill(['email_verified_at' => now()])->save();
            $user->assignRole($role);

            return $user;
        }, 3);
    }
}
