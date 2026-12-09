<?php

namespace App\Actions\Auth;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Laravel\Fortify\Contracts\FailedTwoFactorLoginResponse;

class ChallengeFailureResponse implements FailedTwoFactorLoginResponse
{
    /** @param  Request  $request */
    public function toResponse($request): RedirectResponse
    {
        $recovery = $request->filled('recovery_code');
        $errors = $recovery
            ? ['recovery_code' => __('auth.challenge.recovery_invalid')]
            : ['code' => __('auth.challenge.code_invalid')];

        if ($request->wantsJson()) {
            throw ValidationException::withMessages($errors);
        }

        return redirect()->route('two-factor.login', $recovery ? ['method' => 'recovery'] : [])->withErrors($errors);
    }
}
