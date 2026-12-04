<?php

namespace App\Http\Requests\Api;

use App\Rules\CaptchaVerifier;
use App\Support\PersianDigits;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class LoginRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        foreach (['national_id', 'student_number'] as $field) {
            if (is_string($this->input($field))) {
                $this->merge([$field => PersianDigits::toEnglish($this->input($field))]);
            }
        }
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'student_number' => ['required', 'string', 'max:20'],
            'national_id' => ['required', 'string', 'size:10', 'regex:/\A[0-9]{10}\z/'],
            'password' => ['required', 'string'],
            'captcha_key' => ['required', 'string', 'max:64'],
            'captcha_answer' => ['required', 'string', 'max:10', new CaptchaVerifier((string) $this->input('captcha_key'))],
        ];
    }

    public function messages(): array
    {
        return [
            'student_number.required' => 'شمارهٔ دانشجویی الزامی است.',
            'national_id.required' => 'کد ملی الزامی است.',
            'national_id.size' => 'کد ملی باید ۱۰ رقم باشد.',
            'national_id.regex' => 'کد ملی باید فقط شامل رقم باشد.',
            'password.required' => 'گذرواژه الزامی است.',
        ];
    }
}
