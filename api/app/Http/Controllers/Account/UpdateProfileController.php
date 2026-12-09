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

        $profile = $request->json()->all();
        $legacy = $account->email !== Str::lower(trim($account->email));

        // Do not normalize a stored address on behalf of an older client editing unrelated fields.
        if ($legacy && ($profile['confirm_legacy_email'] ?? false) !== true) {
            return response()->json(['code' => 'profile_conflict'], 409);
        }

        $oldEmail = $account->email;

        try {
            $input = Validator::make(['profile' => $profile], [
                'profile' => ['array:name,username,email,current_password,confirm_legacy_email'],
                'profile.confirm_legacy_email' => ['sometimes', 'boolean:strict'],
            ])->validate()['profile'];
            if ($legacy) {
                Validator::make($input, ['email' => ['required', 'string']])->validate();
            }
            unset($input['confirm_legacy_email']);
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
