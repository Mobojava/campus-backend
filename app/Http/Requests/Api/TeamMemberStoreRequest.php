<?php

namespace App\Http\Requests\Api;

use Illuminate\Foundation\Http\FormRequest;

class TeamMemberStoreRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return ['student_number' => ['required', 'string', 'max:20']];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return ['student_number.required' => 'شمارهٔ دانشجویی عضو جدید الزامی است.'];
    }
}
