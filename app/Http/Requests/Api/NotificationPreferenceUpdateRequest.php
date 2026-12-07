<?php

namespace App\Http\Requests\Api;

use App\Enums\NotificationChannel;
use Illuminate\Foundation\Http\FormRequest;

class NotificationPreferenceUpdateRequest extends FormRequest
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
            'channels' => ['required', 'array', 'min:1', 'array:'.implode(',', NotificationChannel::values())],
            'channels.*' => ['boolean'],
        ];
    }
}
