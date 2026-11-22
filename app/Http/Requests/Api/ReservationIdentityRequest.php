<?php

namespace App\Http\Requests\Api;

use App\Support\PersianDigits;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class ReservationIdentityRequest extends FormRequest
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
            'national_id' => ['required', 'string', 'regex:/\A[0-9]{10}\z/'],
            'student_number' => ['required', 'string', 'max:20'],
        ];
    }
}
