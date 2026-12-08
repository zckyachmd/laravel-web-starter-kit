<?php

namespace App\Actions\Auth;

use App\Models\User;
use Laravel\Fortify\Contracts\UpdatesUserProfileInformation;

class UpdateAccountProfile implements UpdatesUserProfileInformation
{
    public function __construct(private AccountCredentials $credentials) {}

    /** @param array<string, mixed> $input */
    public function update(User $user, array $input): void
    {
        $this->credentials->updateProfileInformation($user, $input);
    }
}
