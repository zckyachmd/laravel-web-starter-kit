<?php

namespace App\Http\Controllers\Account;

use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Laravel\Fortify\Contracts\UpdatesUserProfileInformation;
use Laravel\Fortify\Features;

class UpdateProfileController
{
    public function __invoke(Request $request, UpdatesUserProfileInformation $update): JsonResponse
    {
        $account = $request->user();
        abort_unless($account instanceof User, 401);
        abort_unless($request->isJson(), 415);

        // The canonical action normalizes email and checks that the stored email still
        // matches this snapshot under a row lock. A legacy email must fail closed here.
        if ($account->email !== Str::lower(trim($account->email))) {
            return response()->json(['code' => 'profile_conflict'], 409);
        }

        $oldEmail = $account->email;

        try {
            $input = Validator::make(['profile' => $request->json()->all()], [
                'profile' => ['array:name,username,email,current_password'],
            ])->validate()['profile'];
            $update->update($account, [...$input, 'email' => $input['email'] ?? $account->email]);
        } catch (ValidationException $error) {
            return response()->json(['code' => 'validation_failed', 'errors' => $error->errors()], 422);
        }

        return response()->json(['data' => [
            'name' => $account->name,
            'username' => $account->username,
            'email' => $account->email,
            ...($oldEmail !== $account->email && Features::enabled(Features::emailVerification())
                ? ['verification_url' => route('verification.notice', absolute: false)]
                : []),
        ]]);
    }
}
