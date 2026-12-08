<?php

namespace App\Models;

use Database\Factories\UserProfileFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['avatar_path'])]
class UserProfile extends Model
{
    /** @use HasFactory<UserProfileFactory> */
    use HasFactory;

    /** @phpstan-assert-if-true string $path */
    public static function isAvatarPath(?string $path): bool
    {
        return $path !== null && preg_match('#^avatars/[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}\.(jpg|png|webp)$#D', $path) === 1;
    }

    public function avatarUrl(bool $absolute = true): ?string
    {
        return self::isAvatarPath($this->avatar_path)
            ? route('account.avatar.show', ['version' => pathinfo($this->avatar_path, PATHINFO_FILENAME)], $absolute)
            : null;
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
