<?php

namespace App\Rules;

use App\Support\PersianDigits;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Translation\PotentiallyTranslatedString;

class IranianNationalId implements ValidationRule
{
    /**
     * Run the validation rule.
     *
     * @param  Closure(string, ?string=): PotentiallyTranslatedString  $fail
     */
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value) && ! is_numeric($value)) {
            $fail('کد ملی نامعتبر است.');

            return;
        }

        $digits = PersianDigits::toEnglish((string) $value);

        if (! preg_match('/^\d{10}$/', $digits) || preg_match('/^(\d)\1{9}$/', $digits)) {
            $fail('کد ملی نامعتبر است.');

            return;
        }

        $sum = 0;
        for ($index = 0; $index < 9; $index++) {
            $sum += (int) $digits[$index] * (10 - $index);
        }

        $remainder = $sum % 11;
        $expectedCheckDigit = $remainder < 2 ? $remainder : 11 - $remainder;

        if ((int) $digits[9] !== $expectedCheckDigit) {
            $fail('کد ملی نامعتبر است.');
        }
    }
}
