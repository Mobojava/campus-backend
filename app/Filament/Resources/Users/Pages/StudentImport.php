<?php

namespace App\Filament\Resources\Users\Pages;

use App\Filament\Resources\Users\UserResource;
use App\Filament\Support\HelpActions;
use App\Models\User;
use App\Services\StudentImport\ImportValueNormalizer;
use App\Services\StudentImport\StudentImportService;
use App\Support\PersianDigits;
use App\Support\Reports\Masker;
use App\Support\StudentImportPatterns;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\Page;
use Filament\Support\Enums\Width;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;
use Livewire\Attributes\Locked;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use RuntimeException;
use Throwable;

class StudentImport extends Page
{
    protected static string $resource = UserResource::class;

    protected string $view = 'filament.resources.users.pages.student-import';

    #[Locked]
    public int $step = 1;

    public $file = null;

    #[Locked]
    public string $storedPath = '';

    #[Locked]
    public string $originalName = '';

    #[Locked]
    public string $extension = '';

    #[Locked]
    public string $importToken = '';

    public string $selectedSheet = '';

    public string $headerRow = '1';

    /** @var array<int, string> */
    #[Locked]
    public array $sheets = [];

    /** @var array<int, string> */
    #[Locked]
    public array $headers = [];

    public string $genderMode = 'column';

    public string $courseTypeMode = 'evening';

    /** @var array<string, string> */
    public array $mapping = [
        'first_name' => '',
        'last_name' => '',
        'full_name' => '',
        'student_number' => '',
        'national_id' => '',
        'gender' => '',
        'phone' => '',
        'course_type' => '',
    ];

    public bool $fullNameInOneColumn = false;

    /** @var array<string, array<int, string>> */
    #[Locked]
    public array $headerSamples = [];

    /** @var array<int, string> */
    #[Locked]
    public array $genderValues = [];

    /** @var array<int, string> */
    #[Locked]
    public array $courseTypeValues = [];

    /** @var array<string, string> */
    public array $genderMappings = [];

    /** @var array<string, string> */
    public array $courseTypeMappings = [];

    /** @var array<string, mixed> */
    #[Locked]
    public array $preview = [];

    #[Locked]
    public string $errorReportPath = '';

    /** @var array<string, mixed> */
    #[Locked]
    public array $report = [];

    public bool $skipRejected = false;

    #[Locked]
    public bool $importInProgress = false;

    #[Locked]
    public int $importTotal = 0;

    #[Locked]
    public int $importProcessed = 0;

    #[Locked]
    public int $importNew = 0;

    #[Locked]
    public int $importUpdated = 0;

    #[Locked]
    public int $importRejected = 0;

    #[Locked]
    public string $importFailure = '';

    public string $patternName = '';

    public string $selectedPattern = '';

    /** @var array<int, string> */
    public array $savedPatterns = [];

    public function mount(): void
    {
        abort_unless(static::canAccess(), 403);

        $service = app(StudentImportService::class);
        $service->cleanupExpiredFiles();

        $this->savedPatterns = array_keys(StudentImportPatterns::all());
    }

    public static function canAccess(array $parameters = []): bool
    {
        $user = auth()->user();

        return $user instanceof User
            && $user->role === 'admin'
            && $user->status === 'active'
            && $user->can('users.create');
    }

    public function getTitle(): string|Htmlable
    {
        return 'ایمپورت دانشجویان از اکسل';
    }

    public function getBreadcrumb(): string
    {
        return 'ایمپورت از اکسل';
    }

    public function getMaxContentWidth(): Width|string|null
    {
        return Width::Full;
    }

    /** @return array<int, Action> */
    protected function getHeaderActions(): array
    {
        return [
            Action::make('backToUsers')
                ->label('بازگشت به دانشجویان')
                ->icon(Heroicon::OutlinedArrowRight)
                ->color('gray')
                ->url(UserResource::getUrl('index')),
            Action::make('cancelImport')
                ->label('انصراف از ایمپورت')
                ->color('danger')
                ->visible(fn (): bool => $this->step < 5 && ! $this->importInProgress && $this->importTotal === 0)
                ->requiresConfirmation()
                ->modalHeading('انصراف از ایمپورت')
                ->modalDescription('فایل موقت و گزارش‌های این جلسه حذف می‌شوند و هیچ تغییری در حساب‌ها اعمال نمی‌شود.')
                ->action(fn (): mixed => $this->cancelImport()),
            HelpActions::make('راهنمای ایمپورت دانشجویان', 'filament.help.student-import'),
        ];
    }

    public function updatedFile(): void
    {
        $this->discardPendingFiles();
        $this->resetPreviewAndReport();
        $this->sheets = [];
        $this->headers = [];
        $this->headerSamples = [];
        $this->selectedSheet = '';
        $this->extension = '';

        if (! $this->file instanceof TemporaryUploadedFile) {
            return;
        }

        $extension = strtolower($this->file->getClientOriginalExtension());
        $this->extension = $extension;

        try {
            app(StudentImportService::class)->validateUpload($this->file->getRealPath(), $extension);
            $this->sheets = app(StudentImportService::class)->sheets($this->file->getRealPath(), $extension);
            $this->selectedSheet = $this->sheets[0] ?? '';
            $this->importToken = (string) Str::uuid();
        } catch (RuntimeException $exception) {
            $this->sheets = [];
            $this->addError('file', $exception->getMessage());
        }
    }

    public function continueFromFile(): void
    {
        $this->resetValidation();

        try {
            $this->storeUploadedFileIfNeeded();
            $dataset = $this->dataset();
        } catch (RuntimeException $exception) {
            $this->addError('file', $exception->getMessage());

            return;
        }

        $this->headers = $dataset['headers'];
        $this->mapping = array_merge(array_fill_keys(array_keys($this->mapping), ''), app(StudentImportService::class)->guessMapping($this->headers));
        $this->fullNameInOneColumn = isset($this->mapping['full_name'])
            && $this->mapping['full_name'] !== ''
            && ($this->mapping['first_name'] ?? '') === ''
            && ($this->mapping['last_name'] ?? '') === '';

        $this->refreshHeaderSamples($dataset);
        $this->selectedPattern = '';
        $this->step = 2;
    }

    public function continueFromMapping(): void
    {
        $this->resetValidation();

        $this->mapping = $this->sanitizeMapping($this->mapping);

        if ($this->fullNameInOneColumn) {
            if ($this->mapping['full_name'] === '') {
                $this->addError('mapping.full_name', 'ستون نام کامل را انتخاب کنید.');

                return;
            }
        } else {
            if ($this->mapping['first_name'] === '') {
                $this->addError('mapping.first_name', 'ستون نام را انتخاب کنید.');
            }

            if ($this->mapping['last_name'] === '') {
                $this->addError('mapping.last_name', 'ستون نام خانوادگی را انتخاب کنید.');
            }
        }

        if ($this->mapping['student_number'] === '') {
            $this->addError('mapping.student_number', 'ستون شمارهٔ دانشجویی را انتخاب کنید.');
        }

        if ($this->mapping['national_id'] === '') {
            $this->addError('mapping.national_id', 'ستون کد ملی را انتخاب کنید.');
        }

        if ($this->genderMode === 'column' && $this->mapping['gender'] === '') {
            $this->addError('mapping.gender', 'ستون جنسیت را انتخاب کنید یا جنسیت ثابت را برگزینید.');
        }

        if ($this->courseTypeMode === 'column' && $this->mapping['course_type'] === '') {
            $this->addError('mapping.course_type', 'ستون نوع دوره را انتخاب کنید یا نوع دورهٔ ثابت را برگزینید.');
        }

        if ($this->getErrorBag()->isNotEmpty()) {
            return;
        }

        try {
            $dataset = $this->dataset();
        } catch (RuntimeException $exception) {
            $this->addError('file', $exception->getMessage());

            return;
        }

        $this->refreshHeaderSamples($dataset);
        $this->genderValues = $this->genderMode === 'column'
            ? array_slice(app(StudentImportService::class)->uniqueValues($dataset['rows'], $this->mapping['gender']), 0, 200)
            : [];
        $this->courseTypeValues = $this->courseTypeMode === 'column'
            ? array_slice(app(StudentImportService::class)->uniqueValues($dataset['rows'], $this->mapping['course_type']), 0, 200)
            : [];
        $this->genderMappings = [];

        foreach ($this->genderValues as $value) {
            $this->genderMappings[$value] = ImportValueNormalizer::gender($value) ?? '';
        }

        $this->courseTypeMappings = [];

        foreach ($this->courseTypeValues as $value) {
            $this->courseTypeMappings[$value] = ImportValueNormalizer::courseType($value) ?? '';
        }

        $this->step = 3;
    }

    public function continueFromValues(): void
    {
        $this->resetValidation();

        try {
            $dataset = $this->dataset();
            $summary = app(StudentImportService::class)->analyze($dataset, $this->importConfig());
        } catch (RuntimeException $exception) {
            $this->addError('import', $exception->getMessage());

            return;
        }

        if ($summary['total'] === 0) {
            $this->addError('import', 'در فایل ردیف داده‌ای پیدا نشد.');

            return;
        }

        $errors = $summary['error_rows'];
        $this->errorReportPath = '';

        if ($errors !== []) {
            $this->errorReportPath = app(StudentImportService::class)->writeErrorReport($this->importToken, $errors);
        }

        $summary['error_rows'] = array_slice($errors, 0, 200);
        $summary['error_rows_total'] = count($errors);
        $this->preview = $summary;
        $this->step = 4;
    }

    public function startImport(): void
    {
        if ($this->step !== 4 || $this->importInProgress || $this->storedPath === '' || ! Storage::disk('local')->exists($this->storedPath)) {
            return;
        }

        try {
            $summary = app(StudentImportService::class)->prepareImportPlan(
                $this->dataset(),
                $this->importConfig(),
                $this->skipRejected,
                $this->importToken,
                auth()->user(),
                $this->originalName,
            );
        } catch (RuntimeException $exception) {
            $this->addError('import', $exception->getMessage());

            Notification::make()
                ->title('ایمپورت انجام نشد')
                ->body($exception->getMessage())
                ->danger()
                ->send();

            return;
        }

        $this->importTotal = $summary['total'];
        $this->importProcessed = 0;
        $this->importNew = 0;
        $this->importUpdated = 0;
        $this->importRejected = $summary['rejected'];
        $this->importFailure = '';
        $this->importInProgress = true;
    }

    public function resumeImport(): void
    {
        if ($this->step !== 4 || $this->importTotal === 0 || $this->importProcessed >= $this->importTotal) {
            return;
        }

        abort_unless(static::canAccess(), 403);

        $this->importFailure = '';
        $this->importInProgress = true;
    }

    public function processNextImportChunk(): bool
    {
        if (! $this->importInProgress || $this->step !== 4) {
            return false;
        }

        abort_unless(static::canAccess(), 403);

        try {
            $service = app(StudentImportService::class);
            $chunk = $service->processImportPlanChunk($this->importToken, auth()->user());
            $this->importProcessed = $chunk['processed'];
            $this->importNew = $chunk['new'];
            $this->importUpdated = $chunk['updated'];

            if (! $chunk['done']) {
                return true;
            }

            $result = $service->finishImportPlan($this->importToken, auth()->user(), $this->storedPath);

            if ($this->errorReportPath !== '') {
                Storage::disk('local')->delete($this->errorReportPath);
                $this->errorReportPath = '';
            }

            $this->storedPath = '';
            $this->importInProgress = false;
            $this->completeImport($result);

            return false;
        } catch (Throwable $exception) {
            report($exception);
            $this->importInProgress = false;
            $this->importFailure = 'پردازش در این مرحله متوقف شد. اطلاعات ثبت‌شده تا اینجا حفظ شده‌اند؛ برای ادامه، گزینهٔ «ادامهٔ پردازش» را بزنید.';

            Notification::make()
                ->title('پردازش موقتاً متوقف شد')
                ->body($this->importFailure)
                ->warning()
                ->send();

            return false;
        }
    }

    private function completeImport(array $result): void
    {
        if ($this->errorReportPath !== '') {
            Storage::disk('local')->delete($this->errorReportPath);
            $this->errorReportPath = '';
        }

        $this->storedPath = '';
        $this->report = [
            ...$result,
            'file_name' => $this->originalName,
            'credentials_url' => $result['credentials_path'] === null ? null : $this->signedDownloadUrl('credentials', $result['credentials_path']),
            'rejected_url' => $result['rejected_path'] === null ? null : $this->signedDownloadUrl('rejected', $result['rejected_path']),
        ];
        $this->preview = [];
        $this->step = 5;

        Notification::make()
            ->title('ایمپورت کامل شد')
            ->body($result['new'].' حساب ساخته و '.$result['updated'].' حساب به‌روزرسانی شد.')
            ->success()
            ->send();
    }

    public function savePattern(): void
    {
        $this->validate([
            'patternName' => ['required', 'string', 'max:80'],
        ], [
            'patternName.required' => 'نام الگو را وارد کنید.',
            'patternName.max' => 'نام الگو حداکثر ۸۰ نویسه است.',
        ]);

        StudentImportPatterns::save($this->patternName, [
            'mapping' => $this->mapping,
            'full_name' => $this->fullNameInOneColumn,
            'gender_mode' => $this->genderMode,
            'course_type_mode' => $this->courseTypeMode,
            'value_mappings' => [
                'gender' => $this->genderMappings,
                'course_type' => $this->courseTypeMappings,
            ],
        ]);

        $this->savedPatterns = array_keys(StudentImportPatterns::all());
        $this->selectedPattern = trim($this->patternName);

        Notification::make()->title('الگوی نگاشت ذخیره شد')->success()->send();
    }

    public function applyPattern(string $name = ''): void
    {
        $name = $name !== '' ? $name : $this->selectedPattern;
        $this->selectedPattern = $name;
        $config = StudentImportPatterns::find($name);

        if ($config === null) {
            return;
        }

        $savedMapping = is_array($config['mapping'] ?? null) ? $config['mapping'] : [];
        $applied = [];
        $missing = [];

        foreach ($savedMapping as $field => $header) {
            if (is_string($header) && $header !== '' && in_array($header, $this->headers, true)) {
                $applied[$field] = $header;
            } elseif (is_string($header) && $header !== '') {
                $missing[] = $header;
            }
        }

        $this->mapping = array_merge(array_fill_keys(array_keys($this->mapping), ''), $applied);
        $this->fullNameInOneColumn = (bool) ($config['full_name'] ?? false)
            && ($this->mapping['full_name'] ?? '') !== '';
        $this->genderMode = in_array($config['gender_mode'] ?? '', ['column', 'male', 'female'], true) ? $config['gender_mode'] : 'column';
        $this->courseTypeMode = in_array($config['course_type_mode'] ?? '', ['column', 'daily', 'evening'], true) ? $config['course_type_mode'] : 'evening';

        $savedValueMappings = is_array($config['value_mappings'] ?? null) ? $config['value_mappings'] : [];
        $this->genderMappings = is_array($savedValueMappings['gender'] ?? null) ? $savedValueMappings['gender'] : [];
        $this->courseTypeMappings = is_array($savedValueMappings['course_type'] ?? null) ? $savedValueMappings['course_type'] : [];

        try {
            $this->refreshHeaderSamples($this->dataset());
        } catch (RuntimeException) {
            // The file is still validated on the next step.
        }

        $notification = Notification::make()
            ->title('الگوی نگاشت اعمال شد')
            ->body($missing === [] ? 'همهٔ سرتیترهای الگو در این فایل پیدا شدند.' : 'این سرتیترها در فایل پیدا نشدند: '.implode('، ', array_unique($missing)));

        $missing === [] ? $notification->success() : $notification->warning();
        $notification->send();
    }

    public function goBack(): void
    {
        if ($this->step <= 1 || $this->importInProgress) {
            return;
        }

        $this->step = max(1, $this->step - 1);
        $this->resetValidation();
    }

    public function resetForNewImport(): void
    {
        $this->discardPendingFiles();
        $this->resetPreviewAndReport();

        $this->file = null;
        $this->storedPath = '';
        $this->originalName = '';
        $this->extension = '';
        $this->importToken = '';
        $this->selectedSheet = '';
        $this->headerRow = '1';
        $this->sheets = [];
        $this->headers = [];
        $this->headerSamples = [];
        $this->mapping = array_fill_keys(array_keys($this->mapping), '');
        $this->fullNameInOneColumn = false;
        $this->genderMode = 'column';
        $this->courseTypeMode = 'evening';
        $this->genderValues = [];
        $this->courseTypeValues = [];
        $this->genderMappings = [];
        $this->courseTypeMappings = [];
        $this->skipRejected = false;
        $this->patternName = '';
        $this->selectedPattern = '';
        $this->step = 1;
        $this->resetValidation();
    }

    public function cancelImport(): mixed
    {
        if ($this->importInProgress || $this->importTotal > 0) {
            return null;
        }

        $this->discardPendingFiles();

        Notification::make()->title('ایمپورت لغو شد')->info()->send();

        return $this->redirect(UserResource::getUrl('index'));
    }

    /**
     * @return array<string, string>
     */
    public function duplicateMappingHeaders(): array
    {
        $mapping = $this->effectiveMapping();
        $duplicates = array_diff_assoc($mapping, array_unique($mapping));
        $labels = [];

        foreach ($duplicates as $field => $header) {
            $labels[] = (StudentImportService::FIELDS[$field] ?? $field).' و '.(StudentImportService::FIELDS[array_search($header, $mapping, true)] ?? 'فیلد دیگر');
        }

        return array_values(array_unique($labels));
    }

    /**
     * @return array<string, string>
     */
    public function effectiveMapping(): array
    {
        if ($this->fullNameInOneColumn) {
            return array_filter([
                'full_name' => $this->mapping['full_name'] ?? '',
                'student_number' => $this->mapping['student_number'] ?? '',
                'national_id' => $this->mapping['national_id'] ?? '',
                'gender' => $this->genderMode === 'column' ? ($this->mapping['gender'] ?? '') : '',
                'phone' => $this->mapping['phone'] ?? '',
                'course_type' => $this->courseTypeMode === 'column' ? ($this->mapping['course_type'] ?? '') : '',
            ], fn (string $header): bool => $header !== '');
        }

        return array_filter($this->mapping, fn (string $header): bool => $header !== '');
    }

    public function canImport(): bool
    {
        if (($this->preview['new'] ?? 0) + ($this->preview['updated'] ?? 0) === 0) {
            return false;
        }

        return ($this->preview['error'] ?? 0) === 0 || $this->skipRejected;
    }

    public function errorReportUrl(): ?string
    {
        return $this->errorReportPath === '' ? null : $this->signedDownloadUrl('errors', $this->errorReportPath);
    }

    public function sampleUrl(): string
    {
        return route('student.import.sample');
    }

    private function storeUploadedFileIfNeeded(): void
    {
        if ($this->storedPath !== '') {
            return;
        }

        if (! $this->file instanceof TemporaryUploadedFile) {
            throw new RuntimeException('ابتدا یک فایل xlsx یا csv انتخاب کنید.');
        }

        $extension = strtolower($this->file->getClientOriginalExtension());

        app(StudentImportService::class)->validateUpload($this->file->getRealPath(), $extension);

        if ($this->importToken === '') {
            $this->importToken = (string) Str::uuid();
        }

        $path = $this->file->storeAs('student-imports', $this->importToken.'.'.$extension, ['disk' => 'local']);

        if (! is_string($path) || $path === '') {
            throw new RuntimeException('ذخیرهٔ موقت فایل ممکن نشد.');
        }

        $this->storedPath = $path;
        $this->originalName = $this->file->getClientOriginalName();
        $this->extension = $extension;
    }

    /**
     * @return array{headers: list<string>, rows: list<array{number: int, values: array<string, string>}>}
     */
    private function dataset(): array
    {
        if ($this->storedPath === '' || ! Storage::disk('local')->exists($this->storedPath)) {
            throw new RuntimeException('فایل موقت پیدا نشد؛ لطفاً فایل را دوباره بارگذاری کنید.');
        }

        $headerRow = filter_var($this->headerRow, FILTER_VALIDATE_INT);

        if ($headerRow === false || $headerRow < 1) {
            throw new RuntimeException('شمارهٔ ردیف سرتیتر باید یک یا بیشتر باشد.');
        }

        return app(StudentImportService::class)->readDataset(
            Storage::disk('local')->path($this->storedPath),
            $this->extension,
            $this->selectedSheet === 'CSV' ? null : $this->selectedSheet,
            $headerRow,
        );
    }

    /**
     * @param  array{headers: list<string>, rows: list<array{number: int, values: array<string, string>}>}  $dataset
     */
    private function refreshHeaderSamples(array $dataset): void
    {
        $samples = [];

        foreach ($dataset['headers'] as $header) {
            $values = [];

            foreach ($dataset['rows'] as $row) {
                $value = trim((string) ($row['values'][$header] ?? ''));

                if ($value === '') {
                    continue;
                }

                $values[] = $this->maskSample($value);

                if (count($values) >= 5) {
                    break;
                }
            }

            $samples[$header] = $values;
        }

        $this->headerSamples = $samples;
    }

    private function maskSample(string $value): string
    {
        $english = PersianDigits::toEnglish($value);
        $digits = preg_replace('/\D+/u', '', $english) ?? '';
        $compact = preg_replace('/[\s\-()\.]+/u', '', $english) ?? '';

        if (in_array(strlen($digits), [9, 10], true) && preg_match('/^\d+$/', $digits)) {
            return Masker::nationalId($value);
        }

        if (preg_match('/^(?:\+98|0098|98|0)?9\d{9}$/', $compact)) {
            return Masker::phone($value);
        }

        return $value;
    }

    /**
     * @param  array<string, string>  $mapping
     * @return array<string, string>
     */
    private function sanitizeMapping(array $mapping): array
    {
        $clean = array_fill_keys(array_keys($this->mapping), '');

        foreach ($clean as $field => $_) {
            $header = $mapping[$field] ?? '';

            if (is_string($header) && in_array($header, $this->headers, true)) {
                $clean[$field] = $header;
            }
        }

        return $clean;
    }

    /**
     * @return array<string, mixed>
     */
    private function importConfig(): array
    {
        return [
            'mapping' => $this->mapping,
            'full_name' => $this->fullNameInOneColumn,
            'gender_mode' => $this->genderMode,
            'course_type_mode' => $this->courseTypeMode,
            'value_mappings' => [
                'gender' => $this->genderMappings,
                'course_type' => $this->courseTypeMappings,
            ],
        ];
    }

    private function discardPendingFiles(): void
    {
        if ($this->importToken !== '') {
            app(StudentImportService::class)->discardImportPlan($this->importToken);
        }

        if ($this->storedPath !== '' && Storage::disk('local')->exists($this->storedPath)) {
            Storage::disk('local')->delete($this->storedPath);
        }

        if ($this->errorReportPath !== '' && Storage::disk('local')->exists($this->errorReportPath)) {
            Storage::disk('local')->delete($this->errorReportPath);
        }

        $this->storedPath = '';
        $this->errorReportPath = '';
        $this->importInProgress = false;
        $this->importTotal = 0;
        $this->importProcessed = 0;
        $this->importNew = 0;
        $this->importUpdated = 0;
        $this->importRejected = 0;
        $this->importFailure = '';
    }

    private function resetPreviewAndReport(): void
    {
        $this->preview = [];
        $this->report = [];
        $this->errorReportPath = '';
        $this->skipRejected = false;
    }

    private function signedDownloadUrl(string $type, string $path): string
    {
        return URL::temporarySignedRoute(
            'student.import.download',
            now()->addHours($type === 'rejected' ? 24 * 7 : 24),
            ['type' => $type, 'file' => basename($path)],
        );
    }
}
