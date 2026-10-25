<?php

namespace App\Http\Resources\Api;

use App\Models\Reservation;
use App\Support\JalaliDate;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Reservation */
class ReservationResource extends JsonResource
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
            'reserve_date' => $this->reserve_date?->toDateString(),
            'reserve_date_jalali' => JalaliDate::format($this->reserve_date, 'Y/m/d'),
            'is_active' => $this->is_active === null ? null : (bool) $this->is_active,
            'cancelled_at' => JalaliDate::format($this->cancelled_at),
            'slot' => $this->whenLoaded('slot', fn () => ['id' => $this->slot->id, 'weekday' => $this->slot->weekday, 'start_time' => $this->slot->start_time, 'end_time' => $this->slot->end_time, 'hall' => $this->slot->hall?->name]),
            'sport' => $this->whenLoaded('sport', fn () => $this->sport ? ['id' => $this->sport->id, 'name' => $this->sport->name] : null),
            'team_size' => $this->team_size,
            'note' => $this->note,
        ];
    }
}
