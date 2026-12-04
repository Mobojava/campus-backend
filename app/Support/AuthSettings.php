<?php

namespace App\Support;

use App\Models\Setting;

final class AuthSettings
{
    public const MODE_NATIONAL_ID = 'national_id';

    public const MODE_RANDOM = 'random';

    public static function initialPasswordMode(): string
    {
        $mode = Setting::query()->where('key', 'initial_password_mode')->value('value');

        return $mode === self::MODE_RANDOM ? self::MODE_RANDOM : self::MODE_NATIONAL_ID;
    }

    public static function initialPasswordTtlDays(): int
    {
        $days = (int) Setting::query()->where('key', 'initial_password_ttl_days')->value('value');

        return $days > 0 ? $days : 0;
    }

    public static function registrationOpen(): bool
    {
        return Setting::query()->where('key', 'registration_open')->value('value') === '1';
    }
}
