<?php

namespace App\Actions\Auth;

use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Contracts\Auth\StatefulGuard;
use Illuminate\Support\Facades\DB;
use Laravel\Fortify\Actions\CompletePasswordReset;

class DispatchPasswordReset extends CompletePasswordReset
{
    public function __invoke(StatefulGuard $guard, $user): void
    {
        DB::afterCommit(fn () => event(new PasswordReset($user)));
    }
}
