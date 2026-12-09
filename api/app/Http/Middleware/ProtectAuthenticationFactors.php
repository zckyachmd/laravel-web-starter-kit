<?php

namespace App\Http\Middleware;

use App\Models\PendingAuthenticatorEnrollment;
use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Laravel\Fortify\Features;
use Symfony\Component\HttpFoundation\Response;

class ProtectAuthenticationFactors
{
    public function handle(Request $request, Closure $next): Response
    {
        $name = $request->route()?->getName() ?? '';
        if (! str_starts_with($name, 'two-factor.') && ! str_starts_with($name, 'passkey.')) {
            return $next($request);
        }

        if ($request->routeIs('two-factor.login', 'two-factor.login.store')) {
            $handle = fn (): Response => $this->challenge($request, $next);
            // Serialize code validation and replacement for a single account.
            $response = $request->isMethod('POST') ? DB::transaction($handle, 3) : $handle();
        } elseif ($request->routeIs('passkey.login-options', 'passkey.login')) {
            $response = $this->passkeyCeremony($request, $next, 'login');
        } else {
            $user = $request->user();
            if ($user instanceof User && Features::enabled(Features::emailVerification()) && ! $user->hasVerifiedEmail()) {
                return $request->expectsJson()
                    ? response()->json(['message' => __('auth-screens.screens.verify-email.title')], 403)
                    : redirect()->route('verification.notice');
            }

            // Enrollment must be acknowledged before Fortify's native active columns are written.
            if ($user instanceof User && $request->routeIs('two-factor.enable', 'two-factor.confirm', 'two-factor.qr-code', 'two-factor.secret-key')) {
                $response = $request->expectsJson()
                    ? response()->json(['message' => __('account-security.authenticator.use_account_enrollment')], 409)
                    : to_route('account.security', status: 303);

                return $response->header('Cache-Control', 'private, no-store');
            }

            if ($user instanceof User && $request->routeIs('two-factor.recovery-codes', 'two-factor.regenerate-recovery-codes')) {
                $response = $request->expectsJson()
                    ? response()->json(['message' => __('account-security.recovery.use_dialog')], 409)
                    : to_route('account.security.recovery', status: 303);

                return $response->header('Cache-Control', 'private, no-store');
            }

            $webRemoval = ! $request->expectsJson() && $request->routeIs('two-factor.disable', 'passkey.destroy');
            if ($webRemoval) {
                $request->validate(['confirmed' => ['accepted']]);
            }

            $handle = function () use ($name, $next, $request): Response {
                return match ($name) {
                    'passkey.registration-options', 'passkey.store' => $this->passkeyCeremony($request, $next, 'registration'),
                    'passkey.confirm-options', 'passkey.confirm' => $this->passkeyCeremony($request, $next, 'confirm'),
                    default => $next($request),
                };
            };

            $response = $user instanceof User && ! $request->isMethodSafe()
                ? DB::transaction(function () use ($handle, $request, $user): Response {
                    $account = $user->lockCurrentCredentials();
                    abort_unless($account instanceof User, 403);
                    $response = $handle();
                    if ($request->routeIs('two-factor.disable') && $response->getStatusCode() < 400) {
                        PendingAuthenticatorEnrollment::query()->where('user_id', $account->id)->delete();
                        $account->setRememberToken(Str::random(60));
                        $account->save();
                    }

                    return $response;
                }, 3)
                : $handle();

            if ($webRemoval && $response->isRedirection() && in_array($request->session()->get('status'), ['two-factor-authentication-disabled', 'passkey-deleted'], true)) {
                $response = to_route('account.security', status: 303);
            }
        }

        $response->headers->set('Cache-Control', 'private, no-store');

        return $response;
    }

    private function challenge(Request $request, Closure $next): Response
    {
        $snapshot = $request->session()->get('auth.factor_challenge');
        $id = $request->session()->get('login.id');
        $user = is_int($id) || is_string($id)
            ? User::query()->when($request->isMethod('POST'), fn ($query) => $query->lockForUpdate())->find($id)
            : null;
        if (! $user instanceof User || ! $user->is_active || ! $user->two_factor_confirmed_at
            || ! is_array($snapshot) || ($snapshot['expires'] ?? 0) < now()->timestamp
            || ($snapshot['version'] ?? null) !== $user->auth_version
            || ! hash_equals((string) ($snapshot['secret'] ?? ''), hash('sha256', (string) $user->two_factor_secret))) {
            $request->session()->forget(['login.id', 'login.remember', 'auth.factor_challenge']);

            return redirect()->route('login');
        }

        if ($request->isMethod('POST')) {
            $request->validate([
                'code' => ['nullable', 'required_without:recovery_code', 'prohibits:recovery_code', 'regex:/\A[0-9]{6}\z/'],
                'recovery_code' => ['nullable', 'required_without:code', 'string', 'max:64'],
            ], [
                'code.required_without' => __('auth.challenge.code_format'),
                'code.regex' => __('auth.challenge.code_format'),
                'code.prohibits' => __('auth.challenge.choose_one'),
                'recovery_code.required_without' => __('auth.challenge.recovery_format'),
                'recovery_code.string' => __('auth.challenge.recovery_format'),
                'recovery_code.max' => __('auth.challenge.recovery_format'),
            ]);
        }

        $response = $next($request);
        if (! $request->session()->has('login.id')) {
            $request->session()->forget('auth.factor_challenge');
        }

        return $response;
    }

    private function passkeyCeremony(Request $request, Closure $next, string $purpose): Response
    {
        $key = 'auth.passkey_expires.'.$purpose;
        if ($request->isMethod('POST') && $request->session()->pull($key, 0) < now()->timestamp) {
            return response()->json(['message' => __('auth-screens.passkey.expired')], 422);
        }

        $response = $next($request);
        if ($request->isMethodSafe() && $response->isSuccessful()) {
            $request->session()->put($key, now()->addMinutes(2)->timestamp);
        }

        return $response;
    }
}
