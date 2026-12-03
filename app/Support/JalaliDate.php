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
}
