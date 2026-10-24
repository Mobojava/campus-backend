<?php

namespace App\Support;

use DateTimeInterface;
use Morilog\Jalali\Jalalian;

class JalaliDate
{
    public static function format(?DateTimeInterface $date, string $format = 'Y/m/d H:i'): ?string
    {
        return $date === null ? null : Jalalian::fromDateTime($date)->format($format);
    }
}
