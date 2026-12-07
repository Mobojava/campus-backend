<?php

namespace App\Services;

use App\Models\AppRelease;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Throwable;
use ZipArchive;

class AppReleaseService
{
    public function __construct(
        private readonly ApkInspector $inspector,
        private readonly ActivityLogger $logger,
    ) {}

    public function resolveStoredPath(mixed $state): string
    {
        if (is_array($state)) {
            $state = reset($state) ?: null;
        }

        $diskName = (string) config('app_releases.disk', 'local');
        $directory = trim((string) config('app_releases.directory', 'apk'), '/');

        if ($state instanceof TemporaryUploadedFile) {
            $stored = $state->store($directory, $diskName);

            if (! is_string($stored) || $stored === '') {
                throw ValidationException::withMessages(['apk' => 'ذخیرهٔ فایل APK ناموفق بود.']);
            }

            return $stored;
        }

        if (! is_string($state) || trim($state) === '') {
            throw ValidationException::withMessages(['apk' => 'بارگذاری فایل APK الزامی است.']);
        }

        $path = ltrim($state, '/');

        if ($directory !== '' && ! str_starts_with($path, $directory.'/')) {
            throw ValidationException::withMessages(['apk' => 'مسیر فایل APK معتبر نیست.']);
        }

        if (! Storage::disk($diskName)->exists($path)) {
            throw ValidationException::withMessages(['apk' => 'فایل APK پیدا نشد؛ دوباره بارگذاری کنید.']);
        }

        return $path;
    }

    /**
     * @param  array{version_name: string, version_code: int|string, release_notes?: string|null, external_download_url?: string|null, is_mandatory?: bool, is_active?: bool}  $data
     */
    public function create(array $data, string $path, ?int $uploadedBy): AppRelease
    {
        $disk = Storage::disk((string) config('app_releases.disk', 'local'));

        try {
            $versionCode = (int) $data['version_code'];
            $meta = $this->analyze($disk->path($path), $versionCode);

            $release = AppRelease::create([
                'version_name' => $data['version_name'],
                'version_code' => $versionCode,
                'apk_path' => $path,
                'external_download_url' => $data['external_download_url'] ?? null,
                'apk_size' => $meta['apk_size'],
                'sha256' => $meta['sha256'],
                'release_notes' => $data['release_notes'] ?? null,
                'is_mandatory' => (bool) ($data['is_mandatory'] ?? false),
                'is_active' => (bool) ($data['is_active'] ?? true),
                'uploaded_by' => $uploadedBy ?? auth()->id(),
            ]);
        } catch (Throwable $exception) {
            $disk->delete($path);

            throw $exception;
        }

        $this->logger->log('app_release.uploaded', $release, [
            'version_code' => $release->version_code,
            'version_name' => $release->version_name,
            'apk_size' => $release->apk_size,
            'sha256' => $release->sha256,
            'apk_package' => $meta['package'],
        ]);

        return $release;
    }

    /**
     * @param  array{release_notes?: string|null, external_download_url?: string|null, is_mandatory?: bool, is_active?: bool}  $data
     */
    public function update(AppRelease $release, array $data): AppRelease
    {
        $previousActive = $release->is_active;
        $release->update($data);

        if ($previousActive !== $release->is_active) {
            $this->logger->log('app_release.status_changed', $release, [
                'is_active' => $release->is_active,
            ]);

            return $release;
        }

        $this->logger->log('app_release.updated', $release, [
            'is_mandatory' => $release->is_mandatory,
        ]);

        return $release;
    }

    /**
     * @return array{apk_size: int, sha256: string, package: string|null}
     */
    private function analyze(string $absolutePath, int $versionCode): array
    {
        if (! is_file($absolutePath) || ! is_readable($absolutePath)) {
            throw ValidationException::withMessages(['apk' => 'فایل ثبت‌شده پیدا نشد؛ دوباره بارگذاری کنید.']);
        }

        $maxBytes = (int) config('app_releases.max_size_mb', 150) * 1024 * 1024;
        $size = (int) filesize($absolutePath);

        if ($size <= 0) {
            throw ValidationException::withMessages(['apk' => 'فایل APK خالی است.']);
        }

        if ($size > $maxBytes) {
            throw ValidationException::withMessages(['apk' => 'حجم فایل APK باید حداکثر '.config('app_releases.max_size_mb', 150).' مگابایت باشد.']);
        }

        $handle = @fopen($absolutePath, 'rb');

        if ($handle === false) {
            throw ValidationException::withMessages(['apk' => 'فایل APK قابل خواندن نیست.']);
        }

        $magic = fread($handle, 2);
        fclose($handle);

        if ($magic !== 'PK') {
            throw ValidationException::withMessages(['apk' => 'محتوای فایل با فرمت APK هم‌خوانی ندارد.']);
        }

        $zip = new ZipArchive;
        $opened = $zip->open($absolutePath);

        if ($opened !== true) {
            throw ValidationException::withMessages(['apk' => 'فایل APK معتبر نیست یا آرشیو آن خراب است.']);
        }

        $hasManifest = $zip->locateName('AndroidManifest.xml') !== false;
        $zip->close();

        if (! $hasManifest) {
            throw ValidationException::withMessages(['apk' => 'فایل APK فاقد AndroidManifest.xml است.']);
        }

        if (AppRelease::query()->where('version_code', $versionCode)->exists()) {
            throw ValidationException::withMessages(['version_code' => 'این شمارهٔ نسخه قبلاً ثبت شده است.']);
        }

        $latestActive = AppRelease::latestActiveVersionCode();

        if ($versionCode <= $latestActive) {
            throw ValidationException::withMessages([
                'version_code' => 'شمارهٔ نسخه باید بزرگ‌تر از آخرین نسخهٔ فعال ('.$latestActive.') باشد.',
            ]);
        }

        $inspection = $this->inspector->inspect($absolutePath);

        if ($inspection['version_code'] !== null && $inspection['version_code'] !== $versionCode) {
            throw ValidationException::withMessages([
                'version_code' => 'شمارهٔ نسخهٔ واردشده با versionCode داخل APK ('.$inspection['version_code'].') یکسان نیست.',
            ]);
        }

        $configuredPackage = config('app_releases.package_name');

        if (filled($configuredPackage) && filled($inspection['package']) && $configuredPackage !== $inspection['package']) {
            throw ValidationException::withMessages([
                'apk' => 'این فایل متعلق به برنامهٔ دیگری است ('.$inspection['package'].')؛ فقط APK آراد با بستهٔ '.$configuredPackage.' قابل بارگذاری است.',
            ]);
        }

        return [
            'apk_size' => $size,
            'sha256' => (string) hash_file('sha256', $absolutePath),
            'package' => $inspection['package'],
        ];
    }
}
