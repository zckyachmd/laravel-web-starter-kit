<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Fortify\Features;

#[Fillable(['name', 'username', 'email', 'password'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable implements MustVerifyEmail
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, HasUuids, Notifiable;

    protected $attributes = ['is_active' => true, 'auth_version' => 0];

    public function sendEmailVerificationNotification(): void
    {
        if (Features::enabled(Features::emailVerification())) {
            parent::sendEmailVerificationNotification();
        }
    }

    /**
     * Call inside the authentication mutation transaction.
     */
    public function lockCurrentCredentials(): ?self
    {
        $account = self::query()->lockForUpdate()->find($this->getKey());

        return $account !== null
            && $account->is_active
            && $account->uuid === $this->uuid
            && $account->email === $this->email
            && $account->auth_version === $this->auth_version ? $account : null;
    }

    public function uniqueIds(): array
    {
        return ['uuid'];
    }

    public function getRouteKeyName(): string
    {
        return 'uuid';
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
            'auth_version' => 'integer',
            'last_login_at' => 'datetime',
        ];
    }
}
