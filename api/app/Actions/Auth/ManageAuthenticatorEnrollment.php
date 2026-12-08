<?php

namespace App\Actions\Auth;

use App\Models\PendingAuthenticatorEnrollment;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Laravel\Fortify\Contracts\TwoFactorAuthenticationProvider;
use Laravel\Fortify\Events\TwoFactorAuthenticationConfirmed;
use Laravel\Fortify\Events\TwoFactorAuthenticationEnabled;
use Laravel\Fortify\Fortify;
use Laravel\Fortify\RecoveryCode;
use Laravel\Fortify\TwoFactorAuthenticationProvider as FortifyProvider;

class ManageAuthenticatorEnrollment
{
    public function __construct(private readonly TwoFactorAuthenticationProvider $provider) {}

    public function start(User $actor, string $sessionId): void
    {
        DB::transaction(function () use ($actor, $sessionId): void {
            $account = $this->lockAccount($actor);
            $pending = $this->query($account, lock: true)
                ?? new PendingAuthenticatorEnrollment(['user_id' => $account->id]);

            if ($pending->exists && $pending->expires_at->isFuture() && $pending->auth_version === $account->auth_version) {
                abort_unless(hash_equals($pending->session_hash, $this->sessionHash($sessionId)), 409, __('account-security.authenticator.other_session'));

                return;
            }

            $pending->nonce = (string) Str::uuid();
            $pending->session_hash = $this->sessionHash($sessionId);
            $pending->auth_version = $account->auth_version;
            $pending->encrypted_secret = Fortify::currentEncrypter()->encrypt(
                $this->provider instanceof FortifyProvider
                    ? $this->provider->generateSecretKey((int) config('fortify-options.two-factor-authentication.secret-length', 16))
                    : $this->provider->generateSecretKey(),
            );
            $pending->encrypted_recovery_codes = null;
            $pending->verified_at = null;
            $pending->expires_at = now()->addMinutes(10);
            $pending->save();
        }, 3);
    }

    public function current(User $actor, string $sessionId): ?PendingAuthenticatorEnrollment
    {
        if ($actor->two_factor_confirmed_at !== null) {
            return null;
        }

        $pending = $this->query($actor);

        return $pending && $this->belongsToSession($pending, $actor, $sessionId) ? $pending : null;
    }

    public function verify(User $actor, string $sessionId, string $nonce, string $code): void
    {
        DB::transaction(function () use ($actor, $sessionId, $nonce, $code): void {
            $account = $this->lockAccount($actor);
            $pending = $this->lockedPending($account, $sessionId, $nonce);

            if ($pending->verified_at !== null) {
                return;
            }

            if (! $this->provider->verify($this->secret($pending), $code)) {
                throw ValidationException::withMessages(['code' => __('account-security.authenticator.invalid_code')])
                    ->errorBag('confirmTwoFactorAuthentication');
            }

            $pending->encrypted_recovery_codes = Fortify::currentEncrypter()->encrypt(
                json_encode(collect(range(1, 8))->map(fn (): string => RecoveryCode::generate())->all(), JSON_THROW_ON_ERROR),
            );
            $pending->verified_at = now();
            $pending->save();
        }, 3);
    }

    public function activate(User $actor, string $sessionId, string $nonce): void
    {
        DB::transaction(function () use ($actor, $sessionId, $nonce): void {
            $account = $this->lockAccount($actor);
            $pending = $this->lockedPending($account, $sessionId, $nonce);
            abort_unless($pending->verified_at !== null && $pending->encrypted_recovery_codes !== null, 409);

            $account->forceFill([
                'two_factor_secret' => $pending->encrypted_secret,
                'two_factor_recovery_codes' => $pending->encrypted_recovery_codes,
                'two_factor_confirmed_at' => now(),
            ]);
            $account->setRememberToken(Str::random(60));
            $account->save();
            $pending->delete();

            DB::afterCommit(static function () use ($account): void {
                TwoFactorAuthenticationEnabled::dispatch($account);
                TwoFactorAuthenticationConfirmed::dispatch($account);
            });
        }, 3);
    }

    public function cancel(User $actor, string $sessionId, string $nonce): void
    {
        DB::transaction(function () use ($actor, $sessionId, $nonce): void {
            $account = $this->lockAccount($actor);
            $pending = $this->query($account, lock: true);
            if ($pending && $pending->auth_version === $account->auth_version
                && hash_equals($pending->session_hash, $this->sessionHash($sessionId))
                && hash_equals($pending->nonce, $nonce)) {
                $pending->delete();
            }
        }, 3);
    }

    public function secret(PendingAuthenticatorEnrollment $pending): string
    {
        return (string) Fortify::currentEncrypter()->decrypt($pending->encrypted_secret);
    }

    /** @return list<string> */
    public function recoveryCodes(PendingAuthenticatorEnrollment $pending): array
    {
        abort_unless($pending->verified_at !== null && $pending->encrypted_recovery_codes !== null, 409);

        /** @var list<string> $codes */
        $codes = json_decode((string) Fortify::currentEncrypter()->decrypt($pending->encrypted_recovery_codes), true, 512, JSON_THROW_ON_ERROR);

        return $codes;
    }

    private function lockAccount(User $actor): User
    {
        $account = $actor->lockCurrentCredentials();
        abort_unless($account instanceof User, 403);
        abort_if($account->two_factor_confirmed_at !== null, 409);

        return $account;
    }

    private function query(User $account, bool $lock = false): ?PendingAuthenticatorEnrollment
    {
        return PendingAuthenticatorEnrollment::query()
            ->where('user_id', $account->id)
            ->when($lock, fn ($query) => $query->lockForUpdate())
            ->first();
    }

    private function lockedPending(User $account, string $sessionId, string $nonce): PendingAuthenticatorEnrollment
    {
        $pending = $this->query($account, lock: true);
        abort_unless($pending && $this->belongsToSession($pending, $account, $sessionId) && hash_equals($pending->nonce, $nonce), 409, __('account-security.authenticator.expired'));

        return $pending;
    }

    private function belongsToSession(PendingAuthenticatorEnrollment $pending, User $account, string $sessionId): bool
    {
        return $pending->expires_at->isFuture()
            && $pending->auth_version === $account->auth_version
            && hash_equals($pending->session_hash, $this->sessionHash($sessionId));
    }

    private function sessionHash(string $sessionId): string
    {
        return hash('sha256', $sessionId);
    }
}
