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

        if (! preg_match('/^\d{4}\/\d{1,2}\/\d{1,2}$/', $value)) {
            return null;
        }

        try {
            return Carbon::instance(Jalalian::fromFormat('Y/m/d', $value)->toCarbon());
        } catch (Throwable) {
            return null;
        }
    }

    /**
     * Parse a Jalali date with optional time ("1404/01/01" or "1404/01/01 18:30").
     */
    public static function parseDateTime(?string $value, string $timezone = 'Asia/Tehran'): ?Carbon
    {
        $value = trim(PersianDigits::toEnglish((string) $value));

        if (! preg_match('/^(\d{4}\/\d{1,2}\/\d{1,2})(?:[ T](\d{1,2}):(\d{2}))?$/', $value, $matches)) {
            return null;
        }

        $hour = $matches[2] ?? '0';
        $minute = $matches[3] ?? '0';

        if ((int) $hour > 23 || (int) $minute > 59) {
            return null;
        }

        try {
            $format = isset($matches[2]) ? 'Y/m/d H:i' : 'Y/m/d';
            $input = isset($matches[2]) ? $matches[1].' '.$hour.':'.$minute : $matches[1];

            return Carbon::instance(Jalalian::fromFormat($format, $input)->toCarbon())
                ->setTimezone($timezone)
                ->startOfMinute();
        } catch (Throwable) {
            return null;
        }
    }
}
