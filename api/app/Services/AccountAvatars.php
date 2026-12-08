<?php

namespace App\Services;

use App\Models\User;
use App\Models\UserProfile;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Throwable;

class AccountAvatars
{
    public function replace(User $account, UploadedFile $photo): void
    {
        $image = @getimagesize($photo->getPathname());
        [$extension, $mime] = match ($image[2] ?? null) {
            IMAGETYPE_JPEG => ['jpg', 'image/jpeg'],
            IMAGETYPE_PNG => ['png', 'image/png'],
            IMAGETYPE_WEBP => ['webp', 'image/webp'],
            default => [null, null],
        };
        if ($extension === null || $photo->getMimeType() !== $mime) {
            throw new RuntimeException('The validated photo does not have a supported raster header.');
        }

        $filename = Str::uuid().'.'.$extension;
        $path = 'avatars/'.$filename;

        try {
            if (Storage::disk('private_media')->putFileAs('avatars', $photo, $filename, ['visibility' => 'private']) !== $path) {
                throw new RuntimeException('The avatar write did not complete.');
            }

            $this->change($account, $path);
        } catch (Throwable $error) {
            $this->cleanup($path);
            throw $error;
        }
    }

    public function remove(User $account): void
    {
        $this->change($account, null);
    }

    private function change(User $account, ?string $path): void
    {
        DB::transaction(function () use ($account, $path): void {
            $current = $account->lockCurrentCredentials();
            if (! $current instanceof User) {
                throw new HttpException(403);
            }

            $profile = $current->profile()->firstOrNew();
            $oldPath = $profile->avatar_path;
            if ($path === null && ! $profile->exists) {
                return;
            }

            $profile->avatar_path = $path;
            if (! $profile->save()) {
                throw new RuntimeException('The avatar reference was not saved.');
            }

            if (UserProfile::isAvatarPath($oldPath) && $oldPath !== $path) {
                DB::afterCommit(fn () => $this->cleanup($oldPath));
            }
        });

        $account->unsetRelation('profile');
    }

    private function cleanup(string $path): void
    {
        try {
            if (Storage::disk('private_media')->delete($path)) {
                return;
            }
        } catch (Throwable) {
            // Cleanup failure must never undo a committed avatar swap.
        }

        Log::warning('account.avatar_cleanup_failed');
    }
}
