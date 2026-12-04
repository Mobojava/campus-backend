<?php

namespace App\Http\Requests\Api;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class SamadAuthenticationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Only the proof issued by Samad is accepted; identity data is never read
     * from the request and is resolved by the server-side verifier.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'samad_token' => ['required', 'string', 'max:16384'],
        ];
    }

    public function messages(): array
    {
        return [
            'samad_token.required' => 'توکن ساماد الزامی است.',
        ];
    }
}
