<?php

namespace App\Http\Controllers\Account;

use App\Http\Requests\Account\UpdateAvatarRequest;
use App\Models\User;
use App\Models\UserProfile;
use App\Services\AccountAvatars;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Throwable;

class AvatarController
{
    public function show(Request $request, string $version): StreamedResponse
    {
        $profile = $this->account($request)->profile()->first();
        $path = $profile?->avatar_path;
        abort_unless(UserProfile::isAvatarPath($path) && pathinfo($path, PATHINFO_FILENAME) === $version, 404);

        $disk = Storage::disk('private_media');
        abort_unless($disk->exists($path), 404);

        return $disk->response($path, basename($path), [
            'Content-Type' => match (pathinfo($path, PATHINFO_EXTENSION)) {
                'jpg' => 'image/jpeg',
                'png' => 'image/png',
                'webp' => 'image/webp',
                default => abort(404),
            },
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
            'Cross-Origin-Resource-Policy' => 'same-origin',
        ]);
    }

    public function update(UpdateAvatarRequest $request, AccountAvatars $avatars): RedirectResponse
    {
        $account = $this->account($request);
        $photo = $request->file('photo');
        abort_unless($photo instanceof UploadedFile, 422);

        try {
            $avatars->replace($account, $photo);
        } catch (HttpException $error) {
            throw $error;
        } catch (Throwable $error) {
            report($error);

            return to_route('account.avatar.edit')->withErrors(['photo' => __('account.avatar.save_error')], 'avatar');
        }

        return to_route('account.profile.show')->with('status', 'account-avatar-updated');
    }

    public function destroy(Request $request, AccountAvatars $avatars): RedirectResponse
    {
        $account = $this->account($request);

        try {
            $avatars->remove($account);
        } catch (HttpException $error) {
            throw $error;
        } catch (Throwable $error) {
            report($error);

            return to_route('account.avatar.edit')->withErrors(['photo' => __('account.avatar.remove_error')], 'avatar');
        }

        return to_route('account.profile.show')->with('status', 'account-avatar-removed');
    }

    private function account(Request $request): User
    {
        $account = $request->user();
        abort_unless($account instanceof User, 401);

        return $account;
    }
}
