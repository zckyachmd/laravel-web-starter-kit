<?php

namespace App\Actions\Auth;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;
use Laravel\Fortify\Contracts\CreatesNewUsers;
use Laravel\Fortify\Contracts\ResetsUserPasswords;
use Laravel\Fortify\Contracts\UpdatesUserPasswords;
use Laravel\Fortify\Features;

class AccountCredentials implements CreatesNewUsers, ResetsUserPasswords, UpdatesUserPasswords
{
    /** @param array<string, mixed> $input */
    public function create(array $input): User
    {
        $identity = $this->validateIdentity($input);
        $password = $this->validatePassword($input);

        return User::query()->create([...$identity, 'password' => $password])->refresh();
    }

    /** @param array<string, mixed> $input */
    public function reset(User $user, array $input): void
    {
        $password = $this->validatePassword($input);

        DB::transaction(function () use ($user, $input, $password): void {
            $account = User::query()->lockForUpdate()->findOrFail($user->getKey());
            $token = $input['token'] ?? null;
            if (! $account->is_active || $account->email !== $user->email ||
                ! is_string($token) || ! app(AccountAccess::class)->passwordBroker()->tokenExists($account, $token)) {
                throw ValidationException::withMessages(['email' => __('passwords.token')]);
            }

            $account->password = $password;
            app(AccountAccess::class)->revoke($account);
        }, 3);

        $user->refresh();
    }

    /** @param array<string, mixed> $input */
    public function update(User $user, array $input): void
    {
        $password = $this->validatePassword($input);

        $version = DB::transaction(function () use ($user, $input, $password): int {
            $account = $this->lockCurrentAccount($user, $input);
            $account->password = $password;
            app(AccountAccess::class)->revoke($account);

            return $account->auth_version;
        }, 3);

        request()->session()->put('auth.version', $version);
        request()->session()->forget('auth.password_confirmed_at');
        request()->session()->regenerate(true);
        $user->refresh();
    }

    /** @param array<string, mixed> $input */
    public function updateProfileInformation(User $user, array $input): void
    {
        $identity = $this->validateIdentity($input, $user);

        $emailChanged = DB::transaction(function () use ($user, $identity, $input): bool {
            $account = $this->lockCurrentAccount($user, $input);
            $emailChanged = $account->email !== $identity['email'];
            if ($emailChanged) {
                app(AccountAccess::class)->passwordBroker()->deleteToken($account);
                $account->email_verified_at = null;
            }

            $account->fill($identity)->save();

            return $emailChanged;
        }, 3);

        $user->refresh();
        if ($emailChanged && Features::enabled(Features::emailVerification())) {
            $user->sendEmailVerificationNotification();
        }
    }

    /** @param array<string, mixed> $input */
    private function lockCurrentAccount(User $user, array $input): User
    {
        $account = User::query()->lockForUpdate()->findOrFail($user->getKey());
        abort_unless($account->is_active && $account->auth_version === $user->auth_version, 403);

        $currentPassword = $input['current_password'] ?? null;
        if (! is_string($currentPassword) || strlen($currentPassword) > 72 ||
            str_contains($currentPassword, "\0") || ! Hash::check($currentPassword, $account->password)) {
            throw ValidationException::withMessages(['current_password' => __('auth.password')]);
        }

        return $account;
    }

    /**
     * @param  array<string, mixed>  $input
     * @return array{name: string, username: string, email: string}
     */
    private function validateIdentity(array $input, ?User $user = null): array
    {
        return Validator::make($input, [
            'name' => ['required', 'string', 'max:255'],
            'username' => ['required', 'string', 'min:3', 'max:32', 'regex:/\A[a-z0-9][a-z0-9._-]*\z/', Rule::unique(User::class)->ignore($user?->getKey())],
            'email' => ['required', 'string', 'email', 'max:254', Rule::unique(User::class)->ignore($user?->getKey())],
        ])->validate();
    }

    /** @param array<string, mixed> $input */
    private function validatePassword(array $input): string
    {
        return Validator::make($input, [
            'password' => ['bail', 'required', 'string', 'confirmed', Password::min(12)->max(72),
                function (string $attribute, string $value, \Closure $fail): void {
                    if (strlen($value) > 72 || str_contains($value, "\0")) {
                        $fail(__('auth.password_bytes'));
                    }
                },
            ],
        ])->validate()['password'];
    }
}
