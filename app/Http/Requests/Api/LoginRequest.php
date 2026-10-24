<?php

namespace App\Http\Requests\Api;

use App\Rules\CaptchaVerifier;
use App\Support\PersianDigits;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class LoginRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->input('national_id'))) {
            $this->merge(['national_id' => PersianDigits::toEnglish($this->input('national_id'))]);
        }
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'national_id' => ['required', 'string', 'size:10'],
            'password' => ['required', 'string'],
            'captcha_key' => ['required', 'string', 'max:64'],
            'captcha_answer' => ['required', 'string', 'max:10', new CaptchaVerifier((string) $this->input('captcha_key'))],
        ];
    }

    public function messages(): array
    {
        return ['national_id.size' => 'کد ملی باید ۱۰ رقم باشد.'];
    }
}
