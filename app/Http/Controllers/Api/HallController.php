<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\HallAvailabilityRequest;
use App\Http\Requests\Api\HallSlotsRequest;
use App\Http\Resources\Api\HallResource;
use App\Models\Hall;
use App\Models\Reservation;
use App\Models\Setting;
use App\Models\User;
use App\Support\GameSlots;
use Dedoc\Scramble\Attributes\Group;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Carbon;

#[Group('سالن و رزرو', weight: 4)]
class HallController extends Controller
{
    private const TIMEZONE = 'Asia/Tehran';

    public function index(): AnonymousResourceCollection
    {
        return HallResource::collection(
            Hall::query()
                ->where('is_active', true)
                ->with(['sports' => fn ($query) => $query->where('sports.is_active', true), 'slots' => fn ($query) => $query->where('is_active', true)->orderBy('weekday')->orderBy('start_time')])
                ->orderBy('name')
                ->paginate(15),
        );
    }

    public function slots(HallSlotsRequest $request, Hall $hall): JsonResponse
    {
        abort_unless($hall->is_active, 404);

        $date = Carbon::createFromFormat('!Y-m-d', $request->validated('date'), self::TIMEZONE);
        $windowDays = $this->reservationWindowDays();
        $today = now(self::TIMEZONE)->startOfDay();
        $lastBookableDate = $today->copy()->addDays($windowDays - 1);

        if ($date->greaterThan($lastBookableDate)) {
            return response()->json(['date' => $date->toDateString(), 'weekday' => ($date->isoWeekday() + 1) % 7, 'data' => []]);
        }

        $weekday = ($date->isoWeekday() + 1) % 7;
        $duration = GameSlots::durationMinutes();
        $slots = $hall->slots()->where('weekday', $weekday)->where('is_active', true)
            ->with(['reservations' => fn ($query) => $query->whereDate('reserve_date', $date)->where('is_active', true)])
            ->orderBy('start_time')->get();

        $now = now(self::TIMEZONE)->format('H:i:s');

        return response()->json([
            'date' => $date->toDateString(),
            'weekday' => $weekday,
            'data' => $slots->map(function ($slot) use ($date, $duration, $now): array {
                $times = collect(GameSlots::blocks($slot, $duration))
                    ->map(function (array $block) use ($slot, $date, $now): array {
                        $reserved = $slot->reservations->contains(
                            fn ($reservation): bool => $reservation->start_time === null
                                || substr((string) $reservation->start_time, 0, 5) === substr($block['start'], 0, 5),
                        );
                        $past = $date->isToday() && $block['start'] <= $now;

                        return [
                            'start_time' => substr($block['start'], 0, 5),
                            'end_time' => substr($block['end'], 0, 5),
                            'is_available' => ! $reserved && ! $past,
                        ];
                    })
                    ->values()
                    ->all();

                return [
                    'id' => $slot->id,
                    'start_time' => substr((string) $slot->start_time, 0, 5),
                    'end_time' => substr((string) $slot->end_time, 0, 5),
                    'is_available' => collect($times)->contains(fn (array $time): bool => $time['is_available']),
                    'times' => $times,
                ];
            }),
        ]);
    }

    public function availability(HallAvailabilityRequest $request, Hall $hall): JsonResponse
    {
        abort_unless($hall->is_active, 404);

        $user = $request->user();
        abort_unless($user instanceof User, 401);
        abort_if($user->role !== 'student' || $user->status !== 'active', 403, 'حساب فعال دانشجویی برای این درخواست لازم است.');
        $today = now(self::TIMEZONE)->startOfDay();
        $from = Carbon::createFromFormat('!Y-m-d', $request->validated('from', $today->toDateString()), self::TIMEZONE);
        $settings = Setting::query()
            ->whereIn('key', ['reservation_window_days', 'reservation_max_active_per_user', 'reservation_reserver_visibility', 'reservation_game_duration_minutes'])
            ->pluck('value', 'key');
        $windowDays = max(1, (int) ($settings['reservation_window_days'] ?? 7));
        $duration = GameSlots::normalizeDuration($settings['reservation_game_duration_minutes'] ?? null);
        $to = $today->copy()->addDays($windowDays - 1);

        if ($from->lt($today) || $from->gt($to)) {
            return response()->json([
                'message' => 'تاریخ شروع خارج از بازه مجاز رزرو است.',
                'errors' => ['from' => ['تاریخ شروع باید بین امروز و آخرین روز مجاز رزرو باشد.']],
            ], 422);
        }

        $rangeEnd = $from->copy()->addDays($windowDays - 1);
        if ($rangeEnd->gt($to)) {
            return response()->json([
                'message' => 'بازه درخواستی از آخرین روز مجاز رزرو عبور می‌کند.',
                'errors' => ['from' => ['بازه باید به‌طور کامل در محدوده رزرو قرار بگیرد.']],
            ], 422);
        }
        $weekdays = collect(range(0, $windowDays - 1))
            ->map(fn (int $offset): int => ($from->copy()->addDays($offset)->isoWeekday() + 1) % 7)
            ->unique()
            ->all();

        $slots = $hall->slots()
            ->where('is_active', true)
            ->whereIn('weekday', $weekdays)
            ->orderBy('start_time')
            ->get();

        $reservations = Reservation::query()
            ->whereIn('hall_slot_id', $slots->pluck('id'))
            ->whereBetween('reserve_date', [$from->toDateString(), $rangeEnd->toDateString()])
            ->where('is_active', true)
            ->with(['user:id,first_name,last_name', 'sport:id,name'])
            ->get()
            ->groupBy(fn (Reservation $reservation): string => $reservation->reserve_date->toDateString().':'.$reservation->hall_slot_id);

        $activeCount = $user->reservations()
            ->where('is_active', true)
            ->where(function ($query) use ($today): void {
                $query->whereDate('reserve_date', '>', $today->toDateString())
                    ->orWhere(function ($todayReservations) use ($today): void {
                        $todayReservations->whereDate('reserve_date', $today->toDateString())
                            ->whereHas('slot', fn ($slotQuery) => $slotQuery->where('start_time', '>', now(self::TIMEZONE)->format('H:i:s')));
                    });
            })
            ->count();
        $maximum = max(0, (int) ($settings['reservation_max_active_per_user'] ?? 2));
        $visibility = $settings['reservation_reserver_visibility'] ?? 'masked';

        $days = collect(range(0, $windowDays - 1))->map(function (int $offset) use ($from, $slots, $reservations, $user, $visibility, $duration): array {
            $date = $from->copy()->addDays($offset);
            $weekday = ($date->isoWeekday() + 1) % 7;
            $now = now(self::TIMEZONE)->format('H:i:s');

            return [
                'date' => $date->toDateString(),
                'weekday' => $weekday,
                'weekday_label' => self::weekdayLabel($weekday),
                'slots' => $slots->where('weekday', $weekday)->map(function ($slot) use ($date, $reservations, $user, $visibility, $duration, $now): array {
                    $slotReservations = $reservations->get($date->toDateString().':'.$slot->id, collect());

                    $times = collect(GameSlots::blocks($slot, $duration))->map(function (array $block) use ($slotReservations, $date, $user, $visibility, $now): array {
                        $blockStart = substr($block['start'], 0, 5);
                        $reservation = $slotReservations->first(fn (Reservation $reservation): bool => $reservation->start_time === null
                            || substr((string) $reservation->start_time, 0, 5) === $blockStart);
                        $past = $date->isToday() && $block['start'] <= $now;
                        $status = match (true) {
                            $past => 'past',
                            ! $reservation => 'available',
                            $reservation->user_id === $user->id => 'mine',
                            default => 'reserved',
                        };

                        return [
                            'start_time' => $blockStart,
                            'end_time' => substr($block['end'], 0, 5),
                            'status' => $status,
                            'reservation' => match ($status) {
                                'past', 'available' => null,
                                'reserved' => [
                                    'reserver_name' => $this->reserverName($reservation, (string) $visibility),
                                    'sport' => $reservation->sport ? ['id' => $reservation->sport->id, 'name' => $reservation->sport->name] : null,
                                    'team_size' => $reservation->team_size,
                                ],
                                'mine' => [
                                    'id' => $reservation->id,
                                    'sport' => $reservation->sport ? ['id' => $reservation->sport->id, 'name' => $reservation->sport->name] : null,
                                    'team_size' => $reservation->team_size,
                                    'note' => $reservation->note,
                                    'can_cancel' => $this->canCancel($reservation, $block['start']),
                                ],
                                default => null,
                            },
                        ];
                    })->values();

                    $statuses = $times->pluck('status');
                    $status = match (true) {
                        $statuses->isEmpty(), $statuses->every(fn (string $value): bool => $value === 'past') => 'past',
                        $statuses->contains('available') => 'available',
                        $statuses->contains('mine') => 'mine',
                        default => 'reserved',
                    };

                    return [
                        'slot_id' => $slot->id,
                        'start_time' => substr((string) $slot->start_time, 0, 5),
                        'end_time' => substr((string) $slot->end_time, 0, 5),
                        'status' => $status,
                        'reservation' => $times->count() === 1 ? $times->first()['reservation'] : null,
                        'times' => $times->all(),
                    ];
                })->values()->all(),
            ];
        });

        return response()->json([
            'generated_at' => now(self::TIMEZONE)->toIso8601String(),
            'server_time' => now(self::TIMEZONE)->format('Y-m-d\TH:i:sP'),
            'timezone' => self::TIMEZONE,
            'window' => ['from' => $from->toDateString(), 'to' => $rangeEnd->toDateString(), 'days' => $windowDays],
            'limits' => ['max_active_per_user' => $maximum, 'active_count' => $activeCount, 'remaining' => max(0, $maximum - $activeCount)],
            'hall' => ['id' => $hall->id, 'name' => $hall->name, 'type' => $hall->type],
            'sports' => $hall->sports()->where('sports.is_active', true)->orderBy('sports.name')->get(['sports.id', 'sports.name'])->map(fn ($sport) => ['id' => $sport->id, 'name' => $sport->name])->values(),
            'days' => $days,
        ]);
    }

    private function reservationWindowDays(): int
    {
        return max(1, (int) (Setting::query()->where('key', 'reservation_window_days')->value('value') ?? 7));
    }

    private function maximumActiveReservations(): int
    {
        return max(0, (int) (Setting::query()->where('key', 'reservation_max_active_per_user')->value('value') ?? 2));
    }

    private function reserverName(Reservation $reservation, string $visibility): ?string
    {
        if ($visibility === 'none') {
            return null;
        }

        $name = trim((string) $reservation->user?->first_name);
        $lastName = trim((string) $reservation->user?->last_name);

        if ($visibility === 'full') {
            return trim($name.' '.$lastName);
        }

        return $name.($lastName !== '' ? ' '.mb_substr($lastName, 0, 1, 'UTF-8').'.' : '');
    }

    private function canCancel(Reservation $reservation, string $slotStartTime): bool
    {
        $date = Carbon::parse($reservation->reserve_date, self::TIMEZONE);
        $startTime = substr($slotStartTime, 0, 8);

        return (bool) $reservation->is_active
            && ($date->isAfter(now(self::TIMEZONE)->startOfDay())
                || ($date->isToday() && $startTime > now(self::TIMEZONE)->format('H:i:s')));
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
