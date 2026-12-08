<?php

namespace App\Support;

use DateTimeZone;

final class AccountPreferences
{
    public const LOCALES = ['en', 'id'];

    public const APPEARANCES = ['system', 'light', 'dark'];

    public static function defaultAppearance(): string
    {
        $default = config('app.appearance');

        return in_array($default, self::APPEARANCES, true) ? $default : 'system';
    }

    public static function defaultTimezone(): string
    {
        $default = config('app.timezone');

        return in_array($default, self::timezones(), true) ? $default : 'UTC';
    }

    /** @return list<string> */
    public static function timezones(): array
    {
        return DateTimeZone::listIdentifiers();
    }
}
