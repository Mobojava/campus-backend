<?php

namespace App\Http\Requests\Api;

use App\Models\User;
use App\Rules\StrongPassword;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class ChangePasswordRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        /** @var User $user */
        $user = $this->user();

        return [
            'current_password' => ['required', 'string'],
            'password' => ['required', 'string', 'min:8', 'max:255', 'confirmed', new StrongPassword($user)],
            'password_confirmation' => ['required', 'string'],
        ];
    }

    public function messages(): array
    {
        return [
            'current_password.required' => 'گذرواژهٔ فعلی الزامی است.',
            'password.required' => 'وارد کردن گذرواژهٔ تازه الزامی است.',
            'password.min' => 'گذرواژه باید حداقل ۸ نویسه باشد.',
            'password.confirmed' => 'تکرار گذرواژه با گذرواژهٔ تازه مطابقت ندارد.',
            'password_confirmation.required' => 'تکرار گذرواژه الزامی است.',
        ];
    }
}
