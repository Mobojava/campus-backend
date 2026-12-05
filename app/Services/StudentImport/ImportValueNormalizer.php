<?php

namespace App\Services\StudentImport;

use App\Rules\IranianNationalId;
use App\Support\PersianDigits;

final class ImportValueNormalizer
{
    /**
     * @return array{value: ?string, corrected: bool, reason: ?string}
     */
    public static function nationalId(mixed $value): array
    {
        $digits = self::text($value);
        $digits = PersianDigits::toEnglish($digits);
        $digits = preg_replace('/\s+/u', '', $digits) ?? '';

        if ($digits === '') {
            return ['value' => null, 'corrected' => false, 'reason' => 'کد ملی خالی است.'];
        }

        if (! preg_match('/^\d+$/', $digits)) {
            return ['value' => null, 'corrected' => false, 'reason' => 'کد ملی باید فقط شامل رقم باشد.'];
        }

        $corrected = false;

        if (strlen($digits) < 10) {
            $digits = str_pad($digits, 10, '0', STR_PAD_LEFT);
            $corrected = true;
        }

        if (strlen($digits) !== 10) {
            return ['value' => null, 'corrected' => false, 'reason' => 'کد ملی باید ۱۰ رقم باشد.'];
        }

        $valid = true;

        (new IranianNationalId)->validate('national_id', $digits, function () use (&$valid): void {
            $valid = false;
        });

        if (! $valid) {
            return ['value' => null, 'corrected' => false, 'reason' => 'کد ملی معتبر نیست.'];
        }

        return ['value' => $digits, 'corrected' => $corrected, 'reason' => null];
    }

    /**
     * @return array{value: ?string, reason: ?string}
     */
    public static function studentNumber(mixed $value): array
    {
        $isNumericCell = is_int($value) || is_float($value);
        $number = self::text($value);

        if ($number === '') {
            return ['value' => null, 'reason' => 'شمارهٔ دانشجویی خالی است.'];
        }

        $number = PersianDigits::toEnglish($number);
        $number = preg_replace('/\s+/u', '', $number) ?? '';

        if ($number === '') {
            return ['value' => null, 'reason' => 'شمارهٔ دانشجویی خالی است.'];
        }

        $scientific = (bool) preg_match('/^\d+(\.\d+)?[eE][+-]?\d+$/', $number);
        $decimal = str_contains($number, '.') && is_numeric($number);

        if ($isNumericCell || $scientific || $decimal) {
            $float = (float) $number;

            if (floor($float) !== $float) {
                return ['value' => null, 'reason' => 'شمارهٔ دانشجویی باید عدد صحیح باشد.'];
            }

            $number = sprintf('%.0f', $float);
        }

        if (! preg_match('/^[\p{L}\p{N}_-]{1,20}$/u', $number)) {
            return ['value' => null, 'reason' => 'شمارهٔ دانشجویی معتبر نیست.'];
        }

        return ['value' => $number, 'reason' => null];
    }

    /**
     * @return array{value: ?string, warning: ?string}
     */
    public static function phone(mixed $value): array
    {
        $raw = self::text($value);

        if ($raw === '') {
            return ['value' => null, 'warning' => null];
        }

        $number = PersianDigits::toEnglish($raw);
        $number = preg_replace('/[\s\-()\.]+/u', '', $number) ?? '';

        if (str_starts_with($number, '+98')) {
            $number = '0'.substr($number, 3);
        } elseif (str_starts_with($number, '0098')) {
            $number = '0'.substr($number, 4);
        } elseif (str_starts_with($number, '98') && strlen($number) === 12) {
            $number = '0'.substr($number, 2);
        } elseif (str_starts_with($number, '9') && strlen($number) === 10) {
            $number = '0'.$number;
        }

        if (! preg_match('/^09\d{9}$/', $number)) {
            return ['value' => null, 'warning' => 'شمارهٔ همراه نامعتبر است و خالی ذخیره می‌شود.'];
        }

        return ['value' => $number, 'warning' => null];
    }

    public static function gender(?string $value): ?string
    {
        $value = self::key($value);

        return match ($value) {
            'مرد', 'آقا', 'اقا', 'پسر', 'male', 'm' => 'male',
            'زن', 'خانم', 'دختر', 'female', 'f' => 'female',
            default => null,
        };
    }

    public static function courseType(?string $value): ?string
    {
        $value = self::key($value);

        return match ($value) {
            'روزانه', 'روز', 'daily', 'day' => 'daily',
            'شبانه', 'نوبت دوم', 'نوبتدوم', 'نوبت2', 'evening', 'night' => 'evening',
            default => null,
        };
    }

    /**
     * @return array{first_name: string, last_name: string}
     */
    public static function splitFullName(string $value): array
    {
        $value = self::text($value);
        $parts = preg_split('/\s+/u', $value) ?: [];

        if ($parts === []) {
            return ['first_name' => '', 'last_name' => ''];
        }

        $firstName = array_shift($parts);

        return [
            'first_name' => $firstName,
            'last_name' => implode(' ', $parts),
        ];
    }

    public static function guessField(string $header): ?string
    {
        $header = self::key($header);

        if ($header === '') {
            return null;
        }

        $groups = [
            'full_name' => ['نامونامخانوادگی', 'نامکامل', 'fullname'],
            'last_name' => ['نامخانوادگی', 'فامیل', 'خانوادگی', 'lastname', 'surname', 'familyname', 'family'],
            'first_name' => ['نامکوچک', 'firstname', 'givenname', 'name', 'نام'],
            'student_number' => ['شمارهدانشجویی', 'شمارهدانشجو', 'کددانشجویی', 'کددانشجو', 'شمارهپرونده', 'studentnumber', 'studentid', 'studentno'],
            'national_id' => ['کدملی', 'شمارهملی', 'کدشهروندی', 'nationalid', 'nationalcode', 'mellicode', 'nid'],
            'gender' => ['جنسیت', 'جنس', 'gender', 'sex'],
            'phone' => ['شمارهموبایل', 'شمارههمراه', 'موبایل', 'تلفنهمراه', 'همراه', 'mobile', 'phone', 'cellphone', 'cell'],
            'course_type' => ['نوعدوره', 'دوره', 'مقطع', 'coursetype', 'course', 'studytype'],
        ];

        foreach ($groups as $field => $synonyms) {
            foreach ($synonyms as $synonym) {
                if ($header === self::key($synonym)) {
                    return $field;
                }
            }
        }

        foreach ($groups as $field => $synonyms) {
            foreach ($synonyms as $synonym) {
                $synonym = self::key($synonym);

                if ($synonym !== '' && mb_strlen($synonym) >= 3 && str_contains($header, $synonym)) {
                    return $field;
                }
            }
        }

        return null;
    }

    public static function text(mixed $value): string
    {
        if ($value === null) {
            return '';
        }

        if (is_bool($value)) {
            return $value ? '1' : '0';
        }

        if (is_float($value) && floor($value) === $value) {
            $value = sprintf('%.0f', $value);
        }

        $value = (string) $value;
        $value = str_replace(["\u{00A0}", 'ي', 'ك', 'ۀ', 'ة'], [' ', 'ی', 'ک', 'ه', 'ه'], $value);
        $value = preg_replace('/[\x{200B}-\x{200F}\x{202A}-\x{202E}\x{2066}-\x{2069}\x{FEFF}]/u', '', $value) ?? '';
        $value = preg_replace('/\s+/u', ' ', $value) ?? '';

        return trim($value);
    }

    public static function key(?string $value): string
    {
        $value = self::text($value);
        $value = PersianDigits::toEnglish($value);
        $value = mb_strtolower($value);
        $value = preg_replace('/[^\p{L}\p{N}]+/u', '', $value) ?? '';

        return $value;
    }
}
