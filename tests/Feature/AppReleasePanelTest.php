<?php

namespace Tests\Feature;

use App\Filament\Resources\AppReleases\AppReleaseResource;
use App\Filament\Resources\AppReleases\Pages\ManageAppReleases;
use App\Models\ActivityLog;
use App\Models\AppRelease;
use App\Models\User;
use App\Services\ApkInspector;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;
use ZipArchive;

class AppReleasePanelTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
    }

    public function test_admin_uploads_an_apk_and_server_computes_size_and_hash(): void
    {
        $admin = $this->admin();
        $bytes = $this->apkBytes();

        $this->actingAs($admin);

        Livewire::test(ManageAppReleases::class)
            ->callAction('create', data: [
                'apk' => UploadedFile::fake()->createWithContent('campus.apk', $bytes),
                'version_name' => '2.5.0',
                'version_code' => 25,
                'release_notes' => 'تغییرات نسخهٔ تازه',
                'is_mandatory' => false,
                'is_active' => true,
            ])
            ->assertHasNoFormErrors();

        $release = AppRelease::query()->sole();

        $this->assertSame(25, $release->version_code);
        $this->assertSame('2.5.0', $release->version_name);
        $this->assertSame(strlen($bytes), $release->apk_size);
        $this->assertSame(hash('sha256', $bytes), $release->sha256);
        $this->assertSame($admin->id, $release->uploaded_by);
        $this->assertStringStartsWith('apk/', $release->apk_path);
        Storage::disk('local')->assertExists($release->apk_path);
        $this->assertSame($bytes, Storage::disk('local')->get($release->apk_path));

        $log = ActivityLog::query()->where('action', 'app_release.uploaded')->sole();

        $this->assertSame($admin->id, $log->user_id);
        $this->assertSame($release->id, $log->subject_id);
        $this->assertSame(25, $log->properties['version_code']);
        $this->assertSame($release->sha256, $log->properties['sha256']);
        $this->assertSame($release->apk_size, $log->properties['apk_size']);
    }

    public function test_uploading_an_apk_prefills_the_version_fields_from_its_manifest(): void
    {
        $this->mock(ApkInspector::class)
            ->shouldReceive('inspect')
            ->andReturn(['version_code' => 5, 'version_name' => '1.0.4', 'package' => 'ir.arad.student']);

        $this->actingAs($this->admin());

        Livewire::test(ManageAppReleases::class)
            ->mountAction('create')
            ->fillForm([
                'apk' => UploadedFile::fake()->createWithContent('arad.apk', $this->apkBytes()),
            ])
            ->assertActionDataSet([
                'version_name' => '1.0.4',
                'version_code' => 5,
            ]);
    }

    public function test_admin_can_store_an_optional_external_download_url(): void
    {
        $this->actingAs($this->admin());

        Livewire::test(ManageAppReleases::class)
            ->callAction('create', data: [
                'apk' => UploadedFile::fake()->createWithContent('campus.apk', $this->apkBytes()),
                'version_name' => '2.5.0',
                'version_code' => 25,
                'release_notes' => 'تغییرات نسخهٔ تازه',
                'external_download_url' => 'https://cafebazaar.ir/app/ir.arad.student',
                'is_mandatory' => false,
                'is_active' => true,
            ])
            ->assertHasNoFormErrors();

        $this->assertSame(
            'https://cafebazaar.ir/app/ir.arad.student',
            AppRelease::query()->sole()->external_download_url,
        );
    }

    public function test_external_download_url_must_be_https(): void
    {
        $this->actingAs($this->admin());

        Livewire::test(ManageAppReleases::class)
            ->callAction('create', data: [
                'apk' => UploadedFile::fake()->createWithContent('campus.apk', $this->apkBytes()),
                'version_name' => '2.5.0',
                'version_code' => 25,
                'external_download_url' => 'http://example.test/app.apk',
                'is_mandatory' => false,
                'is_active' => true,
            ])
            ->assertHasFormErrors(['external_download_url']);

        $this->assertDatabaseCount('app_releases', 0);
    }

    public function test_non_apk_content_is_rejected_and_nothing_is_stored(): void
    {
        $this->actingAs($this->admin());

        Livewire::test(ManageAppReleases::class)
            ->callAction('create', data: [
                'apk' => UploadedFile::fake()->createWithContent('fake.apk', 'این فایل APK نیست.'),
                'version_name' => '2.5.0',
                'version_code' => 25,
                'is_mandatory' => false,
                'is_active' => true,
            ])
            ->assertHasFormErrors(['apk']);

        $this->assertDatabaseCount('app_releases', 0);
        $this->assertSame([], Storage::disk('local')->allFiles());
    }

    public function test_duplicate_version_code_is_rejected(): void
    {
        $this->actingAs($this->admin());
        AppRelease::factory()->create(['version_code' => 10, 'is_active' => true]);

        Livewire::test(ManageAppReleases::class)
            ->callAction('create', data: [
                'apk' => UploadedFile::fake()->createWithContent('campus.apk', $this->apkBytes()),
                'version_name' => '2.6.0',
                'version_code' => 10,
                'is_mandatory' => false,
                'is_active' => true,
            ])
            ->assertHasFormErrors(['version_code']);

        $this->assertDatabaseCount('app_releases', 1);
    }

    public function test_version_code_must_be_greater_than_the_latest_active_release(): void
    {
        $this->actingAs($this->admin());
        AppRelease::factory()->create(['version_code' => 10, 'is_active' => true]);

        Livewire::test(ManageAppReleases::class)
            ->callAction('create', data: [
                'apk' => UploadedFile::fake()->createWithContent('campus.apk', $this->apkBytes()),
                'version_name' => '2.8.0',
                'version_code' => 9,
                'is_mandatory' => false,
                'is_active' => true,
            ])
            ->assertHasFormErrors(['version_code']);

        $this->assertDatabaseCount('app_releases', 1);
    }

    public function test_apk_from_another_package_is_rejected(): void
    {
        config(['app_releases.package_name' => 'ir.arad.student']);

        $this->mock(ApkInspector::class)
            ->shouldReceive('inspect')
            ->atLeast()->once()
            ->andReturn(['version_code' => 1039, 'package' => 'ir.mservices.market']);

        $this->actingAs($this->admin());

        Livewire::test(ManageAppReleases::class)
            ->callAction('create', data: [
                'apk' => UploadedFile::fake()->createWithContent('campus.apk', $this->apkBytes()),
                'version_name' => '1.0.1',
                'version_code' => 1039,
                'is_mandatory' => false,
                'is_active' => true,
            ])
            ->assertHasErrors(['apk']);

        $this->assertDatabaseCount('app_releases', 0);
        $this->assertSame([], Storage::disk('local')->allFiles());
    }

    public function test_apk_version_code_must_match_the_submitted_version_code(): void
    {
        $this->mock(ApkInspector::class)
            ->shouldReceive('inspect')
            ->atLeast()->once()
            ->andReturn(['version_code' => 1039, 'package' => 'ir.arad.student']);

        $this->actingAs($this->admin());

        Livewire::test(ManageAppReleases::class)
            ->callAction('create', data: [
                'apk' => UploadedFile::fake()->createWithContent('campus.apk', $this->apkBytes()),
                'version_name' => '1.0.1',
                'version_code' => 2,
                'is_mandatory' => false,
                'is_active' => true,
            ])
            ->assertHasErrors(['version_code']);

        $this->assertDatabaseCount('app_releases', 0);
        $this->assertSame([], Storage::disk('local')->allFiles());
    }

    public function test_admin_can_deactivate_a_release_and_the_change_is_logged(): void
    {
        $admin = $this->admin();
        $release = $this->createRelease(11);

        $this->actingAs($admin);

        Livewire::test(ManageAppReleases::class)
            ->callTableAction('edit', $release, data: [
                'release_notes' => 'به دلیل مشکل در نسخه غیرفعال شد.',
                'external_download_url' => 'https://example.test/app.apk',
                'is_mandatory' => true,
                'is_active' => false,
            ])
            ->assertHasNoFormErrors();

        $release->refresh();

        $this->assertFalse($release->is_active);
        $this->assertTrue($release->is_mandatory);
        $this->assertSame('https://example.test/app.apk', $release->external_download_url);
        $this->assertSame('به دلیل مشکل در نسخه غیرفعال شد.', $release->release_notes);
        $this->assertSame('apk/release-11.apk', $release->apk_path);

        $log = ActivityLog::query()->where('action', 'app_release.status_changed')->sole();

        $this->assertSame($admin->id, $log->user_id);
        $this->assertSame($release->id, $log->subject_id);
        $this->assertSame(['is_active' => false], $log->properties);
    }

    public function test_releases_cannot_be_deleted_from_the_panel(): void
    {
        $admin = $this->admin();
        $release = $this->createRelease(12);

        $this->assertFalse(AppReleaseResource::canDelete($release));
        $this->assertFalse(AppReleaseResource::canDeleteAny());

        $this->actingAs($admin)
            ->get('/admin/app-releases')
            ->assertOk()
            ->assertSee('بارگذاری نسخهٔ تازه')
            ->assertSee('2.12.0')
            ->assertSee('فعال');
    }

    private function admin(): User
    {
        return User::factory()->admin()->create();
    }

    private function createRelease(int $versionCode): AppRelease
    {
        $bytes = $this->apkBytes();
        $path = 'apk/release-'.$versionCode.'.apk';
        Storage::disk('local')->put($path, $bytes);

        return AppRelease::create([
            'version_name' => '2.'.$versionCode.'.0',
            'version_code' => $versionCode,
            'apk_path' => $path,
            'apk_size' => strlen($bytes),
            'sha256' => hash('sha256', $bytes),
            'release_notes' => null,
            'is_mandatory' => false,
            'is_active' => true,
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
