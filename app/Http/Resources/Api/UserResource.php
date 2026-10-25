<?php

namespace App\Http\Resources\Api;

use App\Models\User;
use App\Support\JalaliDate;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin User */
class UserResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'first_name' => $this->first_name,
            'last_name' => $this->last_name,
            'national_id' => $this->national_id,
            'student_number' => $this->student_number,
            'phone' => $this->phone,
            'gender' => $this->gender,
            'role' => $this->role,
            'status' => $this->status,
            'created_at' => JalaliDate::format($this->created_at),
        ];
    }
}
