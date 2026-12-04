<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\GuestRequestStoreRequest;
use App\Http\Resources\Api\GuestRequestResource;
use App\Models\GuestRequest;
use App\Models\User;
use App\Services\ActivityLogger;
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

        return GuestRequestResource::collection(
            GuestRequest::where('host_user_id', $request->user()->id)
                ->with(['assignment.dormitory', 'attachments'])->latest()->paginate(15),
        );
    }

    /** ثبت درخواست میهمانی بدون نیاز به ورود. */
    public function store(GuestRequestStoreRequest $request, ActivityLogger $activityLogger): JsonResponse
    {
        $hostUserId = User::where('student_number', $request->validated('host_student_number'))->value('id');
        $guestRequest = GuestRequest::create([
            ...$request->safe()->except(['captcha_key', 'captcha_answer']),
            'host_user_id' => $hostUserId,
            'ip_address' => $request->ip(),
            'status' => 'pending',
        ]);

        $activityLogger->log('guest_request.created', $guestRequest, [], $hostUserId);

        return response()->json(['data' => new GuestRequestResource($guestRequest)], 201);
    }
}
