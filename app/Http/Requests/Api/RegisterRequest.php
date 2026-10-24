<?php

namespace App\Http\Requests\Api;

use App\Rules\CaptchaVerifier;
use App\Rules\IranianNationalId;
use App\Support\PersianDigits;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class RegisterRequest extends FormRequest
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
            'first_name' => ['required', 'string', 'max:60'],
            'last_name' => ['required', 'string', 'max:60'],
            'national_id' => ['required', new IranianNationalId, 'unique:users,national_id'],
            'student_number' => ['required', 'string', 'max:20', 'unique:users,student_number'],
            'phone' => ['nullable', 'string', 'max:15'],
            'password' => ['required', 'string', 'min:8'],
            'captcha_key' => ['required', 'string', 'max:64'],
            'captcha_answer' => ['required', 'string', 'max:10', new CaptchaVerifier((string) $this->input('captcha_key'))],
        ];
    }

    public function messages(): array
    {
        return [
            'first_name.required' => 'وارد کردن نام الزامی است.',
            'last_name.required' => 'وارد کردن نام خانوادگی الزامی است.',
            'national_id.unique' => 'این کد ملی قبلاً ثبت شده است.',
            'student_number.unique' => 'این شماره دانشجویی قبلاً ثبت شده است.',
            'password.min' => 'رمز عبور باید حداقل ۸ نویسه باشد.',
        ];
    }
}
