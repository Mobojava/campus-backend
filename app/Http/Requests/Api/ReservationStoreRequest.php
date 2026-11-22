<?php

namespace App\Http\Requests\Api;

use Illuminate\Contracts\Validation\ValidationRule;

class ReservationStoreRequest extends ReservationIdentityRequest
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
        return [
            ...parent::rules(),
            'hall_slot_id' => ['required', 'integer', 'exists:hall_slots,id'],
            'reserve_date' => ['required', 'date_format:Y-m-d', 'after_or_equal:today'],
            'sport_id' => ['nullable', 'integer', 'exists:sports,id'],
            'team_size' => ['nullable', 'integer', 'min:1', 'max:100'],
            'note' => ['nullable', 'string', 'max:255'],
        ];
    }

    public function messages(): array
    {
        return ['reserve_date.after_or_equal' => 'تاریخ رزرو نمی‌تواند در گذشته باشد.'];
    }
}
