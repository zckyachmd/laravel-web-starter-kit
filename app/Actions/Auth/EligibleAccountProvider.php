<?php

namespace App\Actions\Auth;

use App\Models\User;
use Illuminate\Auth\EloquentUserProvider;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Str;

class EligibleAccountProvider extends EloquentUserProvider
{
    public function retrieveByCredentials(#[\SensitiveParameter] array $credentials): ?Authenticatable
    {
        if (! isset($credentials['email']) && ! isset($credentials['username'])) {
            return null;
        }

        $user = parent::retrieveByCredentials([...$credentials, 'is_active' => true]);
        if (! $user instanceof User) {
            return null;
        }

        foreach (['username', 'email'] as $field) {
            if (isset($credentials[$field]) &&
                (! is_string($user->{$field}) || Str::lower($user->{$field}) !== $credentials[$field])) {
                return null;
            }
        }

        return $user;
    }

    public function retrieveByToken($identifier, #[\SensitiveParameter] $token): ?Authenticatable
    {
        $user = parent::retrieveByToken($identifier, $token);

        return $user instanceof User && $user->is_active ? $user : null;
    }

    public function updateRememberToken(Authenticatable $user, #[\SensitiveParameter] $token): void
    {
        if (! $user instanceof User) {
            return;
        }

        $updated = $this->currentPasswordSnapshot($user)
            ->where($user->getRememberTokenName(), $user->getRawOriginal($user->getRememberTokenName()))
            ->update([$user->getRememberTokenName() => $token]);

        if ($updated === 1) {
            $user->setRememberToken($token);
            $user->syncOriginalAttribute($user->getRememberTokenName());
        }
    }

    public function rehashPasswordIfRequired(Authenticatable $user, #[\SensitiveParameter] array $credentials, bool $force = false): void
    {
        if (! $user instanceof User || (! $force && ! $this->hasher->needsRehash($user->password))) {
            return;
        }

        $hash = $this->hasher->make($credentials['password']);
        if ($this->currentPasswordSnapshot($user)->update([$user->getAuthPasswordName() => $hash]) === 1) {
            $user->forceFill([$user->getAuthPasswordName() => $hash])->syncOriginalAttribute($user->getAuthPasswordName());
        }
    }

    /** @return Builder<User> */
    private function currentPasswordSnapshot(User $user): Builder
    {
        return User::query()->whereKey($user->getKey())
            ->where('uuid', $user->uuid)
            ->where('auth_version', $user->auth_version)
            ->where('is_active', true)
            ->where($user->getAuthPasswordName(), $user->password);
    }
}
