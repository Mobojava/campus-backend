<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Support\Facades\Cache;

class CaptchaVerifier implements ValidationRule
{
    public function __construct(private readonly string $key) {}

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $expectedAnswer = Cache::pull('captcha:'.$this->key);

        if (! is_string($expectedAnswer) || ! is_string($value) || ! hash_equals($expectedAnswer, strtoupper(trim($value)))) {
            $fail('پاسخ کپچا نامعتبر یا منقضی شده است.');
        }
    }
}
