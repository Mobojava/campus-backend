<?php

namespace App\Http\Requests\Api;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class UpdatePasswordRequest extends FormRequest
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
            'current_password' => ['nullable', 'string', 'max:255'],
            'password' => ['required', 'string', 'min:8', 'max:255', 'confirmed'],
            'password_confirmation' => ['required', 'string'],
        ];
    }

    public function messages(): array
    {
        return [
            'password.required' => 'وارد کردن گذرواژهٔ تازه الزامی است.',
            'password.min' => 'گذرواژه باید حداقل ۸ نویسه باشد.',
            'password.confirmed' => 'تکرار گذرواژه با گذرواژهٔ تازه مطابقت ندارد.',
            'password_confirmation.required' => 'تکرار گذرواژه الزامی است.',
        ];
    }
}
