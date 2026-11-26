<?php

namespace App\Http\Requests\Api;

use App\Support\PersianDigits;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class NotificationIndexRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        foreach (['after_id', 'limit'] as $field) {
            if (is_string($this->input($field))) {
                $this->merge([$field => PersianDigits::toEnglish(trim($this->input($field)))]);
            }
        }
    }

    /** @return array<string, ValidationRule|array<mixed>|string> */
    public function rules(): array
    {
        return [
            'after_id' => ['nullable', 'integer', 'min:1'],
            'limit' => ['nullable', 'integer', 'min:1', 'max:50'],
        ];
    }

    public function messages(): array
    {
        return [
            'after_id.integer' => 'شناسهٔ مبدأ باید عدد باشد.',
            'after_id.min' => 'شناسهٔ مبدأ باید بزرگ‌تر از صفر باشد.',
            'limit.integer' => 'تعداد اعلان‌ها باید عدد باشد.',
            'limit.min' => 'تعداد اعلان‌ها باید دست‌کم ۱ باشد.',
            'limit.max' => 'تعداد اعلان‌ها نباید بیشتر از ۵۰ باشد.',
        ];
    }
}
