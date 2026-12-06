<?php

namespace App\Http\Controllers\Auth;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;

class AuthenticationFactorsController
{
    public function __invoke(Request $request): Response
    {
        $user = $request->user();
        abort_unless($user instanceof User, 403);

        return response()->view('pages.auth.security', [
            'user' => $user,
            'totp' => Route::has('two-factor.enable'),
            'passkeys' => Route::has('passkey.store')
                ? $user->passkeys()->select(['id', 'name', 'user_id', 'last_used_at'])->latest('id')->limit(100)->get()
                : null,
        ])->header('Cache-Control', 'private, no-store');
    }

    public function renamePasskey(Request $request, string $passkeyId): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user instanceof User, 403);

        DB::transaction(function () use ($request, $user, $passkeyId): void {
            $account = $user->lockCurrentCredentials();
            abort_unless($account instanceof User, 403);

            $key = $account->passkeys()->findOrFail($passkeyId);
            $validated = $request->validateWithBag('renamePasskey'.$key->getKey(), [
                'name' => ['required', 'string', 'max:100'],
            ]);
            $key->update(['name' => $validated['name']]);
        }, 3);

        return redirect()->route('account.security', [], 303)
            ->with('status', 'passkey-renamed');
    }
}
