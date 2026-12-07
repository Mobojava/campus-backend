<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\ReservationIdentityRequest;
use App\Http\Requests\Api\ReservationStoreRequest;
use App\Http\Resources\Api\ReservationResource;
use App\Models\HallSlot;
use App\Models\Reservation;
use App\Models\Setting;
use App\Models\Sport;
use App\Models\User;
use App\Services\ActivityLogger;
use App\Support\GameSlots;
use Dedoc\Scramble\Attributes\Group;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

#[Group('سالن و رزرو', weight: 4)]
class ReservationController extends Controller
{
    private const TIMEZONE = 'Asia/Tehran';

    public function index(ReservationIdentityRequest $request): AnonymousResourceCollection
    {
        $user = $this->resolveStudent($request);
        $status = $request->query('status');
        abort_if($status !== null && ! in_array($status, ['active', 'cancelled'], true), 422, 'وضعیت انتخاب‌شده معتبر نیست.');

        $query = $user->reservations()->with(['slot.hall', 'sport']);
        if ($status !== null) {
            if ($status === 'active') {
                $query->where('is_active', true);
            } else {
                $query->whereNull('is_active');
            }
        }

        return ReservationResource::collection(
            $query
                ->orderByRaw('CASE WHEN reserve_date >= ? AND is_active = 1 THEN 0 ELSE 1 END', [now(self::TIMEZONE)->toDateString()])
                ->orderBy('reserve_date')
                ->orderBy('created_at')
                ->paginate(15),
        );
    }

    /** ثبت رزرو جدید برای کاربر فعال. */
    public function store(ReservationStoreRequest $request, ActivityLogger $activityLogger): JsonResponse
    {
        $user = $this->resolveStudent($request);
        $slot = HallSlot::with(['hall', 'hall.sports'])->findOrFail($request->integer('hall_slot_id'));
        abort_unless($slot->is_active && $slot->hall->is_active, 422, 'این سالن یا سانس غیرفعال است.');

        $sportId = $request->validated('sport_id');
        if ($sportId && ! $slot->hall->sports->contains(fn (Sport $sport): bool => $sport->id === (int) $sportId && $sport->is_active)) {
            return response()->json(['message' => 'این ورزش برای سالن انتخاب‌شده مجاز نیست.'], 422);
        }

        $reserveDate = Carbon::createFromFormat('!Y-m-d', $request->validated('reserve_date'), self::TIMEZONE);
        $windowDays = $this->reservationWindowDays();
        $today = now(self::TIMEZONE)->startOfDay();
        $lastBookableDate = $today->copy()->addDays($windowDays - 1);

        if ($reserveDate->lt($today) || $reserveDate->gt($lastBookableDate)) {
            return response()->json(['message' => 'تاریخ رزرو خارج از بازه مجاز رزرو است.'], 422);
        }

        if (($reserveDate->isoWeekday() + 1) % 7 !== $slot->weekday) {
            return response()->json(['message' => 'این سانس در روز انتخاب‌شده برگزار نمی‌شود.'], 422);
        }

        $blocks = GameSlots::blocks($slot);
        $requestedStart = GameSlots::normalizeStartTime($request->input('start_time'));

        if ($blocks === []) {
            return response()->json(['message' => 'این سانس بازهٔ قابل رزرو ندارد.'], 422);
        }

        if ($requestedStart === null && count($blocks) > 1) {
            return response()->json(['message' => 'زمان بازی را انتخاب کنید.'], 422);
        }

        $block = $requestedStart === null
            ? $blocks[0]
            : collect($blocks)->first(fn (array $block): bool => substr($block['start'], 0, 5) === substr($requestedStart, 0, 5));

        if ($block === null) {
            return response()->json(['message' => 'زمان انتخاب‌شده جزو بازه‌های این سانس نیست.'], 422);
        }

        if ($reserveDate->isToday() && $block['start'] <= now(self::TIMEZONE)->format('H:i:s')) {
            return response()->json(['message' => 'زمان شروع این سانس گذشته است و امکان رزرو آن وجود ندارد.'], 422);
        }

        $alreadyReserved = Reservation::query()
            ->where('hall_slot_id', $slot->id)
            ->whereDate('reserve_date', $reserveDate->toDateString())
            ->where('is_active', true)
            ->where(function ($query) use ($block): void {
                $query->whereNull('start_time')->orWhere('start_time', $block['start']);
            })
            ->exists();

        if ($alreadyReserved) {
            return response()->json(['message' => 'این زمان قبلاً رزرو شده است.'], 409);
        }

        $maxActiveReservations = $this->maximumActiveReservations();
        $activeFutureReservations = $user->reservations()
            ->where('is_active', true)
            ->where(function ($query) use ($today): void {
                $query->whereDate('reserve_date', '>', $today->toDateString())
                    ->orWhere(function ($todayReservations) use ($today): void {
                        $todayReservations->whereDate('reserve_date', $today->toDateString())
                            ->whereHas('slot', fn ($slotQuery) => $slotQuery->where('start_time', '>', now(self::TIMEZONE)->format('H:i:s')));
                    });
            })
            ->count();

        if ($activeFutureReservations >= $maxActiveReservations) {
            return response()->json(['message' => 'تعداد رزروهای فعال آینده شما به سقف مجاز رسیده است.'], 422);
        }

        try {
            $reservation = DB::transaction(fn (): Reservation => Reservation::create([
                'hall_slot_id' => $slot->id,
                'reserve_date' => $reserveDate->toDateString(),
                'start_time' => $block['start'],
                'end_time' => $block['end'],
                'sport_id' => $sportId,
                'team_size' => $request->validated('team_size'),
                'note' => $request->validated('note'),
                'user_id' => $user->id,
                'is_active' => true,
            ]));
        } catch (QueryException $exception) {
            $isDuplicate = ($exception->errorInfo[1] ?? null) === 1062 || str_contains($exception->getMessage(), 'UNIQUE constraint failed');
            if (! $isDuplicate) {
                throw $exception;
            }

            return response()->json(['message' => 'این زمان قبلاً رزرو شده است.'], 409);
        }

        $activityLogger->log('reservation.created', $reservation, userId: $user->id);

        return response()->json(['data' => new ReservationResource($reservation->load(['slot.hall', 'sport']))], 201);
    }

    /** لغو رزرو متعلق به کاربر فعال. */
    public function cancel(ReservationIdentityRequest $request, Reservation $reservation, ActivityLogger $activityLogger): JsonResponse
    {
        $user = $this->resolveStudent($request);
        abort_unless($reservation->user_id === $user->id, 404);
        abort_if(! $reservation->is_active, 409, 'این رزرو قبلاً لغو شده است.');

        $reservation->update(['is_active' => null, 'cancelled_at' => now(self::TIMEZONE)]);
        $activityLogger->log('reservation.cancelled', $reservation, userId: $user->id);

        return response()->json(['data' => new ReservationResource($reservation->load(['slot.hall', 'sport']))]);
    }

    private function resolveStudent(ReservationIdentityRequest $request): User
    {
        return User::query()
            ->where('national_id', $request->validated('national_id'))
            ->where('student_number', $request->validated('student_number'))
            ->where('role', 'student')
            ->where('status', 'active')
            ->firstOrFail();
    }

    private function reservationWindowDays(): int
    {
        return max(1, (int) (Setting::query()->where('key', 'reservation_window_days')->value('value') ?? 7));
    }

    private function maximumActiveReservations(): int
    {
        return max(0, (int) (Setting::query()->where('key', 'reservation_max_active_per_user')->value('value') ?? 2));
    }
}
