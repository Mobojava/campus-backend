<?php

namespace App\Http\Requests\Api;

use App\Models\Setting;
use App\Rules\CaptchaVerifier;
use App\Rules\IranianNationalId;
use App\Support\PersianDigits;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class GuestRequestStoreRequest extends FormRequest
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
        if (is_string($this->input('guest_national_id'))) {
            $this->merge(['guest_national_id' => PersianDigits::toEnglish($this->input('guest_national_id'))]);
        }

        if (! $this->filled('nights')) {
            $this->merge(['nights' => (int) (Setting::where('key', 'guest_default_nights')->value('value') ?? 1)]);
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
            'host_student_number' => ['required', 'string', 'max:20'],
            'guest_first_name' => ['required', 'string', 'max:60'],
            'guest_last_name' => ['required', 'string', 'max:60'],
            'guest_national_id' => ['required', new IranianNationalId],
            'guest_phone' => ['required', 'string', 'max:15'],
            'guest_university' => ['nullable', 'string', 'max:120'],
            'nights' => ['required', 'integer', 'between:1,7'],
            'arrival_date' => ['required', 'date_format:Y-m-d', 'after_or_equal:today'],
            'captcha_key' => ['required', 'string', 'max:64'],
            'captcha_answer' => ['required', 'string', 'max:10', new CaptchaVerifier((string) $this->input('captcha_key'))],
        ];
    }

    public function messages(): array
    {
        return ['arrival_date.after_or_equal' => 'تاریخ ورود نمی‌تواند در گذشته باشد.'];
    }
}
