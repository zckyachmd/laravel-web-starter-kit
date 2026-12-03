<?php

namespace App\Actions\Auth;

use App\Models\User;
use Illuminate\Auth\EloquentUserProvider;
use Illuminate\Contracts\Auth\Authenticatable;

class EligibleAccountProvider extends EloquentUserProvider
{
    public function retrieveByCredentials(#[\SensitiveParameter] array $credentials): ?Authenticatable
    {
        if (! isset($credentials['email']) && ! isset($credentials['username'])) {
            return null;
        }

        return parent::retrieveByCredentials([...$credentials, 'is_active' => true]);
    }

    public function retrieveByToken($identifier, #[\SensitiveParameter] $token): ?Authenticatable
    {
        $user = parent::retrieveByToken($identifier, $token);

        return $user instanceof User && $user->is_active ? $user : null;
    }
}
