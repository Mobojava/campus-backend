<?php

namespace App\Http\Requests\Api;

use App\Support\PersianDigits;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class UpdateProfileRequest extends FormRequest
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
        if (is_string($this->input('phone'))) {
            $phone = PersianDigits::toEnglish(trim($this->input('phone')));
            $this->merge(['phone' => $phone === '' ? null : $phone]);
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
            'first_name' => ['sometimes', 'required', 'string', 'max:60'],
            'last_name' => ['sometimes', 'required', 'string', 'max:60'],
            'phone' => ['sometimes', 'nullable', 'string', 'max:15'],
            'gender' => ['sometimes', 'required', 'string', 'in:male,female'],
        ];
    }

    public function messages(): array
    {
        return [
            'first_name.required' => 'وارد کردن نام الزامی است.',
            'last_name.required' => 'وارد کردن نام خانوادگی الزامی است.',
            'phone.max' => 'شمارهٔ تلفن نباید بیشتر از ۱۵ نویسه باشد.',
            'gender.in' => 'جنسیت انتخاب‌شده معتبر نیست.',
        ];
    }
}
