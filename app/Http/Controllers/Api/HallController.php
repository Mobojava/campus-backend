<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\HallSlotsRequest;
use App\Http\Resources\Api\HallResource;
use App\Models\Hall;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Carbon;

class HallController extends Controller
{
    public function index(): AnonymousResourceCollection
    {
        return HallResource::collection(Hall::where('is_active', true)->with('sports')->orderBy('name')->paginate(15));
    }

    public function slots(HallSlotsRequest $request, Hall $hall): JsonResponse
    {
        abort_unless($hall->is_active, 404);

        $date = Carbon::createFromFormat('Y-m-d', $request->validated('date'));
        $weekday = ($date->isoWeekday() + 1) % 7;
        $slots = $hall->slots()->where('weekday', $weekday)->where('is_active', true)
            ->with(['reservations' => fn ($query) => $query->whereDate('reserve_date', $date)->where('is_active', true)])
            ->orderBy('start_time')->get();

        return response()->json([
            'date' => $date->toDateString(),
            'weekday' => $weekday,
            'data' => $slots->map(fn ($slot) => [
                'id' => $slot->id,
                'start_time' => $slot->start_time,
                'end_time' => $slot->end_time,
                'is_available' => $slot->reservations->isEmpty(),
            ]),
        ]);
    }
}
