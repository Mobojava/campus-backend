<?php

namespace App\Support;

use App\Models\Setting;

final class NotificationSettings
{
    public const DEFAULT_RETENTION_DAYS = 30;

    public static function retentionDays(): int
    {
        $days = Setting::query()->where('key', 'notification_retention_days')->value('value');

        return $days === null ? self::DEFAULT_RETENTION_DAYS : max(0, (int) $days);
    }

    public static function backlogDays(): int
    {
        $days = self::retentionDays();

        return $days > 0 ? $days : self::DEFAULT_RETENTION_DAYS;
    }
}
