<?php

namespace App\Actions\Auth;

use App\Models\User;
use Illuminate\Contracts\Auth\CanResetPassword;

final readonly class ResetTokenIdentity implements CanResetPassword
{
    private string $key;

    public function __construct(private User $user)
    {
        $this->key = hash('sha256', json_encode([
            $user->uuid,
            $user->auth_version,
            $user->email,
        ], JSON_THROW_ON_ERROR));
    }

    public function getEmailForPasswordReset(): string
    {
        return $this->key;
    }

    public function sendPasswordResetNotification(#[\SensitiveParameter] $token): void
    {
        $this->user->sendPasswordResetNotification($token);
    }
}
