<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\NotificationIndexRequest;
use App\Http\Resources\Api\NotificationResource;
use App\Models\Notification;
use Dedoc\Scramble\Attributes\Group;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

#[Group(
    name: 'اعلان‌ها',
    description: 'اعلان‌های درون‌برنامه‌ای کاربر واردشده. هر کاربر فقط اعلان‌های خودش را می‌بیند و اعلان کاربر دیگر 404 برمی‌گرداند. این مسیرها با توکن Bearer و حساب فعال در دسترس‌اند.',
    weight: 4,
)]
class NotificationController extends Controller
{
    /** فهرست اعلان‌های کاربر از جدید به قدیم؛ با after_id فقط اعلان‌های تازه‌تر برگردانده می‌شوند. */
    public function index(NotificationIndexRequest $request): JsonResponse
    {
        $user = $request->user();
        $afterId = $request->validated('after_id');
        $limit = (int) ($request->validated('limit') ?? 20);

        $query = $user->notifications()->withinRetention()->orderByDesc('id');

        if ($afterId !== null) {
            $query->where('id', '>', $afterId);
        }

        $notifications = $query->limit($limit)->get();
        $latestId = $user->notifications()->withinRetention()->max('id');

        return response()->json([
            'items' => NotificationResource::collection($notifications),
            'unread_count' => $user->notifications()->withinRetention()->unread()->count(),
            'latest_id' => $latestId === null ? null : (int) $latestId,
        ]);
    }

    /** شمار اعلان‌های خوانده‌نشدهٔ کاربر. */
    public function unreadCount(Request $request): JsonResponse
    {
        return response()->json([
            'unread_count' => $request->user()->notifications()->withinRetention()->unread()->count(),
        ]);
    }

    /** علامت‌گذاری یک اعلان به‌عنوان خوانده‌شده؛ اعلان کاربر دیگر 404 برمی‌گرداند. */
    public function markRead(Request $request, Notification $notification): JsonResponse
    {
        Gate::authorize('markAsRead', $notification);

        if ($notification->read_at === null) {
            $notification->forceFill(['read_at' => now()])->save();
        }

        return response()->json([
            'message' => 'اعلان خوانده‌شده علامت‌گذاری شد.',
            'data' => new NotificationResource($notification),
            'unread_count' => $request->user()->notifications()->withinRetention()->unread()->count(),
        ]);
    }

    /** علامت‌گذاری همهٔ اعلان‌های خوانده‌نشدهٔ کاربر به‌عنوان خوانده‌شده. */
    public function markAllRead(Request $request): JsonResponse
    {
        $updated = $request->user()->notifications()->withinRetention()->unread()->update(['read_at' => now()]);

        return response()->json([
            'message' => 'همهٔ اعلان‌ها خوانده‌شده علامت‌گذاری شدند.',
            'updated_count' => $updated,
        ]);
    }
}
