<?php

namespace App\Http\Resources\Api;

use App\Models\GuestRequest;
use App\Support\JalaliDate;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin GuestRequest */
class GuestRequestResource extends JsonResource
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
            'guest_first_name' => $this->guest_first_name,
            'guest_last_name' => $this->guest_last_name,
            'guest_national_id' => $this->guest_national_id,
            'guest_phone' => $this->guest_phone,
            'nights' => $this->nights,
            'arrival_date' => $this->arrival_date?->toDateString(),
            'arrival_date_jalali' => JalaliDate::format($this->arrival_date, 'Y/m/d'),
            'status' => $this->status,
            'admin_note' => $this->admin_note,
            'assignment' => $this->whenLoaded('assignment', fn () => $this->assignment ? [
                'dormitory' => $this->assignment->dormitory?->name,
                'room_number' => $this->assignment->room_number,
                'bed_number' => $this->assignment->bed_number,
                'supervisor_approved_at' => JalaliDate::format($this->assignment->supervisor_approved_at),
            ] : null),
            'created_at' => JalaliDate::format($this->created_at),
        ];
    }
}
