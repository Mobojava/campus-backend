<?php

namespace App\Services;

use App\Models\Dormitory;
use App\Models\GuestRequest;
use App\Models\Setting;
use App\Models\User;
use App\Support\JalaliDate;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class GuestAvailabilityService
{
    private const TIMEZONE = 'Asia/Tehran';

    /**
     * Statuses that keep a bed reserved; rejected requests free their nights immediately.
     *
     * @var list<string>
     */
    private const ACTIVE_STATUSES = ['pending', 'assigned', 'approved'];

    public function windowDays(): int
    {
        return max(1, (int) (Setting::query()->where('key', 'guest_request_window_days')->value('value') ?? 7));
    }

    public function maxNights(): int
    {
        return max(1, (int) (Setting::query()->where('key', 'guest_request_max_nights')->value('value') ?? 1));
    }

    public function weeklyLimit(): ?int
    {
        $value = Setting::query()->where('key', 'guest_requests_per_week_limit')->value('value');

        return $value === null || trim((string) $value) === '' ? null : max(0, (int) $value);
    }

    public function today(): Carbon
    {
        return now(self::TIMEZONE)->startOfDay();
    }

    public function lastBookableDate(): Carbon
    {
        return $this->today()->addDays($this->windowDays() - 1);
    }

    /**
     * @return array<string, int> Occupied beds per "Y-m-d" date.
     */
    public function occupancy(Dormitory $dormitory, Carbon $from, Carbon $to, ?int $excludeRequestId = null): array
    {
        $from = $from->copy()->startOfDay();
        $to = $to->copy()->startOfDay();

        if ($from->greaterThan($to)) {
            return [];
        }

        $lookback = max(7, $this->maxNights());
        $requests = GuestRequest::query()
            ->whereIn('status', self::ACTIVE_STATUSES)
            ->whereDate('arrival_date', '>=', $from->copy()->subDays($lookback - 1)->toDateString())
            ->whereDate('arrival_date', '<=', $to->toDateString())
            ->where(function ($query) use ($dormitory): void {
                $query->where('dormitory_id', $dormitory->id)
                    ->orWhereHas('assignment', fn ($assignment) => $assignment->where('dormitory_id', $dormitory->id));
            })
            ->with('assignment:id,guest_request_id,dormitory_id')
            ->when($excludeRequestId !== null, fn ($query) => $query->whereKeyNot($excludeRequestId))
            ->get(['id', 'arrival_date', 'nights', 'dormitory_id']);

        $counts = [];
        for ($date = $from->copy(); $date->lessThanOrEqualTo($to); $date->addDay()) {
            $counts[$date->toDateString()] = 0;
        }

        foreach ($requests as $request) {
            $effectiveDormitoryId = $request->assignment?->dormitory_id ?? $request->dormitory_id;

            if ((int) $effectiveDormitoryId !== (int) $dormitory->id) {
                continue;
            }

            $start = $request->arrival_date->copy()->startOfDay();
            $end = $start->copy()->addDays(max(1, (int) $request->nights) - 1);
            $cursor = $start->greaterThan($from) ? $start : $from->copy();
            $limit = $end->lessThan($to) ? $end : $to;

            for (; $cursor->lessThanOrEqualTo($limit); $cursor->addDay()) {
                $key = $cursor->toDateString();
                $counts[$key] = ($counts[$key] ?? 0) + 1;
            }
        }

        return $counts;
    }

    public function occupiedOn(Dormitory $dormitory, Carbon $date, ?int $excludeRequestId = null): int
    {
        return $this->occupancy($dormitory, $date, $date, $excludeRequestId)[$date->toDateString()] ?? 0;
    }

    /**
     * @return list<array{date: string, weekday_label: string, occupied: int, remaining: int, is_full: bool}>
     */
    public function availability(Dormitory $dormitory, ?Carbon $from = null, ?int $days = null): array
    {
        $from = ($from ?? $this->today())->copy()->startOfDay();
        $days = max(1, $days ?? $this->windowDays());
        $counts = $this->occupancy($dormitory, $from, $from->copy()->addDays($days - 1));

        $availability = [];
        for ($offset = 0; $offset < $days; $offset++) {
            $date = $from->copy()->addDays($offset);
            $occupied = $counts[$date->toDateString()] ?? 0;
            $remaining = max(0, $dormitory->capacity - $occupied);

            $availability[] = [
                'date' => $date->toDateString(),
                'weekday_label' => self::weekdayLabel(($date->isoWeekday() + 1) % 7),
                'occupied' => $occupied,
                'remaining' => $remaining,
                'is_full' => $remaining === 0,
            ];
        }

        return $availability;
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function createRequest(array $attributes, ?Dormitory $dormitory): GuestRequest
    {
        return DB::transaction(function () use ($attributes, $dormitory): GuestRequest {
            if ($dormitory !== null) {
                $dormitory = Dormitory::query()->whereKey($dormitory->id)->lockForUpdate()->first();

                if ($dormitory === null || ! $dormitory->is_active) {
                    throw ValidationException::withMessages([
                        'dormitory_id' => ['خوابگاه انتخاب‌شده معتبر نیست.'],
                    ]);
                }
            }

            $hostUserId = $attributes['host_user_id'] ?? null;

            if ($hostUserId !== null) {
                User::query()->whereKey($hostUserId)->lockForUpdate()->first();
            }

            $this->assertWithinWeeklyLimit((string) $attributes['host_student_number'], $hostUserId);

            if ($dormitory !== null) {
                $this->assertCapacity(
                    $dormitory,
                    Carbon::parse((string) $attributes['arrival_date'], self::TIMEZONE)->startOfDay(),
                    (int) $attributes['nights'],
                );
            }

            return GuestRequest::create([
                ...$attributes,
                'status' => $attributes['status'] ?? 'pending',
            ]);
        });
    }

    /**
     * Dates on which approving this request would push the dormitory over capacity.
     *
     * @return list<string> Jalali dates
     */
    public function capacityWarnings(Dormitory $dormitory, Carbon $arrival, int $nights, ?int $excludeRequestId = null): array
    {
        $counts = $this->occupancy(
            $dormitory,
            $arrival->copy()->startOfDay(),
            $arrival->copy()->addDays(max(1, $nights) - 1),
            $excludeRequestId,
        );

        $warnings = [];

        foreach ($counts as $date => $occupied) {
            if ($occupied >= $dormitory->capacity) {
                $warnings[] = JalaliDate::format(Carbon::parse($date, self::TIMEZONE), 'Y/m/d');
            }
        }

        return $warnings;
    }

    public function dormitoryLabel(Dormitory $dormitory): string
    {
        $name = trim((string) $dormitory->name);
        $name = preg_replace('/^خوابگاه\s+/u', '', $name) ?: $name;

        return 'خوابگاه '.$name;
    }

    private function assertWithinWeeklyLimit(string $hostStudentNumber, ?int $hostUserId): void
    {
        $limit = $this->weeklyLimit();

        if ($limit === null) {
            return;
        }

        $requestCount = GuestRequest::query()
            ->whereIn('status', self::ACTIVE_STATUSES)
            ->where('created_at', '>=', now()->subDays(7))
            ->where(function ($query) use ($hostStudentNumber, $hostUserId): void {
                if ($hostUserId === null) {
                    $query->where('host_student_number', $hostStudentNumber);

                    return;
                }

                $query->where('host_user_id', $hostUserId)
                    ->orWhere(fn ($fallback) => $fallback
                        ->whereNull('host_user_id')
                        ->where('host_student_number', $hostStudentNumber));
            })
            ->count();

        if ($requestCount >= $limit) {
            throw ValidationException::withMessages([
                'host_student_number' => ["سقف درخواست میهمان در هر ۷ روز تکمیل شده است؛ حداکثر {$limit} درخواست مجاز است."],
            ]);
        }
    }

    private function assertCapacity(Dormitory $dormitory, Carbon $arrival, int $nights): void
    {
        $counts = $this->occupancy($dormitory, $arrival, $arrival->copy()->addDays(max(1, $nights) - 1));

        for ($offset = 0; $offset < max(1, $nights); $offset++) {
            $date = $arrival->copy()->addDays($offset);

            if (($counts[$date->toDateString()] ?? 0) >= $dormitory->capacity) {
                throw ValidationException::withMessages([
                    'dormitory_id' => [
                        'ظرفیت '.$this->dormitoryLabel($dormitory).' در تاریخ '.JalaliDate::format($date, 'Y/m/d').' تکمیل است.',
                    ],
                ]);
            }
        }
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
