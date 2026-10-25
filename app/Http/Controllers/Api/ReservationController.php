<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\ReservationStoreRequest;
use App\Http\Resources\Api\ReservationResource;
use App\Models\HallSlot;
use App\Models\Reservation;
use App\Models\Sport;
use App\Services\ActivityLogger;
use Dedoc\Scramble\Attributes\Group;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

#[Group('سالن و رزرو', weight: 4)]
class ReservationController extends Controller
{
    /** فهرست رزروهای کاربر جاری. */
    public function index(Request $request): AnonymousResourceCollection
    {
        return ReservationResource::collection(
            $request->user()->reservations()->with(['slot.hall', 'sport'])->latest('reserve_date')->paginate(15),
        );
    }

    /** ثبت رزرو تازه برای یک سانس فعال در تاریخ میلادی انتخاب‌شده. */
    public function store(ReservationStoreRequest $request, ActivityLogger $activityLogger): JsonResponse
    {
        $slot = HallSlot::with(['hall', 'hall.sports'])->findOrFail($request->integer('hall_slot_id'));
        abort_unless($slot->is_active && $slot->hall->is_active, 422, 'این سالن یا سانس غیرفعال است.');

        $sportId = $request->validated('sport_id');
        if ($sportId && ! $slot->hall->sports->contains(fn (Sport $sport): bool => $sport->id === (int) $sportId && $sport->is_active)) {
            return response()->json(['message' => 'این ورزش برای سالن انتخاب‌شده مجاز نیست.'], 422);
        }

        $reserveDate = Carbon::createFromFormat('Y-m-d', $request->validated('reserve_date'));
        if (($reserveDate->isoWeekday() + 1) % 7 !== $slot->weekday) {
            return response()->json(['message' => 'این سانس در روز انتخاب‌شده برگزار نمی‌شود.'], 422);
        }

        try {
            $reservation = DB::transaction(fn (): Reservation => Reservation::create([
                ...$request->safe()->except('hall_slot_id', 'reserve_date', 'sport_id', 'team_size', 'note'),
                'hall_slot_id' => $slot->id,
                'reserve_date' => $reserveDate->toDateString(),
                'sport_id' => $sportId,
                'team_size' => $request->validated('team_size'),
                'note' => $request->validated('note'),
                'user_id' => $request->user()->id,
                'is_active' => true,
            ]));
        } catch (QueryException $exception) {
            $isDuplicate = ($exception->errorInfo[1] ?? null) === 1062 || str_contains($exception->getMessage(), 'UNIQUE constraint failed');
            if (! $isDuplicate) {
                throw $exception;
            }

            return response()->json(['message' => 'این سانس قبلاً رزرو شده است.'], 409);
        }

        $activityLogger->log('reservation.created', $reservation);

        return response()->json(['data' => new ReservationResource($reservation->load(['slot.hall', 'sport']))], 201);
    }

    /** لغو رزرو فعال متعلق به کاربر جاری. */
    public function cancel(Request $request, Reservation $reservation, ActivityLogger $activityLogger): JsonResponse
    {
        abort_unless($reservation->user_id === $request->user()->id, 404);
        abort_if(! $reservation->is_active, 409, 'این رزرو قبلاً لغو شده است.');

        $reservation->update(['is_active' => null, 'cancelled_at' => now()]);
        $activityLogger->log('reservation.cancelled', $reservation);

        return response()->json(['data' => new ReservationResource($reservation->load(['slot.hall', 'sport']))]);
    }
}
