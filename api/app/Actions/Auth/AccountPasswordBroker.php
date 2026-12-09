<?php

namespace App\Actions\Auth;

use App\Models\User;
use Closure;
use Illuminate\Auth\Events\PasswordResetLinkSent;
use Illuminate\Auth\Passwords\PasswordBroker;
use Illuminate\Contracts\Auth\CanResetPassword;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;

class AccountPasswordBroker extends PasswordBroker
{
    public function sendResetLink(#[\SensitiveParameter] array $credentials, ?Closure $callback = null): string
    {
        return $this->timebox->call(function () use ($credentials, $callback): string {
            $snapshot = $this->getUser($credentials);
            if (! $snapshot instanceof User) {
                return self::INVALID_USER;
            }

            return DB::transaction(function () use ($snapshot, $callback): string {
                $account = $snapshot->lockCurrentCredentials();
                if ($account === null) {
                    return self::INVALID_USER;
                }

                $identity = new ResetTokenIdentity($account);
                if ($this->tokens->recentlyCreatedToken($identity)) {
                    return self::RESET_THROTTLED;
                }

                $token = $this->tokens->create($identity);
                DB::afterCommit(function () use ($account, $token, $callback): void {
                    if ($callback !== null) {
                        $callback($account, $token);

                        return;
                    }

                    try {
                        $account->sendPasswordResetNotification($token);
                    } catch (TransportExceptionInterface $error) {
                        Log::warning('auth.reset_mail_failed', ['exception_type' => $error::class]);

                        return;
                    }

                    $this->events?->dispatch(new PasswordResetLinkSent($account));
                });

                return self::RESET_LINK_SENT;
            }, 3);
        }, $this->timeboxDuration);
    }

    public function reset(#[\SensitiveParameter] array $credentials, Closure $callback): string
    {
        Validator::validate($credentials, ['token' => ['required', 'string', 'max:255']]);

        return $this->timebox->call(function ($timebox) use ($credentials, $callback): string {
            $snapshot = $this->getUser($credentials);
            if (! $snapshot instanceof User) {
                return self::INVALID_USER;
            }

            $status = DB::transaction(function () use ($snapshot, $credentials, $callback): string {
                $account = $snapshot->lockCurrentCredentials();
                if ($account === null || ! $this->tokenExists($account, $credentials['token'])) {
                    return self::INVALID_TOKEN;
                }

                $identity = new ResetTokenIdentity($account);
                $callback($account, $credentials['password']);
                $this->tokens->delete($identity);

                return self::PASSWORD_RESET;
            }, 3);

            if ($status === self::PASSWORD_RESET) {
                $timebox->returnEarly();
            }

            return $status;
        }, $this->timeboxDuration);
    }

    public function previewResetEmail(mixed $email, #[\SensitiveParameter] mixed $token): ?string
    {
        return $this->timebox->call(function () use ($email, $token): ?string {
            if (! is_string($email) || $email === '' || strlen($email) > 254
                || ! is_string($token) || $token === '' || strlen($token) > 255) {
                return null;
            }

            $account = $this->getUser(['email' => Str::lower(trim($email))]);

            return $account instanceof User && $this->tokenExists($account, $token)
                ? $account->getEmailForPasswordReset()
                : null;
        }, $this->timeboxDuration);
    }

    public function createToken(CanResetPassword $user): string
    {
        $account = $this->account($user);

        return DB::transaction(function () use ($account): string {
            $current = $account->lockCurrentCredentials();
            if ($current === null) {
                throw new \InvalidArgumentException('The account credentials are no longer current.');
            }

            return $this->tokens->create(new ResetTokenIdentity($current));
        }, 3);
    }

    public function deleteToken(CanResetPassword $user): void
    {
        $this->tokens->delete(new ResetTokenIdentity($this->account($user)));
    }

    public function tokenExists(CanResetPassword $user, #[\SensitiveParameter] $token): bool
    {
        return $this->tokens->exists(new ResetTokenIdentity($this->account($user)), $token);
    }

    private function account(CanResetPassword $user): User
    {
        if (! $user instanceof User) {
            throw new \InvalidArgumentException('The users broker requires an application account.');
        }

        return $user;
    }
}
