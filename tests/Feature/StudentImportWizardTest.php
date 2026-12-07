<?php

namespace Tests\Feature;

use App\Filament\Resources\Settings\SettingResource;
use App\Filament\Resources\Users\Pages\ManageUsers;
use App\Filament\Resources\Users\Pages\StudentImport;
use App\Filament\Resources\Users\UserResource;
use App\Models\ActivityLog;
use App\Models\User;
use App\Support\StudentImportPatterns;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class StudentImportWizardTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
    }

    public function test_the_import_page_and_sample_file_are_only_available_to_active_admins_with_create_permission(): void
    {
        $this->get(UserResource::getUrl('import'))->assertRedirect();

        $student = User::factory()->create();
        $this->actingAs($student)->get(UserResource::getUrl('import'))->assertForbidden();
        $this->get(route('student.import.sample'))->assertForbidden();

        $inactive = User::factory()->admin()->create(['status' => 'disabled']);
        $this->actingAs($inactive)->get(UserResource::getUrl('import'))->assertForbidden();

        $limited = $this->limitedUsersAdmin();
        $this->actingAs($limited)->get(UserResource::getUrl('import'))->assertForbidden();
        $this->get(route('student.import.sample'))->assertForbidden();

        $admin = User::factory()->admin()->create();
        $this->actingAs($admin)->get(UserResource::getUrl('import'))->assertOk()->assertSee('ایمپورت دانشجویان از اکسل');
        $this->get(route('student.import.sample'))->assertOk()->assertDownload('student-import-sample.xlsx');
    }

    public function test_sample_download_link_is_not_handled_by_spa_navigation(): void
    {
        $admin = User::factory()->admin()->create();
        $sampleUrl = route('student.import.sample');

        $html = $this->actingAs($admin)->get(UserResource::getUrl('import'))->assertOk()->getContent();

        preg_match('/<a[^>]*href="'.preg_quote($sampleUrl, '/').'"[^>]*>/', $html, $match);

        $this->assertNotEmpty($match, 'لینک دانلود فایل نمونه در صفحه پیدا نشد.');
        $this->assertStringNotContainsString('wire:navigate', $match[0]);
        $this->assertStringNotContainsString('Alpine.navigate', $match[0]);
    }

    public function test_the_students_page_shows_the_import_action_only_to_authorized_admins(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin);
        Livewire::test(ManageUsers::class)->assertActionVisible('importStudents');

        $limited = $this->limitedUsersAdmin();
        $this->actingAs($limited);
        Livewire::test(ManageUsers::class)->assertActionHidden('importStudents');
    }

    public function test_private_downloads_require_a_signature_and_create_permission(): void
    {
        $admin = User::factory()->admin()->create();
        Storage::disk('local')->put('student-imports/output/11111111-1111-1111-1111-111111111111-rejected.csv', 'fake');

        $url = URL::temporarySignedRoute('student.import.download', now()->addHour(), [
            'type' => 'rejected',
            'file' => '11111111-1111-1111-1111-111111111111-rejected.csv',
        ]);

        $this->actingAs($admin)->get($url)->assertOk();

        $unsigned = route('student.import.download', [
            'type' => 'rejected',
            'file' => '11111111-1111-1111-1111-111111111111-rejected.csv',
        ]);
        $this->actingAs($admin)->get($unsigned)->assertForbidden();

        $student = User::factory()->create();
        $this->actingAs($student)->get($url)->assertForbidden();
    }

    public function test_the_wizard_runs_a_dry_run_and_imports_the_messy_fixture(): void
    {
        $admin = User::factory()->admin()->create();

        $component = Livewire::actingAs($admin)
            ->test(StudentImport::class)
            ->assertSet('step', 1)
            ->set('file', UploadedFile::fake()->createWithContent(
                'students_messy.xlsx',
                (string) file_get_contents(database_path('fixtures/students_messy.xlsx')),
            ))
            ->assertHasNoErrors()
            ->set('selectedSheet', 'دانشجویان')
            ->set('headerRow', '3')
            ->call('continueFromFile')
            ->assertHasNoErrors()
            ->assertSet('step', 2)
            ->set('courseTypeMode', 'column')
            ->assertSet('fullNameInOneColumn', true)
            ->assertSet('mapping.full_name', 'نام و نام خانوادگی')
            ->assertSet('mapping.national_id', 'کد ملی')
            ->assertDontSee('1234567891');

        $component
            ->set('patternName', 'الگوی تست')
            ->call('savePattern')
            ->assertHasNoErrors()
            ->set('mapping.full_name', '')
            ->set('mapping.student_number', '')
            ->set('mapping.national_id', '')
            ->set('selectedPattern', 'الگوی تست')
            ->call('applyPattern')
            ->assertSet('mapping.full_name', 'نام و نام خانوادگی')
            ->assertSet('mapping.student_number', 'شماره دانشجویی')
            ->assertSet('mapping.national_id', 'کد ملی');

        $this->assertArrayHasKey('الگوی تست', StudentImportPatterns::all());

        $component
            ->call('continueFromMapping')
            ->assertHasNoErrors()
            ->assertSet('step', 3)
            ->assertSee('آقا')
            ->assertSee('نامشخص')
            ->call('continueFromValues')
            ->assertHasNoErrors()
            ->assertSet('step', 4)
            ->assertSet('preview.total', 8)
            ->assertSet('preview.new', 5)
            ->assertSet('preview.error', 3)
            ->assertDontSee('1234567891');

        $this->assertSame(1, User::query()->count());
        $this->assertSame(0, ActivityLog::query()->count());

        $component->set('skipRejected', true)->call('startImport')->assertSet('step', 5);

        $this->assertSame(6, User::query()->count());
        $this->assertDatabaseHas('users', [
            'student_number' => '40123456',
            'first_name' => 'علی',
            'last_name' => 'یکری',
            'national_id' => '1234567891',
            'course_type' => 'daily',
        ]);
        $this->assertDatabaseHas('users', [
            'student_number' => '40123457',
            'national_id' => '0123456789',
            'course_type' => 'evening',
        ]);
        $this->assertDatabaseHas('activity_logs', [
            'action' => 'student.import',
            'user_id' => $admin->id,
        ]);

        $log = ActivityLog::query()->where('action', 'student.import')->sole();
        $this->assertSame(5, $log->properties['new_count']);
        $this->assertSame(3, $log->properties['error_count']);
        $this->assertStringNotContainsString('1234567891', json_encode($log->properties));

        $this->assertFalse(SettingResource::getEloquentQuery()->where('key', 'student_import_patterns')->exists());
    }

    public function test_import_defaults_students_to_evening_when_the_file_has_no_course_type_column(): void
    {
        $admin = User::factory()->admin()->create();

        Livewire::actingAs($admin)
            ->test(StudentImport::class)
            ->assertSet('courseTypeMode', 'evening')
            ->set('file', UploadedFile::fake()->createWithContent(
                'students_missing_columns.csv',
                (string) file_get_contents(database_path('fixtures/students_missing_columns.csv')),
            ))
            ->assertHasNoErrors()
            ->set('genderMode', 'male')
            ->call('continueFromFile')
            ->assertHasNoErrors()
            ->assertSet('step', 2)
            ->call('continueFromMapping')
            ->assertHasNoErrors()
            ->assertSet('step', 3)
            ->call('continueFromValues')
            ->assertHasNoErrors()
            ->assertSet('step', 4)
            ->call('startImport')
            ->assertSet('step', 5);

        $this->assertDatabaseHas('users', [
            'student_number' => '40123470',
            'course_type' => 'evening',
        ]);
        $this->assertDatabaseHas('users', [
            'student_number' => '40123471',
            'course_type' => 'evening',
        ]);
    }

    public function test_cancelling_removes_the_temporary_source_file_and_leaves_no_accounts(): void
    {
        $admin = User::factory()->admin()->create();

        $component = Livewire::actingAs($admin)
            ->test(StudentImport::class)
            ->set('file', UploadedFile::fake()->createWithContent(
                'students_messy.xlsx',
                (string) file_get_contents(database_path('fixtures/students_messy.xlsx')),
            ))
            ->set('selectedSheet', 'دانشجویان')
            ->set('headerRow', '3')
            ->call('continueFromFile')
            ->assertSet('step', 2);

        $storedPath = $component->get('storedPath');

        Storage::disk('local')->assertExists($storedPath);

        $component->call('cancelImport');

        Storage::disk('local')->assertMissing($storedPath);
        $this->assertSame(1, User::query()->count());
        $this->assertSame(0, ActivityLog::query()->count());
    }

    private function limitedUsersAdmin(): User
    {
        $role = Role::create(['name' => 'limited_import_test', 'guard_name' => 'web']);
        $role->syncPermissions(['users.view']);

        $user = User::factory()->create(['role' => 'admin', 'status' => 'active']);
        $user->assignRole($role);

        return $user;
    }
}
