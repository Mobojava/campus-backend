<?php

namespace App\Http\Requests\Api;

use App\Models\UserReport;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UserReportIndexRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'status' => ['sometimes', Rule::in(array_keys(UserReport::STATUSES))],
            'category' => ['sometimes', Rule::in(array_keys(UserReport::CATEGORIES))],
            'location' => ['sometimes', Rule::in(array_keys(UserReport::LOCATIONS))],
            'page' => ['sometimes', 'integer', 'min:1'],
        ];
    }
}
