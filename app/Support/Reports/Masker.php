<?php

namespace App\Support\Reports;

final class Masker
{
    public static function nationalId(?string $value): string
    {
        return self::mask($value, 3, 3, '****');
    }

    public static function phone(?string $value): string
    {
        return self::mask($value, 4, 4, '***');
    }

    public static function studentNumber(?string $value): string
    {
        return self::mask($value, 3, 2, '****');
    }

    private static function mask(?string $value, int $prefixLength, int $suffixLength, string $mask): string
    {
        $value = trim((string) $value);

        if ($value === '') {
            return '';
        }

        if (mb_strlen($value) <= $prefixLength + $suffixLength) {
            return str_repeat('*', mb_strlen($value));
        }

        return mb_substr($value, 0, $prefixLength).$mask.mb_substr($value, -$suffixLength);
    }
}
