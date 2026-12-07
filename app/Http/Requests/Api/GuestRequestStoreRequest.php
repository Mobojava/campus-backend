<?php

namespace App\Http\Requests\Api;

use App\Models\Setting;
use App\Rules\CaptchaVerifier;
use App\Rules\IranianNationalId;
use App\Services\GuestAvailabilityService;
use App\Support\JalaliDate;
use App\Support\PersianDigits;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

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
        $availability = app(GuestAvailabilityService::class);

        return [
            'host_student_number' => ['required', 'string', 'max:20'],
            'guest_first_name' => ['required', 'string', 'max:60'],
            'guest_last_name' => ['required', 'string', 'max:60'],
            'guest_national_id' => ['required', new IranianNationalId],
            'guest_phone' => ['required', 'string', 'max:15'],
            'guest_university' => ['nullable', 'string', 'max:120'],
            'dormitory_id' => [
                'nullable',
                'integer',
                Rule::exists('dormitories', 'id')->where('is_active', true),
            ],
            'nights' => ['required', 'integer', 'between:1,'.$availability->maxNights()],
            'arrival_date' => [
                'required',
                'date_format:Y-m-d',
                'after_or_equal:today',
                'before_or_equal:'.$availability->lastBookableDate()->toDateString(),
            ],
            'captcha_key' => ['required', 'string', 'max:64'],
            'captcha_answer' => ['required', 'string', 'max:10', new CaptchaVerifier((string) $this->input('captcha_key'))],
        ];
    }

    public function messages(): array
    {
        $availability = app(GuestAvailabilityService::class);
        $windowDays = $availability->windowDays();
        $maxNights = $availability->maxNights();
        $lastDate = JalaliDate::format($availability->lastBookableDate(), 'Y/m/d');

        return [
            'arrival_date.after_or_equal' => 'تاریخ ورود نمی‌تواند در گذشته باشد.',
            'arrival_date.before_or_equal' => "تاریخ ورود باید حداکثر تا {$lastDate} (بازهٔ {$windowDays} روزه) باشد.",
            'nights.between' => "تعداد شب باید بین ۱ تا {$maxNights} باشد.",
            'dormitory_id.exists' => 'خوابگاه انتخاب‌شده معتبر یا فعال نیست.',
            'captcha_key.required' => 'کد امنیتی نامعتبر است؛ تصویر تازه بگیرید.',
            'captcha_answer.required' => 'کد امنیتی را وارد کنید.',
        ];
    }
}
