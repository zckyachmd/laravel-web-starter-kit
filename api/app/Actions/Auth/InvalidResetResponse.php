<?php

namespace App\Actions\Auth;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Laravel\Fortify\Contracts\FailedPasswordResetResponse;

class InvalidResetResponse implements FailedPasswordResetResponse
{
    /** @param  Request  $request */
    public function toResponse($request): RedirectResponse
    {
        if ($request->wantsJson()) {
            throw ValidationException::withMessages(['email' => __('passwords.token')]);
        }

        return redirect()->route('password.request', ['reset' => 'invalid']);
    }
}
