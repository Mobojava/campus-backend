<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AppRelease;
use App\Models\AppUpdate;
use Dedoc\Scramble\Attributes\Group;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

#[Group('نسخهٔ برنامه', weight: 6)]
class AppVersionController extends Controller
{
    /**
     * آخرین انتشار را با نسخهٔ نصب‌شده مقایسه می‌کند.
     *
     * current_version نسخهٔ نصب‌شدهٔ برنامه است و قالب آن مانند 2.4.0 است. update_available وجود نسخهٔ تازه‌تر را نشان می‌دهد. update_required برای انتشارهای اجباری از لحظهٔ ثبت فوراً درست می‌شود؛ انتشار اختیاری پس از 72 ساعت از published_at اجباری می‌شود. description توضیحات انتشار و app_download_url نشانی دریافت فایل است. کلیدهای latest_version_code، latest_version_name، min_required_version_code، release_notes، apk_size، apk_sha256، download_url و is_mandatory از آخرین نسخهٔ APK فعال پر می‌شوند و در صورت نبود نسخهٔ فعال null هستند.
     */
    public function __invoke(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'current_version' => ['nullable', 'string', 'regex:/\A\d+\.\d+\.\d+(?:[-+][0-9A-Za-z.-]+)?\z/'],
        ]);

        $latestUpdate = AppUpdate::query()
            ->orderByDesc('published_at')
            ->orderByDesc('id')
            ->first();
        $latestVersion = $latestUpdate?->version ?? '1.0.0';
        $currentVersion = $validated['current_version'] ?? null;
        $updateAvailable = $currentVersion !== null && version_compare($currentVersion, $latestVersion, '<');
        $mandatoryAt = $latestUpdate?->published_at->copy()->addDays(3);
        $releaseIsMandatory = $latestUpdate !== null
            && ($latestUpdate->is_mandatory || now()->greaterThanOrEqualTo($mandatoryAt));
        $updateRequired = $updateAvailable && $releaseIsMandatory;
        $legacyMinimumVersion = $releaseIsMandatory ? $latestVersion : null;

        $latestRelease = AppRelease::latestActive();
        $requiredRelease = AppRelease::latestMandatoryActive();

        return response()->json([
            'data' => [
                'current_version' => $currentVersion,
                'app_latest_version' => $latestVersion,
                'app_min_version' => $legacyMinimumVersion,
                'update_available' => $updateAvailable,
                'update_required' => $updateRequired,
                'description' => $latestUpdate?->description,
                'published_at' => $latestUpdate?->published_at?->toIso8601String(),
                'mandatory_at' => $mandatoryAt?->toIso8601String(),
                'app_download_url' => $latestUpdate?->download_url ?? '',
                'latest_version_code' => $latestRelease?->version_code,
                'latest_version_name' => $latestRelease?->version_name,
                'min_required_version_code' => $latestRelease === null ? null : ($requiredRelease?->version_code ?? 0),
                'release_notes' => $latestRelease?->release_notes,
                'apk_size' => $latestRelease?->apk_size,
                'apk_sha256' => $latestRelease?->sha256,
                'download_url' => $latestRelease?->downloadUrl(),
                'is_mandatory' => $latestRelease?->is_mandatory,
            ],
        ]);
    }
}
