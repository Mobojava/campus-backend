<?php

namespace App\Http\Controllers\Api;

use App\Enums\NotificationChannel;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\NotificationPreferenceUpdateRequest;
use App\Models\NotificationPreference;
use Dedoc\Scramble\Attributes\Group;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

#[Group(
    name: 'اعلان‌ها',
    description: 'تنظیم کانال‌های اعلان درون‌برنامه‌ای. همهٔ کانال‌ها به‌صورت پیش‌فرض خاموش‌اند و فقط اعلان‌های کانال‌های روشن برای کاربر ساخته می‌شوند.',
    weight: 4,
)]
class NotificationPreferenceController extends Controller
{
    /** فهرست کانال‌های اعلان و وضعیت روشن/خاموش آن‌ها برای کاربر جاری. */
    public function index(Request $request): JsonResponse
    {
        $enabled = $request->user()->notificationPreferences()->pluck('enabled', 'channel');

        return response()->json([
            'data' => collect(NotificationChannel::cases())
                ->map(fn (NotificationChannel $channel) => [
                    'channel' => $channel->value,
                    'label' => $channel->label(),
                    'description' => $channel->description(),
                    'enabled' => (bool) ($enabled[$channel->value] ?? false),
                ])
                ->values(),
        ]);
    }

    /** روشن یا خاموش کردن یک یا چند کانال اعلان؛ فقط کانال‌های ارسال‌شده تغییر می‌کنند. */
    public function update(NotificationPreferenceUpdateRequest $request): JsonResponse
    {
        foreach ($request->validated('channels') as $channel => $enabled) {
            NotificationPreference::query()->updateOrCreate(
                ['user_id' => $request->user()->id, 'channel' => $channel],
                ['enabled' => (bool) $enabled],
            );
        }

        return $this->index($request);
    }
}
