<?php

namespace App\Support;

use App\Models\HallSlot;
use App\Models\Setting;

final class GameSlots
{
    public const DEFAULT_DURATION_MINUTES = 60;

    public const SETTING_KEY = 'reservation_game_duration_minutes';

    public static function durationMinutes(): int
    {
        return self::normalizeDuration(
            Setting::query()->where('key', self::SETTING_KEY)->value('value'),
        );
    }

    public static function normalizeDuration(mixed $value): int
    {
        $minutes = filter_var($value, FILTER_VALIDATE_INT);

        if ($minutes === false) {
            return self::DEFAULT_DURATION_MINUTES;
        }

        return max(5, min(720, $minutes));
    }

    /**
     * @return list<array{start: string, end: string}>
     */
    public static function blocks(HallSlot $slot, ?int $durationMinutes = null): array
    {
        $duration = max(5, $durationMinutes ?? self::durationMinutes());
        $start = self::toMinutes($slot->start_time);
        $end = self::toMinutes($slot->end_time);
        $blocks = [];

        for ($current = $start; $current < $end; $current += $duration) {
            $blocks[] = [
                'start' => self::toTime($current),
                'end' => self::toTime(min($current + $duration, $end)),
            ];
        }

        return $blocks;
    }

    public static function normalizeStartTime(mixed $time): ?string
    {
        if (! is_string($time) || ! preg_match('/\A(?:[01]\d|2[0-3]):[0-5]\d(?::[0-5]\d)?\z/', $time)) {
            return null;
        }

        return strlen($time) === 5 ? $time.':00' : $time;
    }

    private static function toMinutes(string $time): int
    {
        [$hours, $minutes] = array_map('intval', explode(':', $time));

        return ($hours * 60) + $minutes;
    }

    private static function toTime(int $minutes): string
    {
        return sprintf('%02d:%02d:00', intdiv($minutes, 60), $minutes % 60);
    }
}
