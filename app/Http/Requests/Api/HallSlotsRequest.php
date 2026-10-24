<?php

namespace App\Http\Requests\Api;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class HallSlotsRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return ['date' => ['required', 'date_format:Y-m-d', 'after_or_equal:today']];
    }

    public function messages(): array
    {
        return ['date.after_or_equal' => 'تاریخ نمی‌تواند در گذشته باشد.'];
    }
}
