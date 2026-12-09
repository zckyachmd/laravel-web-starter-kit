<?php

namespace App\Actions\Auth;

use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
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
        $password = $this->validatePassword($input, [
            'password.required' => __('auth.registration.password_required'),
            'password.string' => __('auth.registration.password_required'),
            'password.confirmed' => __('auth.registration.password_confirmed'),
            'password.min' => __('auth.registration.password_min'),
            'password.max' => __('auth.registration.password_max'),
        ]);

        try {
            return User::query()->create([...$identity, 'password' => $password]);
        } catch (UniqueConstraintViolationException $error) {
            $this->throwIdentityConflict($error);
        }
    }

    /** @param array<string, mixed> $input */
    public function reset(User $user, array $input): void
    {
        // The broker holds the account row lock and has validated the token.
        $user->password = $this->validatePassword($input, [
            'password.confirmed' => __('passwords.confirmation_mismatch'),
        ]);
        app(AccountAccess::class)->revoke($user);
    }

    /** @param array<string, mixed> $input */
    public function update(User $user, array $input): void
    {
        $password = $this->validatePassword($input, [
            'password.confirmed' => __('passwords.confirmation_mismatch'),
        ]);

        $this->checkCurrentPassword($user, $input);

        $account = DB::transaction(function () use ($user, $password): User {
            $account = $this->requireCurrentCredentials($user);
            $account->password = $password;
            app(AccountAccess::class)->revoke($account);

            return $account;
        }, 3);

        $this->retainCurrentSession($user, $account);
    }

    /** @param array<string, mixed> $input */
    public function updateProfileInformation(User $user, array $input): void
    {
        $identity = $this->validateIdentity($input, $user);
        $this->checkCurrentPassword($user, $input);

        try {
            $account = DB::transaction(function () use ($user, $identity): User {
                $account = $this->requireCurrentCredentials($user);
                $emailChanged = $identity['email'] !== Str::lower(trim($account->email));
                if ($emailChanged) {
                    app(AccountAccess::class)->revoke($account);
                    $account->email_verified_at = null;
                } else {
                    // A casing-only edit must not overwrite the stored address.
                    unset($identity['email']);
                }

                $account->fill($identity)->save();
                if ($emailChanged && Features::enabled(Features::emailVerification())) {
                    DB::afterCommit(fn () => $account->sendEmailVerificationNotification());
                }

                return $account;
            }, 3);
        } catch (UniqueConstraintViolationException $error) {
            $this->throwIdentityConflict($error);
        }

        if ($account->auth_version !== $user->auth_version) {
            $this->retainCurrentSession($user, $account);
        } else {
            $user->setRawAttributes($account->getAttributes(), true);
        }
    }

    private function retainCurrentSession(User $snapshot, User $account): void
    {
        $snapshot->setRawAttributes($account->getAttributes(), true);
        request()->session()->put('auth.version', $account->auth_version);
        request()->session()->forget('auth.password_confirmed_at');
        request()->session()->regenerate(true);
    }

    private function requireCurrentCredentials(User $snapshot): User
    {
        $account = $snapshot->lockCurrentCredentials();
        abort_unless($account !== null && $account->password === $snapshot->password, 403);

        return $account;
    }

    /** @param array<string, mixed> $input */
    private function checkCurrentPassword(User $user, array $input): void
    {
        $currentPassword = $input['current_password'] ?? null;
        if (! is_string($currentPassword) || strlen($currentPassword) > 72 ||
            str_contains($currentPassword, "\0") || ! Hash::check($currentPassword, $user->password)) {
            throw ValidationException::withMessages(['current_password' => __('auth.password')]);
        }
    }

    private function throwIdentityConflict(UniqueConstraintViolationException $error): never
    {
        $field = match ($error->index) {
            'users_username_unique' => 'username',
            'users_email_unique' => 'email',
            default => throw $error,
        };

        throw ValidationException::withMessages([$field => __('auth.'.$field.'_taken')]);
    }

    /**
     * @param  array<string, mixed>  $input
     * @return array{name: string, username: string, email: string}
     */
    private function validateIdentity(array $input, ?User $user = null): array
    {
        foreach (['username', 'email'] as $field) {
            if (is_string($input[$field] ?? null)) {
                $input[$field] = Str::lower(trim($input[$field]));
            }
        }

        return Validator::make($input, [
            'name' => ['required', 'string', 'max:255'],
            'username' => ['required', 'string', 'min:3', 'max:32', 'regex:/\A[a-z0-9][a-z0-9._-]*\z/', Rule::unique(User::class)->ignore($user?->getKey())],
            'email' => ['required', 'string', 'email', 'max:254', Rule::unique(User::class)->ignore($user?->getKey())],
        ], [
            'username.unique' => __('auth.username_taken'),
            'email.unique' => __('auth.email_taken'),
            ...($user === null ? [
                'name.required' => __('auth.registration.name_required'),
                'name.string' => __('auth.registration.name_required'),
                'name.max' => __('auth.registration.name_max'),
                'username.required' => __('auth.registration.username_required'),
                'username.string' => __('auth.registration.username_required'),
                'username.min' => __('auth.registration.username_min'),
                'username.max' => __('auth.registration.username_max'),
                'username.regex' => __('auth.registration.username_format'),
                'email.required' => __('auth.registration.email_required'),
                'email.string' => __('auth.registration.email_required'),
                'email.email' => __('auth.registration.email_required'),
                'email.max' => __('auth.registration.email_max'),
            ] : []),
        ])->validate();
    }

    /**
     * @param  array<string, mixed>  $input
     * @param  array<string, string>  $messages
     */
    private function validatePassword(array $input, array $messages = []): string
    {
        return Validator::make($input, [
            'password' => ['bail', 'required', 'string', 'confirmed', Password::min(12)->max(72),
                function (string $attribute, string $value, \Closure $fail): void {
                    if (strlen($value) > 72 || str_contains($value, "\0")) {
                        $fail(__('auth.password_bytes'));
                    }
                },
            ],
        ], $messages)->validate()['password'];
    }
}
