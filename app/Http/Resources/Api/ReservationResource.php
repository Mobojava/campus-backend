<?php

namespace App\Http\Resources\Api;

use App\Models\Reservation;
use App\Support\JalaliDate;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Carbon;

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
        $date = Carbon::parse($this->reserve_date, 'Asia/Tehran');
        $startTime = substr((string) (filled($this->start_time) ? $this->start_time : $this->slot?->start_time), 0, 8);
        $endTime = substr((string) (filled($this->end_time) ? $this->end_time : $this->slot?->end_time), 0, 8);
        $canCancel = (bool) $this->is_active
            && ($date->isAfter(now('Asia/Tehran')->startOfDay())
                || ($date->isToday() && $startTime !== '' && $startTime > now('Asia/Tehran')->format('H:i:s')));

        return [
            'id' => $this->id,
            'hall' => $this->whenLoaded('slot', fn () => ['id' => $this->slot->hall?->id, 'name' => $this->slot->hall?->name]),
            'reserve_date' => $this->reserve_date?->toDateString(),
            'reserve_date_jalali' => JalaliDate::format($this->reserve_date, 'Y/m/d'),
            'weekday_label' => $this->slot ? self::weekdayLabel((int) $this->slot->weekday) : null,
            'start_time' => $startTime !== '' ? substr($startTime, 0, 5) : null,
            'end_time' => $endTime !== '' ? substr($endTime, 0, 5) : null,
            'is_active' => $this->is_active === null ? null : (bool) $this->is_active,
            'status' => $this->is_active ? 'active' : 'cancelled',
            'can_cancel' => $canCancel,
            'cancelled_at' => JalaliDate::format($this->cancelled_at),
            'created_at' => $this->created_at?->toIso8601String(),
            'slot' => $this->whenLoaded('slot', fn () => ['id' => $this->slot->id, 'weekday' => $this->slot->weekday, 'start_time' => substr((string) $this->slot->start_time, 0, 5), 'end_time' => substr((string) $this->slot->end_time, 0, 5), 'hall' => $this->slot->hall?->name]),
            'sport' => $this->whenLoaded('sport', fn () => $this->sport ? ['id' => $this->sport->id, 'name' => $this->sport->name] : null),
            'team_size' => $this->team_size,
            'note' => $this->note,
        ];
    }

    private static function weekdayLabel(int $weekday): string
    {
        return [
            "\u{0634}\u{0646}\u{0628}\u{0647}", "\u{06cc}\u{06a9}\u{0634}\u{0646}\u{0628}\u{0647}",
            "\u{062f}\u{0648}\u{0634}\u{0646}\u{0628}\u{0647}", "\u{0633}\u{0647}\u{200c}\u{0634}\u{0646}\u{0628}\u{0647}",
            "\u{0686}\u{0647}\u{0627}\u{0631}\u{0634}\u{0646}\u{0628}\u{0647}", "\u{067e}\u{0646}\u{062c}\u{0634}\u{0646}\u{0628}\u{0647}",
            "\u{062c}\u{0645}\u{0639}\u{0647}",
        ][$weekday] ?? '';
    }
}
