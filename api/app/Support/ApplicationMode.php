<?php

namespace App\Support;

use InvalidArgumentException;

enum ApplicationMode: string
{
    case PublicOnly = 'public';
    case InternalOnly = 'internal';
    case Hybrid = 'hybrid';

    public static function current(): self
    {
        $value = config('app.mode');
        $mode = is_string($value) ? self::tryFrom($value) : null;

        return $mode ?? throw new InvalidArgumentException('APP_MODE must be public, internal, or hybrid.');
    }

    public function hasPublicPages(): bool
    {
        return $this !== self::InternalOnly;
    }

    public function hasAccountAccess(): bool
    {
        return $this !== self::PublicOnly;
    }
}
