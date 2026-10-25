<?php

namespace App\Services;

use App\Models\HallSlot;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CreateHallSlots
{
    private const WEEKDAYS = [0 => 'شنبه', 1 => 'یکشنبه', 2 => 'دوشنبه', 3 => 'سه‌شنبه', 4 => 'چهارشنبه', 5 => 'پنجشنبه', 6 => 'جمعه'];

    /** @param array<int, int|string> $weekdays
     * @return array{created: list<int>, duplicates: list<int>}
     */
    public function handle(array $data): array
    {
        if (strtotime($data['end_time']) <= strtotime($data['start_time'])) {
            throw ValidationException::withMessages(['end_time' => 'ساعت پایان باید پس از ساعت آغاز باشد.']);
        }

        $created = [];
        $duplicates = [];

        DB::transaction(function () use ($data, &$created, &$duplicates): void {
            foreach ($data['weekdays'] as $weekday) {
                $weekday = (int) $weekday;
                $overlaps = HallSlot::query()
                    ->where('hall_id', $data['hall_id'])
                    ->where('weekday', $weekday)
                    ->where('start_time', '<', $data['end_time'])
                    ->where('end_time', '>', $data['start_time'])
                    ->exists();

                if ($overlaps) {
                    $duplicates[] = $weekday;

                    continue;
                }

                HallSlot::create([
                    'hall_id' => $data['hall_id'],
                    'weekday' => $weekday,
                    'start_time' => $data['start_time'],
                    'end_time' => $data['end_time'],
                    'is_active' => $data['is_active'] ?? true,
                ]);
                $created[] = $weekday;
            }
        });

        if ($created === []) {
            throw ValidationException::withMessages(['weekdays' => 'هیچ روزی ساخته نشد؛ همهٔ روزهای انتخاب‌شده تکراری یا دارای هم‌پوشانی هستند.']);
        }

        return ['created' => $created, 'duplicates' => $duplicates];
    }

    /** @param list<int> $weekdays */
    public static function weekdayNames(array $weekdays): string
    {
        return collect($weekdays)->map(fn (int $weekday): string => self::WEEKDAYS[$weekday])->implode('، ');
    }
}
