<?php

namespace App\Http\Controllers\Auth;

use App\Models\User;
use Illuminate\Auth\Events\Verified;
use Illuminate\Support\Facades\DB;
use Laravel\Fortify\Contracts\VerifyEmailResponse;
use Laravel\Fortify\Http\Controllers\VerifyEmailController;
use Laravel\Fortify\Http\Requests\VerifyEmailRequest;

class VerifyAccountEmailController extends VerifyEmailController
{
    public function __invoke(VerifyEmailRequest $request): VerifyEmailResponse
    {
        $snapshot = $request->user();
        abort_unless($snapshot instanceof User, 403);

        DB::transaction(function () use ($request, $snapshot): void {
            $account = $snapshot->lockCurrentCredentials();
            abort_unless($account !== null
                && $request->query('account') === $account->uuid
                && $request->query('generation') === (string) $account->auth_version, 403);

            if (! $account->hasVerifiedEmail() && $account->markEmailAsVerified()) {
                DB::afterCommit(fn () => event(new Verified($account)));
                $snapshot->email_verified_at = $account->email_verified_at;
            }
        }, 3);

        return app(VerifyEmailResponse::class);
    }
}
