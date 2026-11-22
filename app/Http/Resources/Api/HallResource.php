<?php

namespace App\Http\Resources\Api;

use App\Models\Hall;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Hall */
class HallResource extends JsonResource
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
            'name' => $this->name,
            'type' => $this->type,
            'description' => $this->description,
            'sports' => $this->whenLoaded('sports', fn () => $this->sports->map(fn ($sport) => ['id' => $sport->id, 'name' => $sport->name])->values()),
            'schedule' => $this->whenLoaded('slots', fn () => $this->slots->groupBy('weekday')->map(fn ($slots, $weekday) => [
                'weekday' => (int) $weekday,
                'weekday_label' => self::weekdayLabel((int) $weekday),
                'slots' => $slots->map(fn ($slot) => [
                    'id' => $slot->id,
                    'start_time' => substr((string) $slot->start_time, 0, 5),
                    'end_time' => substr((string) $slot->end_time, 0, 5),
                ])->values(),
            ])->values()),
            'active_weekdays' => $this->whenLoaded('slots', fn () => $this->slots->pluck('weekday')->unique()->values()),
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
