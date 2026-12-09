<?php

namespace App\Http\Controllers\Auth;

use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Laravel\Fortify\Actions\GenerateNewRecoveryCodes;
use Laravel\Passkeys\Passkey;

class AuthenticationFactorsController
{
    private const RECOVERY_REVEAL = 'account.recovery.reveal';

    public function __invoke(Request $request): Response
    {
        $user = $this->account($request);

        return config('app.react_workspace') === true && $request->routeIs('account.security')
            ? response()->view('pages.workspace-react')
            : $this->page($user);
    }

    public function summary(Request $request): JsonResponse
    {
        $user = $this->account($request);

        $passkeysAvailable = Route::has('passkey.store');

        return response()->json(['data' => [
            'authenticator_confirmed' => Route::has('two-factor.enable') ? $user->two_factor_confirmed_at !== null : null,
            'passkeys_available' => $passkeysAvailable,
            'passkeys' => $passkeysAvailable ? $this->passkeys($user)->map(fn (Passkey $key): array => [
                'id' => (string) $key->getKey(),
                'name' => $key->name,
                'created_at' => $key->created_at?->toAtomString(),
                'last_used_at' => $key->last_used_at?->toAtomString(),
            ])->all() : [],
            'device_sessions_available' => Route::has('account.security.sessions'),
            'password_update_available' => Route::has('account.password.edit'),
        ]]);
    }

    public function showPasskeySetup(Request $request): Response
    {
        $account = $this->account($request);

        return config('app.react_workspace') === true
            ? response()->view('pages.workspace-react')
            : $this->page($account, overlay: 'passkey-setup');
    }

    public function confirmAuthenticatorDisable(Request $request): Response
    {
        $user = $this->activeAuthenticator($request);

        return config('app.react_workspace') === true
            ? response()->view('pages.workspace-react')
            : $this->page($user, overlay: 'disable-authenticator');
    }

    public function confirmPasskeyRemoval(Request $request, string $passkeyId): Response
    {
        $user = $this->account($request);
        $target = $user->passkeys()->select(['id', 'name'])->findOrFail($passkeyId);

        if (config('app.react_workspace') === true) {
            return response()->view('pages.workspace-react');
        }

        return $this->page($user, overlay: 'remove-passkey', removal: ['id' => $target->id, 'name' => $target->name]);
    }

    public function factorConfirmation(Request $request): JsonResponse
    {
        $user = $this->account($request);

        if ($request->query('factor') === 'authenticator') {
            abort_unless(Route::has('two-factor.disable'), 404);
            $this->activeAuthenticator($request);

            return response()->json(['data' => [
                'factor' => 'authenticator',
                'action' => route('two-factor.disable', absolute: false),
                'name' => null,
            ]]);
        }

        $passkeyId = $request->query('passkey_id');
        abort_unless($request->query('factor') === 'passkey' && Route::has('passkey.destroy')
            && is_string($passkeyId) && ctype_digit($passkeyId), 404);
        $target = $user->passkeys()->select(['id', 'name'])->findOrFail($passkeyId);

        return response()->json(['data' => [
            'factor' => 'passkey',
            'action' => route('passkey.destroy', $target, absolute: false),
            'name' => $target->name,
        ]]);
    }

    public function showRecovery(Request $request): Response
    {
        $user = $this->activeAuthenticator($request);
        $grant = $request->session()->pull(self::RECOVERY_REVEAL);
        if (config('app.react_workspace') === true) {
            return response()->view('pages.workspace-react');
        }

        $revealed = is_array($grant) && ($grant['owner'] ?? null) === $user->uuid;

        return $this->page($user, overlay: 'recovery', codes: $revealed ? array_values($user->recoveryCodes()) : null, rotated: $revealed && ($grant['rotated'] ?? false) === true);
    }

    public function revealRecovery(Request $request): RedirectResponse|JsonResponse
    {
        $user = $this->activeAuthenticator($request);
        if ($request->routeIs('api.v1.account.security.recovery.reveal')) {
            return response()->json(['data' => ['codes' => array_values($user->recoveryCodes())]]);
        }

        $request->session()->flash(self::RECOVERY_REVEAL, ['owner' => $user->uuid]);

        return to_route('account.security.recovery', status: 303);
    }

    public function confirmRecoveryReplacement(Request $request): Response
    {
        $user = $this->activeAuthenticator($request);

        return config('app.react_workspace') === true
            ? response()->view('pages.workspace-react')
            : $this->page($user, overlay: 'replace-recovery');
    }

    public function replaceRecovery(Request $request, GenerateNewRecoveryCodes $generate): RedirectResponse|Response
    {
        $user = $this->activeAuthenticator($request);
        $request->validate(['confirmed' => ['accepted']]);

        DB::transaction(function () use ($user, $generate): void {
            $locked = $user->lockCurrentCredentials();
            abort_unless($locked instanceof User && $locked->two_factor_secret && $locked->two_factor_confirmed_at !== null, 403);

            $generate($locked);
        }, 3);

        if ($request->routeIs('api.v1.account.security.recovery.replace')) {
            $request->session()->forget(self::RECOVERY_REVEAL);

            return response()->noContent();
        }

        $request->session()->flash(self::RECOVERY_REVEAL, ['owner' => $user->uuid, 'rotated' => true]);

        return to_route('account.security.recovery', status: 303);
    }

    /**
     * @param  array{id: int, name: string}|null  $removal
     * @param  list<string>|null  $codes
     * @param  array{step: string, nonce: string, secret: string|null, qr: string|null, codes: list<string>|null}|null  $wizard
     */
    public function page(User $user, ?string $overlay = null, ?array $codes = null, bool $rotated = false, ?array $wizard = null, ?array $removal = null): Response
    {
        return response()->view('pages.account.security.index', [
            'user' => $user,
            'totp' => Route::has('two-factor.enable'),
            'passkeys' => Route::has('passkey.store')
                ? $this->passkeys($user)
                : null,
            'overlay' => $overlay,
            'codes' => $codes,
            'rotated' => $rotated,
            'wizard' => $wizard,
            'removal' => $removal,
        ])->header('Cache-Control', 'private, no-store')->header('Referrer-Policy', 'no-referrer');
    }

    /** @return Collection<int, Passkey> */
    private function passkeys(User $user): Collection
    {
        return $user->passkeys()->select(['id', 'name', 'user_id', 'created_at', 'last_used_at'])->latest('id')->limit(100)->get();
    }

    private function account(Request $request): User
    {
        $user = $request->user();
        abort_unless($user instanceof User, 403);

        return $user;
    }

    private function activeAuthenticator(Request $request): User
    {
        $user = $this->account($request)->fresh();
        abort_unless($user instanceof User && $user->two_factor_secret && $user->two_factor_confirmed_at !== null, 404);

        return $user;
    }

    public function renamePasskey(Request $request, string $passkeyId): RedirectResponse|Response
    {
        $user = $request->user();
        abort_unless($user instanceof User, 403);

        DB::transaction(function () use ($request, $user, $passkeyId): void {
            $account = $user->lockCurrentCredentials();
            abort_unless($account instanceof User, 403);

            $key = $account->passkeys()->findOrFail($passkeyId);
            $validated = $request->validateWithBag('renamePasskey'.$key->getKey(), [
                'name' => ['required', 'string', 'max:100'],
            ], [
                'name.required' => __('account-security.passkey_setup.name_required'),
                'name.string' => __('account-security.passkey_setup.name_required'),
                'name.max' => __('account-security.passkeys.name_max'),
            ]);
            $key->update(['name' => $validated['name']]);
        }, 3);

        if ($request->expectsJson()) {
            return response()->noContent();
        }

        return redirect()->route('account.security', [], 303)
            ->with('status', 'passkey-renamed');
    }
}
