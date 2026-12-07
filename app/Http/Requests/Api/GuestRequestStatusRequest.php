<?php

namespace App\Http\Requests\Api;

use App\Rules\IranianNationalId;
use App\Support\PersianDigits;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class GuestRequestStatusRequest extends FormRequest
{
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

    /** @return array<string, ValidationRule|array<mixed>|string> */
    public function rules(): array
    {
        return ['national_id' => ['required', new IranianNationalId]];
    }
}
