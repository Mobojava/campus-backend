<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Dormitory;
use App\Services\GuestAvailabilityService;
use App\Support\JalaliDate;
use Dedoc\Scramble\Attributes\Group;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

#[Group('درخواست میهمانی', weight: 5)]
class DormitoryController extends Controller
{
    private const TIMEZONE = 'Asia/Tehran';

    /** فهرست خوابگاه‌های فعال همراه با ظرفیت و وضعیت اشغال روزهای قابل درخواست. */
    public function index(GuestAvailabilityService $availability): JsonResponse
    {
        $from = $availability->today();
        $to = $availability->lastBookableDate();
        $dormitories = Dormitory::query()
            ->where('is_active', true)
            ->orderBy('name')
            ->get()
            ->map(fn (Dormitory $dormitory): array => [
                'id' => $dormitory->id,
                'name' => $dormitory->name,
                'capacity' => $dormitory->capacity,
                'availability' => $availability->availability($dormitory, $from),
            ])
            ->values();

        return response()->json([
            'generated_at' => now(self::TIMEZONE)->toIso8601String(),
            'timezone' => self::TIMEZONE,
            'window' => ['from' => $from->toDateString(), 'to' => $to->toDateString(), 'days' => $availability->windowDays()],
            'max_nights' => $availability->maxNights(),
            'data' => $dormitories,
        ]);
    }

    /** ظرفیت و اشغال یک خوابگاه در یک روز مشخص؛ بدون پارامتر date، امروز برگردانده می‌شود. */
    public function availability(Request $request, Dormitory $dormitory, GuestAvailabilityService $availability): JsonResponse
    {
        abort_unless($dormitory->is_active, 404);

        $dateParam = $request->query('date');
        $today = $availability->today();
        $lastDate = $availability->lastBookableDate();

        if ($dateParam !== null && $dateParam !== '') {
            if (! is_string($dateParam) || ! preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $dateParam, $matches)) {
                return $this->invalidDateResponse();
            }

            try {
                $date = Carbon::createFromFormat('!Y-m-d', $dateParam, self::TIMEZONE);
            } catch (\Throwable) {
                return $this->invalidDateResponse();
            }

            if ($date->format('Y-m-d') !== $dateParam) {
                return $this->invalidDateResponse();
            }
        } else {
            $date = $today->copy();
        }

        if ($date->lessThan($today) || $date->greaterThan($lastDate)) {
            return response()->json([
                'message' => 'تاریخ خارج از بازه مجاز درخواست میهمان است.',
                'errors' => [
                    'date' => ['تاریخ باید بین '.JalaliDate::format($today, 'Y/m/d').' و '.JalaliDate::format($lastDate, 'Y/m/d').' باشد.'],
                ],
            ], 422);
        }

        $day = $availability->availability($dormitory, $date, 1)[0];

        return response()->json([
            'dormitory' => ['id' => $dormitory->id, 'name' => $dormitory->name, 'capacity' => $dormitory->capacity],
            'window' => ['from' => $today->toDateString(), 'to' => $lastDate->toDateString(), 'days' => $availability->windowDays()],
            ...$day,
        ]);
    }

    private function invalidDateResponse(): JsonResponse
    {
        return response()->json([
            'message' => 'قالب تاریخ نامعتبر است.',
            'errors' => ['date' => ['تاریخ را به قالب Y-m-d وارد کنید؛ مثلاً 2026-12-07.']],
        ], 422);
    }
}
