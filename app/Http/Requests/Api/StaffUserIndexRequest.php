<?php

namespace App\Http\Requests\Api;

use Illuminate\Foundation\Http\FormRequest;

class StaffUserIndexRequest extends FormRequest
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
            'q' => ['required', 'string', 'min:2', 'max:60'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'q.required' => 'عبارت جست‌وجو الزامی است.',
            'q.min' => 'عبارت جست‌وجو باید حداقل ۲ نویسه باشد.',
            'q.max' => 'عبارت جست‌وجو نباید بیشتر از ۶۰ نویسه باشد.',
        ];
    }
}
