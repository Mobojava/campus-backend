<?php

namespace App\Rules;

use App\Models\User;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Support\Facades\Hash;

class StrongPassword implements ValidationRule
{
    private const COMMON_PASSWORDS = [
        'password', 'password1', '12345678', '123456789', '1234567890', '87654321',
        '11111111', '00000000', 'qwerty123', 'qwertyui', 'admin123', 'iloveyou',
        'welcome1', 'student1', 'test1234', 'abcd1234',
    ];

    public function __construct(private User $user) {}

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $password = (string) $value;

        if (in_array(mb_strtolower($password), self::COMMON_PASSWORDS, true)) {
            $fail('این گذرواژه بسیار رایج است؛ گذرواژهٔ دیگری انتخاب کنید.');

            return;
        }

        foreach ([$this->user->national_id, $this->user->student_number, $this->user->phone] as $secret) {
            if (filled($secret) && str_contains($password, (string) $secret)) {
                $fail('گذرواژه نباید شامل کد ملی، شمارهٔ دانشجویی یا شمارهٔ همراه باشد.');

                return;
            }
        }

        if (filled($this->user->password) && Hash::check($password, (string) $this->user->password)) {
            $fail('گذرواژهٔ تازه نباید با گذرواژهٔ فعلی یکسان باشد.');
        }
    }
}
