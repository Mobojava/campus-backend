<?php

namespace App\Support;

use Carbon\Carbon;
use DateTimeInterface;
use Morilog\Jalali\Jalalian;
use Throwable;

class JalaliDate
{
    public static function format(?DateTimeInterface $date, string $format = 'Y/m/d H:i'): ?string
    {
        return $date === null ? null : Jalalian::fromDateTime($date)->format($format);
    }

    public static function formatInTimezone(?DateTimeInterface $date, string $timezone, string $format = 'Y/m/d H:i'): ?string
    {
        return $date === null ? null : self::format(Carbon::instance($date)->setTimezone($timezone), $format);
    }

    public static function parse(?string $value): ?Carbon
    {
        $value = trim(PersianDigits::toEnglish((string) $value));

        if (! preg_match('/^(\d{4})\/(\d{1,2})\/(\d{1,2})$/', $value, $matches)) {
            return null;
        }

        return self::fromJalali(self::normalizeDate($matches).' 00:00');
    }

    /**
     * Parse a Jalali date with optional time ("1404/01/01" or "1404/01/01 18:30").
     */
    public static function parseDateTime(?string $value, string $timezone = 'Asia/Tehran'): ?Carbon
    {
        $value = trim(PersianDigits::toEnglish((string) $value));

        if (! preg_match('/^(\d{4})\/(\d{1,2})\/(\d{1,2})(?:[ T](\d{1,2}):(\d{2}))?$/', $value, $matches)) {
            return null;
        }

        $hour = (int) ($matches[4] ?? 0);
        $minute = (int) ($matches[5] ?? 0);

        if ($hour > 23 || $minute > 59) {
            return null;
        }

        $carbon = self::fromJalali(self::normalizeDate($matches).sprintf(' %02d:%02d', $hour, $minute));

        return $carbon?->setTimezone($timezone)->startOfMinute();
    }

    /**
     * @param  array<int, string>  $matches
     */
    private static function normalizeDate(array $matches): string
    {
        return sprintf('%04d/%02d/%02d', (int) $matches[1], (int) $matches[2], (int) $matches[3]);
    }

    /**
     * Parses "Y/m/d H:i" and rejects out-of-range dates that the calendar library silently normalizes.
     */
    private static function fromJalali(string $value): ?Carbon
    {
        try {
            $carbon = Carbon::instance(Jalalian::fromFormat('Y/m/d H:i', $value)->toCarbon());
        } catch (Throwable) {
            return null;
        }

        if (Jalalian::fromCarbon($carbon)->format('Y/m/d') !== substr($value, 0, 10)) {
            return null;
        }

        return $carbon;
    }
}
