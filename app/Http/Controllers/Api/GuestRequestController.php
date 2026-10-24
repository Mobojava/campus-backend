<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\GuestRequestStoreRequest;
use App\Http\Resources\Api\GuestRequestResource;
use App\Models\GuestRequest;
use App\Models\User;
use App\Services\ActivityLogger;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class GuestRequestController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        return GuestRequestResource::collection(
            GuestRequest::where('host_user_id', $request->user()->id)
                ->with(['assignment.dormitory', 'attachments'])->latest()->paginate(15),
        );
    }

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
