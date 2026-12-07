<?php

namespace Tests\Feature;

use App\Models\AppRelease;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;
use ZipArchive;

class AppReleaseApiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
    }

    public function test_version_endpoint_keeps_legacy_keys_and_adds_release_data(): void
    {
        $this->createRelease(20, mandatory: true);
        $this->createRelease(24, versionName: '2.4.0', externalUrl: 'https://example.test/app.apk');

        $this->getJson('/api/app/version?current_version=2.3.0')
            ->assertOk()
            ->assertJsonPath('data.current_version', '2.3.0')
            ->assertJsonPath('data.app_latest_version', '2.4.0')
            ->assertJsonPath('data.app_min_version', null)
            ->assertJsonPath('data.update_available', true)
            ->assertJsonPath('data.update_required', false)
            ->assertJsonPath('data.description', 'یادداشت نسخهٔ 24')
            ->assertJsonPath('data.app_download_url', 'https://example.test/app.apk')
            ->assertJsonPath('data.latest_version_code', 24)
            ->assertJsonPath('data.latest_version_name', '2.4.0')
            ->assertJsonPath('data.min_required_version_code', 20)
            ->assertJsonPath('data.release_notes', 'یادداشت نسخهٔ 24')
            ->assertJsonPath('data.apk_size', fn (int $size): bool => $size > 0)
            ->assertJsonPath('data.apk_sha256', fn (string $hash): bool => preg_match('/\A[0-9a-f]{64}\z/', $hash) === 1)
            ->assertJsonPath('data.external_download_url', 'https://example.test/app.apk')
            ->assertJsonPath('data.is_mandatory', false)
            ->assertJsonPath('data.download_url', fn (string $url): bool => str_ends_with($url, '/api/app/download/24'));
    }

    public function test_legacy_download_url_falls_back_to_server_download_when_no_external_url_is_set(): void
    {
        $this->createRelease(24, versionName: '2.4.0');

        $this->getJson('/api/app/version?current_version=2.3.0')
            ->assertOk()
            ->assertJsonPath('data.app_download_url', fn (string $url): bool => str_ends_with($url, '/api/app/download/24'))
            ->assertJsonPath('data.external_download_url', null);
    }

    public function test_mandatory_release_derives_legacy_required_keys(): void
    {
        $this->createRelease(24, versionName: '2.4.0', mandatory: true);

        $this->getJson('/api/app/version?current_version=2.3.0')
            ->assertOk()
            ->assertJsonPath('data.update_available', true)
            ->assertJsonPath('data.update_required', true)
            ->assertJsonPath('data.app_min_version', '2.4.0')
            ->assertJsonPath('data.is_mandatory', true);
    }

    public function test_installed_release_reports_no_update(): void
    {
        $this->createRelease(24, versionName: '2.4.0');

        $this->getJson('/api/app/version?current_version=2.4.0')
            ->assertOk()
            ->assertJsonPath('data.update_available', false)
            ->assertJsonPath('data.update_required', false);
    }

    public function test_version_endpoint_returns_null_release_keys_when_no_active_release_exists(): void
    {
        $this->createRelease(9, active: false);

        $this->getJson('/api/app/version')
            ->assertOk()
            ->assertJsonPath('data.app_latest_version', '1.0.0')
            ->assertJsonPath('data.description', null)
            ->assertJsonPath('data.app_download_url', '')
            ->assertJsonPath('data.latest_version_code', null)
            ->assertJsonPath('data.latest_version_name', null)
            ->assertJsonPath('data.min_required_version_code', null)
            ->assertJsonPath('data.release_notes', null)
            ->assertJsonPath('data.apk_size', null)
            ->assertJsonPath('data.apk_sha256', null)
            ->assertJsonPath('data.download_url', null)
            ->assertJsonPath('data.external_download_url', null)
            ->assertJsonPath('data.is_mandatory', null);
    }

    public function test_min_required_version_code_is_zero_without_an_active_mandatory_release(): void
    {
        $this->createRelease(5);

        $this->getJson('/api/app/version')
            ->assertOk()
            ->assertJsonPath('data.latest_version_code', 5)
            ->assertJsonPath('data.min_required_version_code', 0);
    }

    public function test_apk_download_streams_the_file_with_hash_and_size(): void
    {
        $release = $this->createRelease(7);
        $bytes = Storage::disk('local')->get($release->apk_path);

        $this->get('/api/app/download/7')
            ->assertOk()
            ->assertHeader('Content-Type', 'application/vnd.android.package-archive')
            ->assertHeader('Accept-Ranges', 'bytes')
            ->assertHeader('Content-Length', (string) strlen($bytes))
            ->assertHeader('ETag', '"'.$release->sha256.'"')
            ->assertStreamedContent($bytes);
    }

    public function test_apk_download_supports_range_requests(): void
    {
        $release = $this->createRelease(8);
        $bytes = Storage::disk('local')->get($release->apk_path);

        $this->get('/api/app/download/8', ['Range' => 'bytes=0-3'])
            ->assertStatus(206)
            ->assertHeader('Content-Range', 'bytes 0-3/'.strlen($bytes))
            ->assertHeader('Content-Length', '4')
            ->assertStreamedContent(substr($bytes, 0, 4));
    }

    public function test_inactive_or_unknown_release_download_returns_404(): void
    {
        $this->createRelease(10, active: false);

        $this->get('/api/app/download/10')->assertNotFound();
        $this->get('/api/app/download/999')->assertNotFound();
    }

    public function test_download_latest_redirects_to_the_highest_active_release(): void
    {
        $this->createRelease(3);
        $latest = $this->createRelease(7);
        $this->createRelease(12, active: false);

        $this->get('/download/latest')
            ->assertRedirect(route('api.app.download', ['version_code' => $latest->version_code]));
    }

    public function test_download_latest_returns_404_without_active_release(): void
    {
        $this->createRelease(4, active: false);

        $this->get('/download/latest')->assertNotFound();
    }

    private function createRelease(int $versionCode, bool $active = true, bool $mandatory = false, ?string $versionName = null, ?string $externalUrl = null): AppRelease
    {
        $bytes = $this->apkBytes();
        $path = 'apk/release-'.$versionCode.'.apk';
        Storage::disk('local')->put($path, $bytes);

        return AppRelease::create([
            'version_name' => $versionName ?? '2.'.$versionCode.'.0',
            'version_code' => $versionCode,
            'apk_path' => $path,
            'external_download_url' => $externalUrl,
            'apk_size' => strlen($bytes),
            'sha256' => hash('sha256', $bytes),
            'release_notes' => 'یادداشت نسخهٔ '.$versionCode,
            'is_mandatory' => $mandatory,
            'is_active' => $active,
            'uploaded_by' => User::factory()->admin()->create()->id,
        ]);
    }

    private function apkBytes(): string
    {
        $path = tempnam(sys_get_temp_dir(), 'apk_');
        $zip = new ZipArchive;
        $zip->open($path, ZipArchive::CREATE | ZipArchive::OVERWRITE);
        $zip->addFromString('AndroidManifest.xml', '<manifest />');
        $zip->addFromString('classes.dex', 'dex');
        $zip->close();

        $bytes = (string) file_get_contents($path);
        @unlink($path);

        return $bytes;
    }
}
