<?php

namespace App\Http\Requests\Api;

use App\Support\PersianDigits;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class TicketStoreRequest extends FormRequest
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
            'national_id' => ['required', 'string', 'regex:/\A[0-9]{10}\z/', Rule::exists('users', 'national_id')->where('role', 'student')->where('status', 'active')],
            'student_number' => ['required', 'string', 'max:20'],
            'category_id' => ['required', 'integer', Rule::exists('categories', 'id')->where('is_active', true)],
            'type' => ['required', 'in:problem,criticism,suggestion,comment'],
            'title' => ['required', 'string', 'max:150'],
            'body' => ['required', 'string'],
            'attachments' => ['sometimes', 'array', 'max:5'],
            'attachments.*' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ];
    }
}
