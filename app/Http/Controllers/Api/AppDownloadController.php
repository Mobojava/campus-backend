<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AppRelease;
use Dedoc\Scramble\Attributes\Group;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

#[Group('نسخهٔ برنامه', weight: 6)]
class AppDownloadController extends Controller
{
    /**
     * دریافت فایل APK یک نسخهٔ فعال.
     *
     * فقط نسخهٔ فعال با همان version_code قابل دریافت است؛ نسخهٔ نامعتبر یا غیرفعال 404 می‌گیرد. پاسخ از نوع application/vnd.android.package-archive است و درخواست Range را برای ادامهٔ دانلود پشتیبانی می‌کند. هدر ETag برابر SHA-256 فایل است.
     */
    public function __invoke(int $version_code): BinaryFileResponse
    {
        $release = AppRelease::query()
            ->where('version_code', $version_code)
            ->where('is_active', true)
            ->first();

        abort_if($release === null, 404, 'نسخهٔ فعالی با این شناسه پیدا نشد.');

        $disk = Storage::disk((string) config('app_releases.disk', 'local'));

        abort_unless($disk->exists($release->apk_path), 404, 'فایل این نسخه در سرور موجود نیست.');

        $response = response()->file($disk->path($release->apk_path), [
            'Content-Type' => 'application/vnd.android.package-archive',
            'Content-Disposition' => 'attachment; filename="'.$release->downloadFilename().'"',
            'Accept-Ranges' => 'bytes',
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'public, max-age=3600',
        ]);

        $response->setEtag($release->sha256);

        return $response;
    }
}
