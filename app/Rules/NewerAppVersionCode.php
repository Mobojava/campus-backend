<?php

namespace App\Rules;

use App\Models\AppRelease;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

class NewerAppVersionCode implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_numeric($value)) {
            return;
        }

        $latest = AppRelease::latestActiveVersionCode();

        if ((int) $value <= $latest) {
            $fail('شمارهٔ نسخه باید بزرگ‌تر از آخرین نسخهٔ فعال ('.$latest.') باشد.');
        }
    }
}
