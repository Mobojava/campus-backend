<?php

namespace App\Http\Resources\Api;

use App\Models\User;
use App\Support\JalaliDate;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin User */
class StaffUserResource extends JsonResource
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
            'full_name' => trim($this->first_name.' '.$this->last_name),
            'student_number' => $this->student_number,
            'national_id_masked' => $this->maskedNationalId(),
            'phone' => $this->phone,
            'gender' => $this->gender,
            'status' => $this->status,
            'reports_count' => $this->reports_count,
            'created_at' => JalaliDate::format($this->created_at),
        ];
    }

    private function maskedNationalId(): ?string
    {
        $nationalId = $this->resource->getAttribute('national_id');

        if ($nationalId === null || $nationalId === '') {
            return null;
        }

        return str_repeat('*', max(0, strlen($nationalId) - 4)).substr($nationalId, -4);
    }
}
