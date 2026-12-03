<?php

namespace App\Http\Requests\Api;

use Illuminate\Foundation\Http\FormRequest;

class TournamentTeamStoreRequest extends FormRequest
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
        return [
            'name' => ['required', 'string', 'max:60'],
            'member_student_numbers' => ['nullable', 'array', 'max:50'],
            'member_student_numbers.*' => ['string', 'max:20', 'distinct'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'name.required' => 'نام تیم الزامی است.',
            'name.max' => 'نام تیم نباید بیشتر از ۶۰ نویسه باشد.',
            'member_student_numbers.array' => 'فهرست شماره‌های دانشجویی معتبر نیست.',
            'member_student_numbers.*.distinct' => 'شمارهٔ دانشجویی تکراری در فهرست اعضا وجود دارد.',
        ];
    }
}
