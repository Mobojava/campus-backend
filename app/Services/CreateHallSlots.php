<?php

namespace App\Services;

use App\Models\HallSlot;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CreateHallSlots
{
    private const WEEKDAYS = [0 => 'شنبه', 1 => 'یکشنبه', 2 => 'دوشنبه', 3 => 'سه‌شنبه', 4 => 'چهارشنبه', 5 => 'پنجشنبه', 6 => 'جمعه'];

    /**
     * @param  array<string, mixed>  $data
     * @return array{created: list<int>, duplicates: list<int>}
     */
    public function handle(array $data): array
    {
        $schedules = $this->normalizeSchedules($data);
        $weekdays = [];

        foreach ($schedules as $index => $schedule) {
            $weekday = filter_var($schedule['weekday'] ?? null, FILTER_VALIDATE_INT);
            $startTime = $this->normalizeTime($schedule['start_time'] ?? null);
            $endTime = $this->normalizeTime($schedule['end_time'] ?? null);
            $weekdayKey = isset($data['schedules']) ? "schedules.{$index}.weekday" : 'weekdays';
            $endTimeKey = isset($data['schedules']) ? "schedules.{$index}.end_time" : 'end_time';

            if ($weekday === false || $weekday < 0 || $weekday > 6) {
                throw ValidationException::withMessages([$weekdayKey => 'روز هفته انتخاب‌شده معتبر نیست.']);
            }

            if (in_array($weekday, $weekdays, true)) {
                throw ValidationException::withMessages([$weekdayKey => 'هر روز هفته را فقط یک‌بار انتخاب کنید.']);
            }

            if ($startTime === null || $endTime === null || $endTime <= $startTime) {
                throw ValidationException::withMessages([$endTimeKey => 'ساعت پایان باید پس از ساعت آغاز باشد.']);
            }

            $weekdays[] = $weekday;
            $schedules[$index] = [
                'weekday' => $weekday,
                'start_time' => $startTime,
                'end_time' => $endTime,
            ];
        }

        if ($schedules === []) {
            throw ValidationException::withMessages(['schedules' => 'حداقل یک روز و بازه زمانی انتخاب کنید.']);
        }

        $created = [];
        $duplicates = [];

        DB::transaction(function () use ($data, $schedules, &$created, &$duplicates): void {
            foreach ($schedules as $schedule) {
                $overlaps = HallSlot::query()
                    ->where('hall_id', $data['hall_id'])
                    ->where('weekday', $schedule['weekday'])
                    ->where('start_time', '<', $schedule['end_time'])
                    ->where('end_time', '>', $schedule['start_time'])
                    ->exists();

                if ($overlaps) {
                    $duplicates[] = $schedule['weekday'];

                    continue;
                }

                HallSlot::query()->create([
                    'hall_id' => $data['hall_id'],
                    'weekday' => $schedule['weekday'],
                    'start_time' => $schedule['start_time'],
                    'end_time' => $schedule['end_time'],
                    'is_active' => $data['is_active'] ?? true,
                ]);
                $created[] = $schedule['weekday'];
            }
        });

        if ($created === []) {
            throw ValidationException::withMessages(['schedules' => 'هیچ سانسی ساخته نشد؛ همه روزهای انتخاب‌شده تکراری یا دارای هم‌پوشانی هستند.']);
        }

        return ['created' => $created, 'duplicates' => $duplicates];
    }

    /** @param array<string, mixed> $data
     * @return list<array{weekday: int|string, start_time: string, end_time: string}>
     */
    private function normalizeSchedules(array $data): array
    {
        if (isset($data['schedules']) && is_array($data['schedules'])) {
            return array_values($data['schedules']);
        }

        return array_map(
            fn (int|string $weekday): array => [
                'weekday' => $weekday,
                'start_time' => $data['start_time'] ?? '',
                'end_time' => $data['end_time'] ?? '',
            ],
            $data['weekdays'] ?? [],
        );
    }

    private function normalizeTime(mixed $time): ?string
    {
        if (! is_string($time) || ! preg_match('/^(?:[01]\d|2[0-3]):[0-5]\d(?::[0-5]\d)?$/', $time)) {
            return null;
        }

        return strlen($time) === 5 ? "{$time}:00" : $time;
    }

    /** @param list<int> $weekdays */
    public static function weekdayNames(array $weekdays): string
    {
        return collect($weekdays)
            ->map(fn (int $weekday): string => self::WEEKDAYS[$weekday] ?? 'نامشخص')
            ->implode('، ');
    }
}
