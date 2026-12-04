<?php

namespace App\Http\Requests\Api;

class TicketIndexRequest extends TicketIdentityRequest
{
    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            ...parent::rules(),
            'category_id' => ['sometimes', 'integer', 'exists:categories,id'],
            'type' => ['sometimes', 'in:problem,criticism,suggestion,comment'],
            'status' => ['sometimes', 'in:open,answered,closed'],
            'date_from' => ['sometimes', 'date_format:Y-m-d'],
            'date_to' => ['sometimes', 'date_format:Y-m-d', 'after_or_equal:date_from'],
        ];
    }

    public function messages(): array
    {
        return ['date_to.after_or_equal' => 'تاریخ پایان باید پس از تاریخ شروع باشد.'];
    }
}
