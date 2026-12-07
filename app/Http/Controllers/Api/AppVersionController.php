<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AppRelease;
use Dedoc\Scramble\Attributes\Group;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

#[Group('نسخهٔ برنامه', weight: 6)]
class AppVersionController extends Controller
{
    /**
     * آخرین نسخهٔ فعال اپ را با نسخهٔ نصب‌شده مقایسه می‌کند.
     *
     * mلاک اصلی latest_version_code است؛ اگر بزرگ‌تر از versionCode نصب‌شده باشد نسخهٔ تازه وجود دارد و اگر min_required_version_code بزرگ‌تر باشد به‌روزرسانی اجباری است. external_download_url در صورت ثبت، نشانی جایگزین دریافت فایل است و download_url فایل میزبانی‌شده روی همین سرور را می‌دهد. کلیدهای قدیمی app_latest_version، app_min_version، update_available، update_required، description، published_at، mandatory_at و app_download_url فقط برای سازگاری با اپ‌های قدیمی از همان نسخهٔ فعال مشتق می‌شوند و مصرف‌کنندهٔ تازه نباید بر پایهٔ آن‌ها تصمیم بگیرد.
     */
    public function __invoke(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'current_version' => ['nullable', 'string', 'regex:/\A\d+\.\d+\.\d+(?:[-+][0-9A-Za-z.-]+)?\z/'],
        ]);

        $currentVersion = $validated['current_version'] ?? null;

        $latestRelease = AppRelease::latestActive();
        $requiredRelease = AppRelease::latestMandatoryActive();

        $legacyLatestVersion = $latestRelease?->version_name ?? '1.0.0';
        $updateAvailable = $currentVersion !== null && version_compare($currentVersion, $legacyLatestVersion, '<');
        $mandatoryAt = $latestRelease?->created_at?->copy()->addDays(3);
        $releaseIsMandatory = $latestRelease !== null
            && ($latestRelease->is_mandatory || ($mandatoryAt !== null && now()->greaterThanOrEqualTo($mandatoryAt)));
        $updateRequired = $updateAvailable && $releaseIsMandatory;
        $legacyMinimumVersion = $releaseIsMandatory ? $legacyLatestVersion : null;

        return response()->json([
            'data' => [
                'current_version' => $currentVersion,
                'app_latest_version' => $legacyLatestVersion,
                'app_min_version' => $legacyMinimumVersion,
                'update_available' => $updateAvailable,
                'update_required' => $updateRequired,
                'description' => $latestRelease?->release_notes,
                'published_at' => $latestRelease?->created_at?->toIso8601String(),
                'mandatory_at' => $mandatoryAt?->toIso8601String(),
                'app_download_url' => $latestRelease === null
                    ? ''
                    : ($latestRelease->external_download_url ?: $latestRelease->downloadUrl()),
                'latest_version_code' => $latestRelease?->version_code,
                'latest_version_name' => $latestRelease?->version_name,
                'min_required_version_code' => $latestRelease === null ? null : ($requiredRelease?->version_code ?? 0),
                'release_notes' => $latestRelease?->release_notes,
                'apk_size' => $latestRelease?->apk_size,
                'apk_sha256' => $latestRelease?->sha256,
                'download_url' => $latestRelease?->downloadUrl(),
                'external_download_url' => $latestRelease?->external_download_url,
                'is_mandatory' => $latestRelease?->is_mandatory,
            ],
        ]);
    }
}
