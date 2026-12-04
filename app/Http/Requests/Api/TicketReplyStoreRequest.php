<?php

namespace App\Http\Requests\Api;

class TicketReplyStoreRequest extends TicketIdentityRequest
{
    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [...parent::rules(), 'body' => ['required', 'string', 'max:10000']];
    }
}
