<?php

namespace App\Actions\Auth;

use App\Models\User;
use Illuminate\Auth\SessionGuard;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Laravel\Fortify\Fortify;

class AccountSessionGuard extends SessionGuard
{
    public function login(Authenticatable $user, $remember = false): void
    {
        DB::transaction(function () use ($user, $remember): void {
            $account = $user instanceof User ? $user->lockCurrentCredentials() : null;

            if ($account === null || $account->username !== $user->username || $account->password !== $user->getAuthPassword()) {
                throw ValidationException::withMessages([Fortify::username() => __('auth.failed')]);
            }

            parent::login($account, $remember);
        });
    }

    public function user(): ?Authenticatable
    {
        if ($this->loggedOut || $this->user !== null || $this->session->has($this->getName()) || $this->recallAttempted) {
            return parent::user();
        }

        $recaller = $this->recaller();
        if ($recaller === null || ! $recaller->valid() || ! ctype_digit($recaller->id())) {
            return null;
        }

        return DB::transaction(function () use ($recaller): ?Authenticatable {
            $account = User::query()->lockForUpdate()->find($recaller->id());
            if ($account === null || ! $account->is_active) {
                return null;
            }

            return parent::user();
        });
    }

    protected function userFromRecaller($recaller): ?Authenticatable
    {
        if ($this->session->has($this->getName())) {
            return null;
        }

        return parent::userFromRecaller($recaller);
    }
}
