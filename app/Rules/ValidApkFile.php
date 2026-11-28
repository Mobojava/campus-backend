<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;

class ValidApkFile implements ValidationRule
{
    private const MIME_TYPES = [
        'application/vnd.android.package-archive',
        'application/zip',
        'application/x-zip-compressed',
        'application/octet-stream',
    ];

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! $value instanceof TemporaryUploadedFile) {
            $fail('فایل بارگذاری‌شده معتبر نیست.');

            return;
        }

        if (strtolower($value->getClientOriginalExtension()) !== 'apk') {
            $fail('فقط فایل با پسوند apk مجاز است.');

            return;
        }

        $maxBytes = (int) config('app_releases.max_size_mb', 150) * 1024 * 1024;
        $size = (int) $value->getSize();

        if ($size <= 0 || $size > $maxBytes) {
            $fail('حجم فایل APK باید حداکثر '.config('app_releases.max_size_mb', 150).' مگابایت باشد.');

            return;
        }

        $path = $value->getRealPath();

        if ($path === false || ! is_readable($path)) {
            $fail('فایل بارگذاری‌شده قابل خواندن نیست.');

            return;
        }

        $mime = mime_content_type($path) ?: '';

        if (! in_array($mime, self::MIME_TYPES, true)) {
            $fail('نوع فایل باید APK باشد.');

            return;
        }

        $handle = @fopen($path, 'rb');

        if ($handle === false) {
            $fail('فایل بارگذاری‌شده قابل خواندن نیست.');

            return;
        }

        $magic = fread($handle, 2);
        fclose($handle);

        if ($magic !== 'PK') {
            $fail('محتوای فایل با فرمت APK هم‌خوانی ندارد.');
        }
    }
}
