<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\MassPrunable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/** @property Carbon $expires_at */
#[Fillable(['user_id'])]
#[Hidden(['encrypted_secret', 'encrypted_recovery_codes', 'session_hash', 'nonce'])]
class PendingAuthenticatorEnrollment extends Model
{
    use MassPrunable;

    /** @return Builder<static> */
    public function prunable(): Builder
    {
        return static::query()->where('expires_at', '<=', now());
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'auth_version' => 'integer',
            'verified_at' => 'datetime',
            'expires_at' => 'datetime',
        ];
    }
}
