<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\Setting;
use App\Models\User;
use App\Services\StudentImport\StudentImportService;
use App\Support\StudentImportPatterns;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use RuntimeException;
use Tests\TestCase;

class StudentImportServiceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
    }

    public function test_it_reads_an_xlsx_sheet_after_a_title_and_an_extra_sheet(): void
    {
        $dataset = $this->dataset();

        $this->assertSame([
            'نام و نام خانوادگی',
            'شماره دانشجویی',
            'کد ملی',
            'جنسیت',
            'موبایل',
            'نوع دوره',
        ], $dataset['headers']);
        $this->assertCount(8, $dataset['rows']);
        $this->assertSame(4, $dataset['rows'][0]['number']);
        $this->assertSame('۴۰۱۲۳۴۵۶', $dataset['rows'][0]['values']['شماره دانشجویی']);
        $this->assertContains('راهنما', $this->service()->sheets($this->fixture('students_messy.xlsx'), 'xlsx'));
        $this->assertContains('دانشجویان', $this->service()->sheets($this->fixture('students_messy.xlsx'), 'xlsx'));
    }

    public function test_header_guessing_maps_the_fixture_columns(): void
    {
        $mapping = $this->service()->guessMapping($this->dataset()['headers']);

        $this->assertSame('نام و نام خانوادگی', $mapping['full_name']);
        $this->assertSame('شماره دانشجویی', $mapping['student_number']);
        $this->assertSame('کد ملی', $mapping['national_id']);
        $this->assertSame('جنسیت', $mapping['gender']);
        $this->assertSame('موبایل', $mapping['phone']);
        $this->assertSame('نوع دوره', $mapping['course_type']);
    }

    public function test_dry_run_reports_normalized_rows_without_touching_the_database(): void
    {
        $admin = User::factory()->admin()->create();

        $summary = $this->service()->analyze($this->dataset(), $this->fullNameConfig());

        $this->assertSame(8, $summary['total']);
        $this->assertSame(5, $summary['new']);
        $this->assertSame(0, $summary['updated']);
        $this->assertSame(3, $summary['error']);
        $this->assertSame(1, $summary['duplicates']);
        $this->assertSame(1, $summary['warnings']);
        $this->assertSame(1, $summary['corrected_national_ids']);

        $this->assertSame(1, User::query()->count());
        $this->assertSame(0, ActivityLog::query()->count());
        $this->assertSame([], Storage::disk('local')->allFiles('student-imports'));
        $this->assertSame($admin->id, User::query()->sole()->id);

        $preview = collect($summary['preview'])->keyBy('row');

        $this->assertSame('علی یکری', $preview[4]['name']);
        $this->assertSame('123****891', $preview[4]['national_id']);
        $this->assertSame('401****56', $preview[4]['student_number']);
        $this->assertStringNotContainsString('1234567891', json_encode($summary, JSON_UNESCAPED_UNICODE));
    }

    public function test_import_creates_normalized_students_logs_counts_and_deletes_the_source_file(): void
    {
        $admin = User::factory()->admin()->create();
        Storage::disk('local')->put('student-imports/source.xlsx', (string) file_get_contents($this->fixture('students_messy.xlsx')));

        $result = $this->service()->import(
            $this->dataset(),
            $this->fullNameConfig(),
            $admin,
            true,
            'students_messy.xlsx',
            'student-imports/source.xlsx',
        );

        $this->assertSame(5, $result['new']);
        $this->assertSame(0, $result['updated']);
        $this->assertSame(3, $result['rejected']);
        $this->assertSame(1, $result['duplicates']);
        $this->assertSame(1, $result['corrected_national_ids']);
        $this->assertSame(1, $result['warnings']);
        $this->assertNull($result['credentials_path']);
        $this->assertNotNull($result['rejected_path']);
        Storage::disk('local')->assertMissing('student-imports/source.xlsx');
        Storage::disk('local')->assertExists($result['rejected_path']);

        $ali = User::query()->where('student_number', '40123456')->sole();

        $this->assertSame('علی', $ali->first_name);
        $this->assertSame('یکری', $ali->last_name);
        $this->assertSame('1234567891', $ali->national_id);
        $this->assertSame('09123456789', $ali->phone);
        $this->assertSame('male', $ali->gender);
        $this->assertSame('daily', $ali->course_type);
        $this->assertSame('student', $ali->role);
        $this->assertSame('active', $ali->status);
        $this->assertSame('direct', $ali->auth_source);
        $this->assertNotNull($ali->approved_at);
        $this->assertTrue($ali->must_change_password);
        $this->assertTrue(Hash::check('1234567891', $ali->password));

        $sara = User::query()->where('student_number', '40123457')->sole();

        $this->assertSame('0123456789', $sara->national_id);
        $this->assertSame('09121234567', $sara->phone);
        $this->assertSame('female', $sara->gender);
        $this->assertSame('evening', $sara->course_type);
        $this->assertTrue(Hash::check('0123456789', $sara->password));

        $this->assertDatabaseMissing('users', ['student_number' => '40123459']);
        $this->assertNull(User::query()->where('student_number', '40123460')->value('phone'));
        $this->assertSame('09120000004', User::query()->where('student_number', '40123461')->value('phone'));

        $log = ActivityLog::query()->where('action', 'student.import')->sole();
        $this->assertNull($log->subject_type);
        $this->assertSame($admin->id, $log->user_id);
        $this->assertSame('students_messy.xlsx', $log->properties['file_name']);
        $this->assertSame(5, $log->properties['new_count']);
        $this->assertSame(0, $log->properties['updated_count']);
        $this->assertSame(3, $log->properties['error_count']);

        $logJson = json_encode($log->properties, JSON_UNESCAPED_UNICODE);

        $this->assertStringNotContainsString('1234567891', $logJson);
        $this->assertStringNotContainsString('09123456789', $logJson);
        $this->assertStringNotContainsString('علی', $logJson);
        $this->assertStringNotContainsString('40123456', $logJson);
    }

    public function test_existing_students_are_updated_without_touching_credentials_status_or_samad(): void
    {
        $admin = User::factory()->admin()->create();
        $phone = '09121111111';
        $existing = User::factory()->create([
            'first_name' => 'نام قدیمی',
            'last_name' => 'فامیل قدیمی',
            'student_number' => '40123456',
            'national_id' => '9000000009',
            'phone' => $phone,
            'gender' => 'female',
            'course_type' => 'evening',
            'status' => 'pending',
            'password' => Hash::make('OldPassword!23'),
            'must_change_password' => false,
            'samad_verified_at' => now()->subDay(),
        ]);
        $existing->createToken('android');

        $byNationalId = User::factory()->create([
            'student_number' => '99999999',
            'national_id' => '8000000008',
            'phone' => '09122222222',
            'status' => 'pending',
        ]);

        $result = $this->service()->import(
            $this->dataset(),
            $this->fullNameConfig(),
            $admin,
            true,
            'students_messy.xlsx',
        );

        $this->assertSame(3, $result['new']);
        $this->assertSame(2, $result['updated']);

        $existing->refresh();
        $this->assertSame('علی', $existing->first_name);
        $this->assertSame('یکری', $existing->last_name);
        $this->assertSame('09123456789', $existing->phone);
        $this->assertSame('daily', $existing->course_type);
        $this->assertSame('9000000009', $existing->national_id);
        $this->assertSame('40123456', $existing->student_number);
        $this->assertSame('female', $existing->gender);
        $this->assertSame('pending', $existing->status);
        $this->assertFalse($existing->must_change_password);
        $this->assertTrue(Hash::check('OldPassword!23', $existing->password));
        $this->assertNotNull($existing->samad_verified_at);
        $this->assertSame(1, $existing->tokens()->count());

        $byNationalId->refresh();
        $this->assertSame('نگار', $byNationalId->first_name);
        $this->assertSame('امیری', $byNationalId->last_name);
        $this->assertSame('99999999', $byNationalId->student_number);
        $this->assertSame('8000000008', $byNationalId->national_id);
        $this->assertSame('09120000004', $byNationalId->phone);
        $this->assertSame('pending', $byNationalId->status);
    }

    public function test_a_student_number_and_national_id_pointing_to_two_accounts_is_a_conflict(): void
    {
        $admin = User::factory()->admin()->create();
        $byStudentNumber = User::factory()->create([
            'student_number' => '50000001',
            'national_id' => '9000000009',
            'first_name' => 'صاحب',
            'last_name' => 'شماره',
            'phone' => '09123333333',
        ]);
        $byNationalId = User::factory()->create([
            'student_number' => '50999999',
            'national_id' => '5000000005',
            'first_name' => 'صاحب',
            'last_name' => 'کد ملی',
            'phone' => '09124444444',
        ]);

        $result = $this->service()->import(
            $this->dataset(),
            $this->fullNameConfig(),
            $admin,
            true,
            'students_messy.xlsx',
        );

        $this->assertSame(4, $result['new']);
        $this->assertSame(0, $result['updated']);
        $this->assertSame(4, $result['rejected']);

        $this->assertSame('شماره', $byStudentNumber->fresh()->last_name);
        $this->assertSame('09123333333', $byStudentNumber->fresh()->phone);
        $this->assertSame('کد ملی', $byNationalId->fresh()->last_name);
        $this->assertSame('09124444444', $byNationalId->fresh()->phone);
        $this->assertStringContainsString('تعارض', Storage::disk('local')->get($result['rejected_path']));
    }

    public function test_a_csv_without_gender_or_course_columns_uses_file_wide_constants(): void
    {
        $admin = User::factory()->admin()->create();
        $dataset = $this->service()->readDataset(
            $this->fixture('students_missing_columns.csv'),
            'csv',
            null,
            1,
        );

        $this->assertSame(['نام', 'نام خانوادگی', 'شماره دانشجویی', 'کد ملی'], $dataset['headers']);
        $this->assertCount(2, $dataset['rows']);

        $config = [
            'mapping' => [
                ...$this->service()->guessMapping($dataset['headers']),
                'phone' => '',
            ],
            'full_name' => false,
            'gender_mode' => 'male',
            'course_type_mode' => 'evening',
            'value_mappings' => ['gender' => [], 'course_type' => []],
        ];

        $this->service()->import($dataset, $config, $admin, false, 'students_missing_columns.csv');

        $mohammad = User::query()->where('student_number', '40123470')->sole();
        $zahra = User::query()->where('student_number', '40123471')->sole();
        $this->assertSame('محمد', $mohammad->first_name);
        $this->assertSame('یوسفی', $mohammad->last_name);
        $this->assertSame('male', $mohammad->gender);
        $this->assertSame('evening', $mohammad->course_type);
        $this->assertNull($mohammad->phone);
        $this->assertSame('زهرا', $zahra->first_name);
        $this->assertSame('کاظمی', $zahra->last_name);
        $this->assertSame('0123456789', $zahra->national_id);
    }

    public function test_random_initial_password_mode_writes_a_one_time_credentials_file(): void
    {
        $admin = User::factory()->admin()->create();
        Setting::query()->updateOrCreate(['key' => 'initial_password_mode'], ['value' => 'random']);

        $dataset = $this->service()->readDataset(
            $this->fixture('students_semicolon.csv'),
            'csv',
            null,
            2,
        );
        $config = [
            'mapping' => $this->service()->guessMapping($dataset['headers']),
            'full_name' => false,
            'gender_mode' => 'column',
            'course_type_mode' => 'column',
            'value_mappings' => ['gender' => [], 'course_type' => []],
        ];

        $result = $this->service()->import($dataset, $config, $admin, false, 'students_semicolon.csv');

        $this->assertSame(1, $result['new']);
        $this->assertNotNull($result['credentials_path']);

        $contents = Storage::disk('local')->get($result['credentials_path']);
        $lines = array_values(array_filter(explode("\n", str_replace("\xEF\xBB\xBF", '', trim($contents)))));
        $this->assertCount(2, $lines);
        $row = str_getcsv($lines[1]);
        $this->assertSame('40123480', $row[0]);
        $this->assertMatchesRegularExpression('/^\d{8}$/', $row[1]);

        $student = User::query()->where('student_number', '40123480')->sole();
        $this->assertTrue(Hash::check($row[1], $student->password));
        $this->assertTrue($student->must_change_password);

        $log = ActivityLog::query()->where('action', 'student.import')->sole();
        $this->assertStringNotContainsString($row[1], json_encode($log->properties, JSON_UNESCAPED_UNICODE));

        $this->actingAs($admin);
        $url = URL::temporarySignedRoute('student.import.download', now()->addHour(), [
            'type' => 'credentials',
            'file' => basename($result['credentials_path']),
        ]);

        $this->get($url)->assertOk();
        Storage::disk('local')->assertMissing($result['credentials_path']);
    }

    public function test_expired_temporary_files_are_cleaned_up_with_different_retentions(): void
    {
        $disk = Storage::disk('local');
        $files = [
            'student-imports/source.xlsx' => now()->subHours(25),
            'student-imports/output/old-errors.csv' => now()->subHours(25),
            'student-imports/output/old-credentials.csv' => now()->subHours(25),
            'student-imports/output/recent-rejected.csv' => now()->subDays(6),
            'student-imports/output/old-rejected.csv' => now()->subDays(8),
        ];

        foreach ($files as $path => $modified) {
            $disk->put($path, 'fake');
            touch($disk->path($path), $modified->timestamp);
        }

        $this->service()->cleanupExpiredFiles();

        $disk->assertMissing('student-imports/source.xlsx');
        $disk->assertMissing('student-imports/output/old-errors.csv');
        $disk->assertMissing('student-imports/output/old-credentials.csv');
        $disk->assertExists('student-imports/output/recent-rejected.csv');
        $disk->assertMissing('student-imports/output/old-rejected.csv');
    }

    public function test_xls_files_get_the_persian_conversion_message(): void
    {
        $path = tempnam(sys_get_temp_dir(), 'student-import-');
        file_put_contents($path, 'fake');

        try {
            $this->expectException(RuntimeException::class);
            $this->expectExceptionMessage('فایل‌های xls پشتیبانی نمی‌شوند؛ لطفاً با فرمت xlsx ذخیره کنید.');
            $this->service()->validateUpload($path, 'xls');
        } finally {
            @unlink($path);
        }
    }

    public function test_a_fake_xlsx_without_zip_structure_is_rejected(): void
    {
        $path = tempnam(sys_get_temp_dir(), 'student-import-');
        file_put_contents($path, 'not a workbook');

        try {
            $this->expectException(RuntimeException::class);
            $this->expectExceptionMessage('فایل اکسل قابل خواندن نیست.');
            $this->service()->validateUpload($path, 'xlsx');
        } finally {
            @unlink($path);
        }
    }

    public function test_files_larger_than_ten_megabytes_are_rejected(): void
    {
        $path = tempnam(sys_get_temp_dir(), 'student-import-');
        $handle = fopen($path, 'w');
        ftruncate($handle, StudentImportService::MAX_FILE_BYTES + 1);
        fclose($handle);

        try {
            $this->expectException(RuntimeException::class);
            $this->expectExceptionMessage('حجم فایل بیشتر از ۱۰ مگابایت است.');
            $this->service()->validateUpload($path, 'csv');
        } finally {
            @unlink($path);
        }
    }

    public function test_files_with_more_than_twenty_thousand_rows_are_rejected(): void
    {
        $path = tempnam(sys_get_temp_dir(), 'student-import-');
        $handle = fopen($path, 'w');
        fwrite($handle, "name,number\n");

        for ($row = 0; $row < StudentImportService::MAX_ROWS + 1; $row++) {
            fwrite($handle, "a,1\n");
        }

        fclose($handle);

        try {
            $this->expectException(RuntimeException::class);
            $this->expectExceptionMessage('فایل بیش از ۲۰٬۰۰۰ ردیف دارد؛ آن را به چند فایل کوچک‌تر تقسیم کنید.');
            $this->service()->readDataset($path, 'csv', null, 1);
        } finally {
            @unlink($path);
        }
    }

    public function test_patterns_are_saved_and_loaded_by_name(): void
    {
        StudentImportPatterns::save('فایل آموزش', [
            'mapping' => ['first_name' => 'نام', 'student_number' => 'شماره دانشجویی'],
            'full_name' => false,
        ]);

        $patterns = StudentImportPatterns::all();

        $this->assertArrayHasKey('فایل آموزش', $patterns);
        $this->assertSame('نام', StudentImportPatterns::find('فایل آموزش')['mapping']['first_name']);
        $this->assertNull(StudentImportPatterns::find('ناموجود'));
        $this->assertDatabaseHas('settings', ['key' => StudentImportPatterns::SETTING_KEY]);
    }

    private function service(): StudentImportService
    {
        return app(StudentImportService::class);
    }

    private function fixture(string $name): string
    {
        return database_path('fixtures/'.$name);
    }

    /**
     * @return array{headers: list<string>, rows: list<array{number: int, values: array<string, string>}>}
     */
    private function dataset(): array
    {
        return $this->service()->readDataset($this->fixture('students_messy.xlsx'), 'xlsx', 'دانشجویان', 3);
    }

    /**
     * @return array<string, mixed>
     */
    private function fullNameConfig(): array
    {
        $mapping = $this->service()->guessMapping($this->dataset()['headers']);

        return [
            'mapping' => [
                ...$mapping,
                'first_name' => '',
                'last_name' => '',
            ],
            'full_name' => true,
            'gender_mode' => 'column',
            'course_type_mode' => 'column',
            'value_mappings' => ['gender' => [], 'course_type' => []],
        ];
    }
}
