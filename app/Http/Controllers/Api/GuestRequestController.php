<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\GuestRequestStatusRequest;
use App\Http\Requests\Api\GuestRequestStoreRequest;
use App\Http\Resources\Api\GuestRequestResource;
use App\Http\Resources\Api\GuestRequestStatusResource;
use App\Models\Dormitory;
use App\Models\GuestRequest;
use App\Models\User;
use App\Services\ActivityLogger;
use App\Services\GuestAvailabilityService;
use Dedoc\Scramble\Attributes\Group;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

#[Group('درخواست میهمانی', weight: 5)]
class GuestRequestController extends Controller
{
    /** فهرست درخواست‌های میهمانی ثبت‌شده به نام میزبان جاری. */
    public function index(Request $request): AnonymousResourceCollection
    {
        if (! $request->user()->samadLinked()) {
            throw new HttpResponseException(response()->json([
                'message' => 'این بخش فقط برای ورود از طریق سماد فعال است.',
                'code' => 'samad_required',
            ], 403));
        }

        $userId = $request->user()->id;

        return GuestRequestResource::collection(
            GuestRequest::query()
                ->where('host_user_id', $userId)
                ->orWhere('guest_user_id', $userId)
                ->with(['assignment.dormitory', 'attachments'])
                ->latest()
                ->paginate(15),
        );
    }

    /** ثبت درخواست میهمانی بدون نیاز به ورود. */
    /** بررسی وضعیت درخواست‌های میهمانی با کدملی میهمان؛ پاسخ فقط شامل شناسه، تاریخ ورود، تعداد شب و وضعیت است. */
    /** بررسی درخواست‌های میهمانی با کدملی؛ شامل وضعیت، یادداشت مدیر و تصاویر تخصیص. */
    public function status(GuestRequestStatusRequest $request): JsonResponse
    {
        $guestRequests = GuestRequest::query()
            ->where('guest_national_id', $request->validated('national_id'))
            ->with(['assignment.attachments'])
            ->latest()
            ->get();

        return GuestRequestStatusResource::collection($guestRequests)->response();
    }

    public function store(GuestRequestStoreRequest $request, ActivityLogger $activityLogger, GuestAvailabilityService $availability): JsonResponse
    {
        $validated = $request->validated();
        $hostUserId = User::where('student_number', $validated['host_student_number'])->value('id');
        $guestUserId = User::where('national_id', $validated['guest_national_id'])->value('id');
        $dormitory = isset($validated['dormitory_id']) ? Dormitory::find($validated['dormitory_id']) : null;

        $guestRequest = $availability->createRequest([
            ...$validated,
            'host_user_id' => $hostUserId,
            'guest_user_id' => $guestUserId,
            'ip_address' => $request->ip(),
        ], $dormitory);

        $activityLogger->log('guest_request.created', $guestRequest, [], $hostUserId);

        return response()->json(['data' => new GuestRequestResource($guestRequest)], 201);
    }
}
