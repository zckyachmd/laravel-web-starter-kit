<?php

namespace App\Actions\Auth;

use App\Models\User;
use Illuminate\Auth\Passwords\PasswordBroker;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;

class AccountAccess
{
    public function setActive(User $user, bool $active): void
    {
        DB::transaction(function () use ($user, $active): void {
            $account = User::query()->lockForUpdate()->findOrFail($user->getKey());
            if ($account->is_active === $active) {
                return;
            }

            $account->is_active = $active;
            $this->revoke($account);
            DB::afterCommit(fn () => Log::info('auth.account.active_changed', [
                'user_uuid' => $account->uuid,
                'active' => $active,
            ]));
        }, 3);
    }

    /**
     * The caller holds the account row lock inside a transaction.
     */
    public function revoke(User $account): void
    {
        $this->passwordBroker()->deleteToken($account);
        $account->auth_version++;
        $account->setRememberToken(Str::random(60));
        $account->save();
    }

    public function passwordBroker(): PasswordBroker
    {
        $broker = Password::broker('users');
        if (! $broker instanceof PasswordBroker) {
            throw new \LogicException('Account lifecycle requires the Laravel password broker.');
        }

        return $broker;
    }
}
