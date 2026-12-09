<?php

namespace App\Services\StudentImport;

use App\Models\User;
use App\Services\ActivityLogger;
use App\Services\AnnouncementService;
use App\Services\InitialPasswordService;
use App\Support\AuthSettings;
use App\Support\Reports\Masker;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use OpenSpout\Common\Entity\Cell;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Reader\CSV\Options as CsvReaderOptions;
use OpenSpout\Reader\CSV\Reader as CsvReader;
use OpenSpout\Reader\XLSX\Options as XlsxReaderOptions;
use OpenSpout\Reader\XLSX\Reader as XlsxReader;
use OpenSpout\Writer\XLSX\Writer as XlsxWriter;
use RuntimeException;
use Throwable;
use ZipArchive;

class StudentImportService
{
    public const MAX_FILE_BYTES = 10 * 1024 * 1024;

    public const MAX_ROWS = 20000;

    public const IMPORT_CHUNK_SIZE = 250;

    public const FIELDS = [
        'first_name' => 'نام',
        'last_name' => 'نام خانوادگی',
        'student_number' => 'شمارهٔ دانشجویی',
        'national_id' => 'کد ملی',
        'gender' => 'جنسیت',
        'phone' => 'شمارهٔ همراه',
        'course_type' => 'نوع دوره',
    ];

    public const REQUIRED_FIELDS = ['first_name', 'last_name', 'student_number', 'national_id'];

    /**
     * @return array{headers: list<string>, rows: list<array{number: int, values: array<string, string>}>}
     */
    public function readDataset(string $absolutePath, string $extension, ?string $sheetName, int $headerRow): array
    {
        $this->validateUpload($absolutePath, $extension);

        if ($headerRow < 1) {
            throw new RuntimeException('شمارهٔ ردیف سرتیتر باید یک یا بیشتر باشد.');
        }

        $rawRows = $this->readRawRows($absolutePath, $extension, $sheetName);
        $headerIndex = $headerRow - 1;

        if (count($rawRows) > self::MAX_ROWS + $headerRow + 1) {
            throw new RuntimeException('فایل بیش از ۲۰٬۰۰۰ ردیف دارد؛ آن را به چند فایل کوچک‌تر تقسیم کنید.');
        }

        if (! array_key_exists($headerIndex, $rawRows)) {
            throw new RuntimeException('ردیف سرتیتر در این فایل وجود ندارد.');
        }

        $headers = $this->buildHeaders($rawRows[$headerIndex]);

        if ($headers === []) {
            throw new RuntimeException('ردیف سرتیتر خالی است.');
        }

        $rows = [];
        $dataCount = 0;

        foreach ($rawRows as $index => $rawRow) {
            if ($index <= $headerIndex) {
                continue;
            }

            $values = array_values($rawRow);

            if ($this->isEmptyRow($values)) {
                continue;
            }

            $dataCount++;

            if ($dataCount > self::MAX_ROWS) {
                throw new RuntimeException('فایل بیش از ۲۰٬۰۰۰ ردیف دارد؛ آن را به چند فایل کوچک‌تر تقسیم کنید.');
            }

            $mappedValues = [];

            foreach ($headers as $columnIndex => $header) {
                $mappedValues[$header] = ImportValueNormalizer::text($values[$columnIndex] ?? null);
            }

            $rows[] = [
                'number' => $index + 1,
                'values' => $mappedValues,
            ];
        }

        return ['headers' => $headers, 'rows' => $rows];
    }

    public function validateUpload(string $absolutePath, string $extension): void
    {
        if (! is_file($absolutePath)) {
            throw new RuntimeException('فایل آپلودشده پیدا نشد.');
        }

        if (filesize($absolutePath) > self::MAX_FILE_BYTES) {
            throw new RuntimeException('حجم فایل بیشتر از ۱۰ مگابایت است.');
        }

        $extension = strtolower($extension);

        if ($extension === 'xls') {
            throw new RuntimeException('فایل‌های xls پشتیبانی نمی‌شوند؛ لطفاً با فرمت xlsx ذخیره کنید.');
        }

        if (! in_array($extension, ['xlsx', 'csv'], true)) {
            throw new RuntimeException('فقط فایل xlsx یا csv پذیرفته می‌شود.');
        }

        if ($extension === 'xlsx') {
            $zip = new ZipArchive;

            if ($zip->open($absolutePath) !== true) {
                throw new RuntimeException('فایل اکسل قابل خواندن نیست.');
            }

            $hasWorkbook = $zip->locateName('[Content_Types].xml') !== false
                && $zip->locateName('xl/workbook.xml') !== false;

            $zip->close();

            if (! $hasWorkbook) {
                throw new RuntimeException('ساختار فایل xlsx معتبر نیست.');
            }

            return;
        }

        $content = (string) file_get_contents($absolutePath, false, null, 0, 65536);

        if (str_contains($content, "\0")) {
            throw new RuntimeException('این فایل CSV معتبر نیست.');
        }
    }

    /**
     * @return list<string>
     */
    public function sheets(string $absolutePath, string $extension): array
    {
        $this->validateUpload($absolutePath, $extension);

        if (strtolower($extension) === 'csv') {
            return ['CSV'];
        }

        $reader = new XlsxReader;

        try {
            $reader->open($absolutePath);
            $sheets = [];

            foreach ($reader->getSheetIterator() as $sheet) {
                $sheets[] = $sheet->getName();
            }

            return $sheets;
        } catch (Throwable $exception) {
            throw new RuntimeException('خواندن برگه‌های فایل ممکن نشد.', previous: $exception);
        } finally {
            $reader->close();
        }
    }

    /**
     * @param  list<string>  $headers
     * @return array<string, string>
     */
    public function guessMapping(array $headers): array
    {
        $mapping = [];

        foreach ($headers as $header) {
            $field = ImportValueNormalizer::guessField($header);

            if ($field !== null && ! isset($mapping[$field])) {
                $mapping[$field] = $header;
            }
        }

        return $mapping;
    }

    /**
     * @param  list<array{number: int, values: array<string, string>}>  $rows
     * @return list<string>
     */
    public function uniqueValues(array $rows, ?string $header): array
    {
        if ($header === null || $header === '') {
            return [];
        }

        $values = [];

        foreach ($rows as $row) {
            $value = trim((string) ($row['values'][$header] ?? ''));

            if ($value !== '' && ! in_array($value, $values, true)) {
                $values[] = $value;
            }
        }

        return $values;
    }

    /**
     * @param  array{headers: list<string>, rows: list<array{number: int, values: array<string, string>}>}  $dataset
     * @param  array<string, mixed>  $config
     * @return array<string, mixed>
     */
    public function analyze(array $dataset, array $config): array
    {
        $result = $this->evaluate($dataset, $config);

        return $result['summary'];
    }

    /**
     * @param  array{headers: list<string>, rows: list<array{number: int, values: array<string, string>}>}  $dataset
     * @param  array<string, mixed>  $config
     * @return array<string, mixed>
     */
    public function import(
        array $dataset,
        array $config,
        User $admin,
        bool $skipRejected,
        string $fileName,
        ?string $sourcePath = null,
    ): array {
        $result = $this->evaluate($dataset, $config);
        $summary = $result['summary'];
        $entries = $result['entries'];

        if ($summary['error'] > 0 && ! $skipRejected) {
            throw new RuntimeException('ردیف خطادار وجود دارد؛ ابتدا خطاها را برطرف کنید یا گزینهٔ «ردیف‌های خطادار رد شوند» را روشن کنید.');
        }

        $importable = array_values(array_filter(
            $entries,
            fn (array $entry): bool => in_array($entry['status'], ['new', 'update'], true),
        ));

        if ($importable === []) {
            throw new RuntimeException('ردیفی برای ثبت وجود ندارد.');
        }

        $token = (string) Str::uuid();
        $credentials = [];
        $isRandomPassword = AuthSettings::initialPasswordMode() === AuthSettings::MODE_RANDOM;
        $newCount = 0;
        $updatedCount = 0;

        DB::transaction(function () use ($importable, $admin, $isRandomPassword, $summary, $fileName, &$credentials, &$newCount, &$updatedCount): void {
            $passwordService = app(InitialPasswordService::class);
            $announcements = app(AnnouncementService::class);

            foreach (array_chunk($importable, 100) as $chunk) {
                foreach ($chunk as $entry) {
                    if ($entry['status'] === 'update') {
                        $user = User::query()->findOrFail($entry['user_id']);
                        $user->forceFill($entry['data'])->save();
                        $updatedCount++;

                        continue;
                    }

                    $user = User::query()->create([
                        ...$entry['data'],
                        'role' => 'student',
                        'status' => 'active',
                        'approved_at' => now(),
                        'approved_by' => $admin->id,
                        'auth_source' => 'direct',
                        'password' => Str::random(32),
                    ]);

                    $plainPassword = $passwordService->generate($user);
                    $passwordService->apply($user, $plainPassword);
                    $announcements->deliverBacklogTo($user);

                    if ($isRandomPassword) {
                        $credentials[] = [
                            'student_number' => $user->student_number,
                            'password' => $plainPassword,
                        ];
                    }

                    $newCount++;
                }
            }

            app(ActivityLogger::class)->log('student.import', null, [
                'file_name' => $this->safeFileName($fileName),
                'new_count' => $newCount,
                'updated_count' => $updatedCount,
                'error_count' => $summary['error'],
            ], $admin->id);
        });

        $credentialsPath = $credentials === [] ? null : $this->writeCredentialsFile($token, $credentials);

        $rejectedPath = null;

        if ($summary['error'] > 0) {
            $rejectedPath = $this->writeRejectedFile($token, $entries);
        }

        if ($sourcePath !== null) {
            Storage::disk('local')->delete($sourcePath);
        }

        return [
            'new' => $newCount,
            'updated' => $updatedCount,
            'rejected' => $summary['error'],
            'duplicates' => $summary['duplicates'],
            'corrected_national_ids' => $summary['corrected_national_ids'],
            'warnings' => $summary['warnings'],
            'credentials_path' => $credentialsPath,
            'rejected_path' => $rejectedPath,
            'token' => $token,
        ];
    }

    /**
     * @param  array{headers: list<string>, rows: list<array{number: int, values: array<string, string>}>}  $dataset
     * @param  array<string, mixed>  $config
     * @return array{total: int, rejected: int, duplicates: int, corrected_national_ids: int, warnings: int}
     */
    public function prepareImportPlan(
        array $dataset,
        array $config,
        bool $skipRejected,
        string $token,
        User $admin,
        string $fileName,
    ): array {
        $result = $this->evaluate($dataset, $config);
        $summary = $result['summary'];
        $entries = $result['entries'];

        if ($summary['error'] > 0 && ! $skipRejected) {
            throw new RuntimeException('ردیف خطادار وجود دارد؛ ابتدا خطاها را برطرف کنید یا گزینهٔ «ردیف‌های خطادار رد شوند» را روشن کنید.');
        }

        $importable = array_values(array_filter(
            $entries,
            fn (array $entry): bool => in_array($entry['status'], ['new', 'update'], true),
        ));

        if ($importable === []) {
            throw new RuntimeException('ردیفی برای ثبت وجود ندارد.');
        }

        $plan = [
            'admin_id' => $admin->id,
            'file_name' => $this->safeFileName($fileName),
            'importable' => $importable,
            'rejected_entries' => array_values(array_filter($entries, fn (array $entry): bool => $entry['status'] === 'error')),
            'summary' => [
                'error' => $summary['error'],
                'duplicates' => $summary['duplicates'],
                'corrected_national_ids' => $summary['corrected_national_ids'],
                'warnings' => $summary['warnings'],
            ],
            'random_password_mode' => AuthSettings::initialPasswordMode() === AuthSettings::MODE_RANDOM,
            'processed' => 0,
            'new' => 0,
            'updated' => 0,
            'credentials' => [],
        ];

        $this->storeImportPlan($token, $plan);

        return [
            'total' => count($importable),
            'rejected' => $summary['error'],
            'duplicates' => $summary['duplicates'],
            'corrected_national_ids' => $summary['corrected_national_ids'],
            'warnings' => $summary['warnings'],
        ];
    }

    /**
     * @return array{processed: int, total: int, new: int, updated: int, done: bool}
     */
    public function processImportPlanChunk(string $token, User $admin, int $chunkSize = self::IMPORT_CHUNK_SIZE): array
    {
        $plan = $this->loadImportPlan($token, $admin);
        $total = count($plan['importable']);
        $entries = array_slice($plan['importable'], $plan['processed'], max(1, $chunkSize));

        if ($entries === []) {
            return [
                'processed' => $plan['processed'],
                'total' => $total,
                'new' => $plan['new'],
                'updated' => $plan['updated'],
                'done' => true,
            ];
        }

        $isRandomPassword = (bool) $plan['random_password_mode'];
        $result = DB::transaction(function () use ($entries, $admin, $isRandomPassword): array {
            $passwordService = app(InitialPasswordService::class);
            $announcements = app(AnnouncementService::class);
            $credentials = [];
            $newCount = 0;
            $updatedCount = 0;

            foreach ($entries as $entry) {
                if ($entry['status'] === 'update') {
                    $user = User::query()->findOrFail($entry['user_id']);
                    $user->forceFill($entry['data'])->save();
                    $updatedCount++;

                    continue;
                }

                $user = User::query()->create([
                    ...$entry['data'],
                    'role' => 'student',
                    'status' => 'active',
                    'approved_at' => now(),
                    'approved_by' => $admin->id,
                    'auth_source' => 'direct',
                    'password' => Str::random(32),
                ]);

                $plainPassword = $passwordService->generate($user);
                $passwordService->apply($user, $plainPassword);
                $announcements->deliverBacklogTo($user);

                if ($isRandomPassword) {
                    $credentials[] = [
                        'student_number' => $user->student_number,
                        'password' => $plainPassword,
                    ];
                }

                $newCount++;
            }

            return [
                'new' => $newCount,
                'updated' => $updatedCount,
                'credentials' => $credentials,
            ];
        });

        $plan['processed'] += count($entries);
        $plan['new'] += $result['new'];
        $plan['updated'] += $result['updated'];
        $plan['credentials'] = [...$plan['credentials'], ...$result['credentials']];
        $this->storeImportPlan($token, $plan);

        return [
            'processed' => $plan['processed'],
            'total' => $total,
            'new' => $plan['new'],
            'updated' => $plan['updated'],
            'done' => $plan['processed'] >= $total,
        ];
    }

    /**
     * @return array{new: int, updated: int, rejected: int, duplicates: int, corrected_national_ids: int, warnings: int, credentials_path: ?string, rejected_path: ?string, token: string}
     */
    public function finishImportPlan(string $token, User $admin, ?string $sourcePath = null): array
    {
        $plan = $this->loadImportPlan($token, $admin);

        if ($plan['processed'] < count($plan['importable'])) {
            throw new RuntimeException('پردازش همهٔ ردیف‌های سالم هنوز تمام نشده است.');
        }

        DB::transaction(function () use ($plan, $admin): void {
            app(ActivityLogger::class)->log('student.import', null, [
                'file_name' => $plan['file_name'],
                'new_count' => $plan['new'],
                'updated_count' => $plan['updated'],
                'error_count' => $plan['summary']['error'],
            ], $admin->id);
        });

        $credentialsPath = $plan['credentials'] === [] ? null : $this->writeCredentialsFile($token, $plan['credentials']);
        $rejectedPath = $plan['rejected_entries'] === [] ? null : $this->writeRejectedFile($token, $plan['rejected_entries']);

        Storage::disk('local')->delete($this->importPlanPath($token));

        if ($sourcePath !== null) {
            Storage::disk('local')->delete($sourcePath);
        }

        return [
            'new' => $plan['new'],
            'updated' => $plan['updated'],
            'rejected' => $plan['summary']['error'],
            'duplicates' => $plan['summary']['duplicates'],
            'corrected_national_ids' => $plan['summary']['corrected_national_ids'],
            'warnings' => $plan['summary']['warnings'],
            'credentials_path' => $credentialsPath,
            'rejected_path' => $rejectedPath,
            'token' => $token,
        ];
    }

    public function discardImportPlan(string $token): void
    {
        Storage::disk('local')->delete($this->importPlanPath($token));
    }

    /**
     * @param  list<array{row: int, field: string, reason: string}>  $errors
     */
    public function writeErrorReport(string $token, array $errors): string
    {
        $handle = fopen('php://temp', 'r+');
        fputcsv($handle, ['ردیف', 'فیلد', 'دلیل'], ',', '"', '');

        foreach ($errors as $error) {
            fputcsv($handle, [
                $this->csvCell((string) $error['row']),
                $this->csvCell($error['field']),
                $this->csvCell($error['reason']),
            ], ',', '"', '');
        }

        rewind($handle);
        $content = stream_get_contents($handle);
        fclose($handle);

        $path = 'student-imports/output/'.$token.'-errors.csv';
        Storage::disk('local')->put($path, "\xEF\xBB\xBF".$content);

        return $path;
    }

    public function createSampleWorkbook(): string
    {
        $path = sys_get_temp_dir().'/student-import-sample-'.Str::random(8).'.xlsx';
        $writer = new XlsxWriter;
        $writer->openToFile($path);
        $writer->addRow(Row::fromValues([
            'نام و نام خانوادگی',
            'شماره دانشجویی',
            'کد ملی',
            'جنسیت',
            'موبایل',
            'نوع دوره',
        ]));
        $writer->addRow(Row::fromValues([
            'دانشجوی نمونه یک',
            '40123456',
            '1234567891',
            'مرد',
            '09123456789',
            'روزانه',
        ]));
        $writer->addRow(Row::fromValues([
            'دانشجوی نمونه دو',
            '40123457',
            '0012345678',
            'زن',
            '09121234567',
            'شبانه',
        ]));
        $writer->close();

        return $path;
    }

    public function cleanupExpiredFiles(): void
    {
        $disk = Storage::disk('local');
        $now = now();

        foreach ($disk->allFiles('student-imports') as $path) {
            $modified = $disk->lastModified($path);
            $ageHours = ($now->timestamp - $modified) / 3600;
            $keepHours = match (true) {
                str_contains($path, '-rejected') => 24 * 7,
                default => 24,
            };

            if ($ageHours >= $keepHours) {
                $disk->delete($path);
            }
        }
    }

    public function deleteImportFiles(string $sourcePath, ?string $errorPath = null): void
    {
        $disk = Storage::disk('local');
        $disk->delete($sourcePath);

        if ($errorPath !== null) {
            $disk->delete($errorPath);
        }
    }

    /**
     * @return list<list<mixed>>
     */
    private function readRawRows(string $absolutePath, string $extension, ?string $sheetName): array
    {
        if (strtolower($extension) === 'csv') {
            return $this->readCsvRows($absolutePath);
        }

        $reader = new XlsxReader($this->xlsxOptions());

        try {
            $reader->open($absolutePath);
            $selectedSheet = null;

            foreach ($reader->getSheetIterator() as $sheet) {
                if ($sheetName === null || $sheet->getName() === $sheetName) {
                    $selectedSheet = $sheet;
                    break;
                }
            }

            if ($selectedSheet === null) {
                throw new RuntimeException('برگهٔ انتخاب‌شده در فایل وجود ندارد.');
            }

            $rows = [];

            foreach ($selectedSheet->getRowIterator() as $row) {
                $rows[] = $this->rowValues($row);
            }

            return $rows;
        } catch (RuntimeException $exception) {
            throw $exception;
        } catch (Throwable $exception) {
            throw new RuntimeException('خواندن فایل اکسل ممکن نشد.', previous: $exception);
        } finally {
            $reader->close();
        }
    }

    /**
     * @return list<list<mixed>>
     */
    private function readCsvRows(string $absolutePath): array
    {
        $sample = (string) file_get_contents($absolutePath, false, null, 0, 65536);
        $encoding = mb_check_encoding($sample, 'UTF-8') ? 'UTF-8' : 'Windows-1256';
        $delimiter = $this->detectDelimiter($sample);

        $options = new CsvReaderOptions;
        $options->ENCODING = $encoding;
        $options->FIELD_DELIMITER = $delimiter;
        $options->SHOULD_PRESERVE_EMPTY_ROWS = true;

        $reader = new CsvReader($options);

        try {
            $reader->open($absolutePath);
            $rows = [];

            foreach ($reader->getSheetIterator() as $sheet) {
                foreach ($sheet->getRowIterator() as $row) {
                    $rows[] = $this->rowValues($row);
                }
            }

            return $rows;
        } catch (Throwable $exception) {
            throw new RuntimeException('خواندن فایل CSV ممکن نشد.', previous: $exception);
        } finally {
            $reader->close();
        }
    }

    /**
     * @return list<mixed>
     */
    private function rowValues(Row $row): array
    {
        return array_map(function (Cell $cell): mixed {
            $value = $cell->getValue();

            if ($value instanceof \DateTimeInterface) {
                return $value->format('Y-m-d H:i:s');
            }

            return $value;
        }, $row->getCells());
    }

    private function xlsxOptions(): XlsxReaderOptions
    {
        $options = new XlsxReaderOptions;
        $options->SHOULD_PRESERVE_EMPTY_ROWS = true;

        return $options;
    }

    private function detectDelimiter(string $sample): string
    {
        $sample = str_replace(["\r\n", "\r"], "\n", $sample);
        $lines = array_slice(array_filter(explode("\n", $sample), fn (string $line): bool => trim($line) !== ''), 0, 10);
        $candidates = [',' => 0, ';' => 0, "\t" => 0];

        foreach ($lines as $line) {
            foreach (array_keys($candidates) as $delimiter) {
                $candidates[$delimiter] += substr_count($line, $delimiter);
            }
        }

        arsort($candidates);
        $delimiter = array_key_first($candidates);

        return $candidates[$delimiter] > 0 ? $delimiter : ',';
    }

    /**
     * @param  list<mixed>  $values
     * @return list<string>
     */
    private function buildHeaders(array $values): array
    {
        $headers = [];
        $used = [];

        foreach (array_values($values) as $index => $value) {
            $header = ImportValueNormalizer::text($value);

            if ($header === '') {
                $header = 'ستون '.($index + 1);
            }

            $base = $header;
            $suffix = 2;

            while (in_array($header, $used, true)) {
                $header = $base.' ('.$suffix.')';
                $suffix++;
            }

            $used[] = $header;
            $headers[] = $header;
        }

        return $headers;
    }

    /**
     * @param  list<mixed>  $values
     */
    private function isEmptyRow(array $values): bool
    {
        foreach ($values as $value) {
            if (ImportValueNormalizer::text($value) !== '') {
                return false;
            }
        }

        return true;
    }

    /**
     * @param  array{headers: list<string>, rows: list<array{number: int, values: array<string, string>}>}  $dataset
     * @param  array<string, mixed>  $config
     * @return array{summary: array<string, mixed>, entries: list<array<string, mixed>>}
     */
    private function evaluate(array $dataset, array $config): array
    {
        $mapping = is_array($config['mapping'] ?? null) ? $config['mapping'] : [];
        $fullNameInOneColumn = (bool) ($config['full_name'] ?? false);
        $genderMode = (string) ($config['gender_mode'] ?? 'column');
        $courseTypeMode = (string) ($config['course_type_mode'] ?? 'column');
        $valueMappings = is_array($config['value_mappings'] ?? null) ? $config['value_mappings'] : [];

        $parsedRows = [];
        $seenStudentNumbers = [];
        $seenNationalIds = [];
        $studentNumbers = [];
        $nationalIds = [];

        foreach ($dataset['rows'] as $row) {
            $values = $row['values'];
            $parsed = $this->parseRow($values, $mapping, $fullNameInOneColumn, $genderMode, $courseTypeMode, $valueMappings);
            $parsed['number'] = $row['number'];
            $parsed['values'] = $values;
            $parsedRows[] = $parsed;

            if ($parsed['student_number'] !== null) {
                $studentNumbers[] = $parsed['student_number'];
            }

            if ($parsed['national_id'] !== null) {
                $nationalIds[] = $parsed['national_id'];
            }
        }

        $usersByStudentNumber = $this->usersBy('student_number', $studentNumbers);
        $usersByNationalId = $this->usersBy('national_id', $nationalIds);

        $entries = [];
        $preview = [];
        $errors = [];
        $newCount = 0;
        $updateCount = 0;
        $errorCount = 0;
        $duplicateCount = 0;
        $warningCount = 0;
        $correctedCount = 0;

        foreach ($parsedRows as $parsed) {
            $rowErrors = $parsed['errors'];
            $rowWarnings = $parsed['warnings'];

            if ($parsed['national_id_corrected']) {
                $correctedCount++;
            }

            $duplicate = false;

            if ($parsed['student_number'] !== null && isset($seenStudentNumbers[$parsed['student_number']])) {
                $duplicate = true;
            }

            if ($parsed['national_id'] !== null && isset($seenNationalIds[$parsed['national_id']])) {
                $duplicate = true;
            }

            if ($duplicate) {
                $rowErrors[] = ['field' => 'ردیف', 'reason' => 'این ردیف در فایل تکراری است؛ فقط اولین ردیف ثبت می‌شود.'];
                $duplicateCount++;
            } else {
                if ($parsed['student_number'] !== null) {
                    $seenStudentNumbers[$parsed['student_number']] = true;
                }

                if ($parsed['national_id'] !== null) {
                    $seenNationalIds[$parsed['national_id']] = true;
                }
            }

            $status = 'error';
            $userId = null;
            $data = [];

            if ($rowErrors === [] && $parsed['national_id'] !== null && $parsed['student_number'] !== null) {
                $byStudentNumber = $usersByStudentNumber[$parsed['student_number']] ?? null;
                $byNationalId = $usersByNationalId[$parsed['national_id']] ?? null;

                if ($byStudentNumber !== null && $byNationalId !== null && $byStudentNumber->id !== $byNationalId->id) {
                    $rowErrors[] = ['field' => 'هویت', 'reason' => 'تعارض: شمارهٔ دانشجویی و کد ملی به دو حساب متفاوت تعلق دارند.'];
                } elseif (($byStudentNumber ?? $byNationalId) !== null && ($byStudentNumber ?? $byNationalId)->role !== 'student') {
                    $rowErrors[] = ['field' => 'هویت', 'reason' => 'این شمارهٔ دانشجویی یا کد ملی به حساب مدیر تعلق دارد.'];
                } else {
                    $user = $byStudentNumber ?? $byNationalId;

                    if ($user !== null) {
                        $status = 'update';
                        $userId = $user->id;
                        $data = [
                            'first_name' => $parsed['first_name'],
                            'last_name' => $parsed['last_name'],
                            'course_type' => $parsed['course_type'],
                        ];

                        if (($mapping['phone'] ?? '') !== '') {
                            $data['phone'] = $parsed['phone'];
                        }
                    } else {
                        $status = 'new';
                        $data = [
                            'first_name' => $parsed['first_name'],
                            'last_name' => $parsed['last_name'],
                            'student_number' => $parsed['student_number'],
                            'national_id' => $parsed['national_id'],
                            'gender' => $parsed['gender'],
                            'phone' => ($mapping['phone'] ?? '') !== '' ? $parsed['phone'] : null,
                            'course_type' => $parsed['course_type'],
                        ];
                    }
                }
            }

            if ($rowErrors !== []) {
                $status = 'error';
            }

            if ($status === 'new') {
                $newCount++;
            } elseif ($status === 'update') {
                $updateCount++;
            } else {
                $errorCount++;
            }

            $warningCount += count($rowWarnings);

            foreach ($rowErrors as $error) {
                $errors[] = [
                    'row' => $parsed['number'],
                    'field' => $error['field'],
                    'reason' => $error['reason'],
                ];
            }

            $entry = [
                'number' => $parsed['number'],
                'status' => $status,
                'user_id' => $userId,
                'data' => $data,
                'errors' => $rowErrors,
                'warnings' => $rowWarnings,
                'values' => $parsed['values'],
                'first_name' => $parsed['first_name'],
                'last_name' => $parsed['last_name'],
                'student_number' => $parsed['student_number'],
                'national_id' => $parsed['national_id'],
            ];

            $entries[] = $entry;

            if (count($preview) < 20) {
                $preview[] = [
                    'row' => $parsed['number'],
                    'name' => trim($parsed['first_name'].' '.$parsed['last_name']) ?: '—',
                    'student_number' => $parsed['student_number'] === null ? '—' : Masker::studentNumber($parsed['student_number']),
                    'national_id' => $parsed['national_id'] === null ? '—' : Masker::nationalId($parsed['national_id']),
                    'status' => $status,
                    'reasons' => implode(' ', array_map(fn (array $error): string => $error['reason'], $rowErrors)),
                    'warnings' => implode(' ', $rowWarnings),
                ];
            }
        }

        return [
            'summary' => [
                'total' => count($parsedRows),
                'new' => $newCount,
                'updated' => $updateCount,
                'error' => $errorCount,
                'errors' => $errorCount,
                'duplicates' => $duplicateCount,
                'warnings' => $warningCount,
                'corrected_national_ids' => $correctedCount,
                'preview' => $preview,
                'error_rows' => $errors,
            ],
            'entries' => $entries,
        ];
    }

    /**
     * @param  array<string, string>  $values
     * @param  array<string, string>  $mapping
     * @param  array<string, array<string, string>>  $valueMappings
     * @return array<string, mixed>
     */
    private function parseRow(
        array $values,
        array $mapping,
        bool $fullNameInOneColumn,
        string $genderMode,
        string $courseTypeMode,
        array $valueMappings,
    ): array {
        $errors = [];
        $warnings = [];

        $firstHeader = $mapping['first_name'] ?? null;
        $lastHeader = $mapping['last_name'] ?? null;

        if ($fullNameInOneColumn) {
            $fullName = $this->value($values, $mapping['full_name'] ?? null);
            $name = ImportValueNormalizer::splitFullName($fullName);
            $firstName = $name['first_name'];
            $lastName = $name['last_name'];
        } else {
            $firstName = ImportValueNormalizer::text($this->value($values, $firstHeader));
            $lastName = ImportValueNormalizer::text($this->value($values, $lastHeader));
        }

        if ($firstName === '') {
            $errors[] = ['field' => 'نام', 'reason' => 'نام خالی است.'];
        }

        if ($lastName === '') {
            $errors[] = ['field' => 'نام خانوادگی', 'reason' => 'نام خانوادگی خالی است.'];
        }

        $studentNumber = ImportValueNormalizer::studentNumber($this->value($values, $mapping['student_number'] ?? null));

        if ($studentNumber['reason'] !== null) {
            $errors[] = ['field' => 'شمارهٔ دانشجویی', 'reason' => $studentNumber['reason']];
        }

        $nationalId = ImportValueNormalizer::nationalId($this->value($values, $mapping['national_id'] ?? null));

        if ($nationalId['reason'] !== null) {
            $errors[] = ['field' => 'کد ملی', 'reason' => $nationalId['reason']];
        }

        $phone = ImportValueNormalizer::phone($this->value($values, $mapping['phone'] ?? null));

        if ($phone['warning'] !== null) {
            $warnings[] = $phone['warning'];
        }

        $gender = match ($genderMode) {
            'male' => 'male',
            'female' => 'female',
            default => $this->mappedValue(
                $values,
                $mapping['gender'] ?? null,
                'جنسیت',
                'gender',
                $valueMappings,
                $errors,
                fn (string $value): ?string => ImportValueNormalizer::gender($value),
            ),
        };

        $courseType = match ($courseTypeMode) {
            'daily' => 'daily',
            'evening' => 'evening',
            default => $this->mappedValue(
                $values,
                $mapping['course_type'] ?? null,
                'نوع دوره',
                'course_type',
                $valueMappings,
                $errors,
                fn (string $value): ?string => ImportValueNormalizer::courseType($value),
            ),
        };

        return [
            'first_name' => $firstName,
            'last_name' => $lastName,
            'student_number' => $studentNumber['value'],
            'national_id' => $nationalId['value'],
            'national_id_corrected' => $nationalId['corrected'],
            'phone' => $phone['value'],
            'gender' => $gender,
            'course_type' => $courseType,
            'errors' => $errors,
            'warnings' => $warnings,
        ];
    }

    /**
     * @param  array<string, string>  $values
     * @param  array<string, array<string, string>>  $valueMappings
     * @param  list<array{field: string, reason: string}>  $errors
     */
    private function mappedValue(
        array $values,
        ?string $header,
        string $label,
        string $key,
        array $valueMappings,
        array &$errors,
        callable $fallback,
    ): ?string {
        $raw = $this->value($values, $header);

        if ($raw === '') {
            $errors[] = ['field' => $label, 'reason' => $label.' خالی است.'];

            return null;
        }

        $hasExplicitMapping = array_key_exists($raw, $valueMappings[$key] ?? []);
        $mapped = $valueMappings[$key][$raw] ?? null;

        if ($mapped === 'ignore') {
            $errors[] = ['field' => $label, 'reason' => 'مقدار «'.$raw.'» برای '.$label.' نادیده گرفته شده است.'];

            return null;
        }

        if ($hasExplicitMapping && ! in_array($mapped, ['male', 'female', 'daily', 'evening'], true)) {
            $errors[] = ['field' => $label, 'reason' => 'مقدار «'.$raw.'» برای '.$label.' نگاشت نشده است.'];

            return null;
        }

        $mapped = in_array($mapped, ['male', 'female', 'daily', 'evening'], true) ? $mapped : $fallback($raw);

        if ($mapped === null) {
            $errors[] = ['field' => $label, 'reason' => 'مقدار «'.$raw.'» برای '.$label.' نگاشت نشده است.'];

            return null;
        }

        return $mapped;
    }

    /**
     * @param  array<string, string>  $values
     */
    private function value(array $values, ?string $header): string
    {
        if ($header === null || $header === '') {
            return '';
        }

        return trim((string) ($values[$header] ?? ''));
    }

    /**
     * @param  list<string>  $values
     * @return array<string, User>
     */
    private function usersBy(string $column, array $values): array
    {
        $values = array_values(array_unique(array_filter($values)));

        if ($values === []) {
            return [];
        }

        $users = [];

        foreach (array_chunk($values, 500) as $chunk) {
            User::query()
                ->whereIn($column, $chunk)
                ->get()
                ->each(function (User $user) use ($column, &$users): void {
                    $users[(string) $user->{$column}] = $user;
                });
        }

        return $users;
    }

    /**
     * @param  list<array{student_number: string, password: string}>  $credentials
     */
    private function writeCredentialsFile(string $token, array $credentials): string
    {
        $handle = fopen('php://temp', 'r+');
        fputcsv($handle, ['شمارهٔ دانشجویی', 'رمز اولیه'], ',', '"', '');

        foreach ($credentials as $credential) {
            fputcsv($handle, [
                $this->csvCell($credential['student_number']),
                $this->csvCell($credential['password']),
            ], ',', '"', '');
        }

        rewind($handle);
        $content = stream_get_contents($handle);
        fclose($handle);

        $path = 'student-imports/output/'.$token.'-credentials.csv';
        Storage::disk('local')->put($path, "\xEF\xBB\xBF".$content);

        return $path;
    }

    /**
     * @param  list<array<string, mixed>>  $entries
     */
    private function writeRejectedFile(string $token, array $entries): string
    {
        $handle = fopen('php://temp', 'r+');
        fputcsv($handle, ['ردیف', 'نام', 'نام خانوادگی', 'شمارهٔ دانشجویی', 'کد ملی', 'دلیل'], ',', '"', '');

        foreach ($entries as $entry) {
            if ($entry['status'] !== 'error') {
                continue;
            }

            fputcsv($handle, [
                $this->csvCell((string) $entry['number']),
                $this->csvCell((string) $entry['first_name']),
                $this->csvCell((string) $entry['last_name']),
                $this->csvCell((string) $entry['student_number']),
                $this->csvCell((string) $entry['national_id']),
                $this->csvCell(implode(' ', array_map(fn (array $error): string => $error['reason'], $entry['errors']))),
            ], ',', '"', '');
        }

        rewind($handle);
        $content = stream_get_contents($handle);
        fclose($handle);

        $path = 'student-imports/output/'.$token.'-rejected.csv';
        Storage::disk('local')->put($path, "\xEF\xBB\xBF".$content);

        return $path;
    }

    /**
     * @param  array<string, mixed>  $plan
     */
    private function storeImportPlan(string $token, array $plan): void
    {
        $path = $this->importPlanPath($token);
        $contents = Crypt::encryptString(json_encode($plan, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE));

        if (! Storage::disk('local')->put($path, $contents)) {
            throw new RuntimeException('ذخیرهٔ موقت وضعیت ایمپورت ممکن نشد.');
        }
    }

    /**
     * @return array{admin_id: int, file_name: string, importable: list<array<string, mixed>>, rejected_entries: list<array<string, mixed>>, summary: array{error: int, duplicates: int, corrected_national_ids: int, warnings: int}, processed: int, new: int, updated: int, credentials: list<array{student_number: string, password: string}>}
     */
    private function loadImportPlan(string $token, User $admin): array
    {
        if (! Str::isUuid($token)) {
            throw new RuntimeException('شناسهٔ ایمپورت معتبر نیست.');
        }

        $path = $this->importPlanPath($token);

        if (! Storage::disk('local')->exists($path)) {
            throw new RuntimeException('وضعیت موقت ایمپورت پیدا نشد؛ لطفاً فرایند را از ابتدا آغاز کنید.');
        }

        try {
            $plan = json_decode(Crypt::decryptString(Storage::disk('local')->get($path)), true, flags: JSON_THROW_ON_ERROR);
        } catch (DecryptException|\JsonException $exception) {
            throw new RuntimeException('فایل موقت ایمپورت قابل خواندن نیست؛ لطفاً فرایند را از ابتدا آغاز کنید.', previous: $exception);
        }

        if (! is_array($plan) || (int) ($plan['admin_id'] ?? 0) !== $admin->id) {
            throw new RuntimeException('به این فرایند ایمپورت دسترسی ندارید.');
        }

        return $plan;
    }

    private function importPlanPath(string $token): string
    {
        return 'student-imports/'.$token.'.plan';
    }

    private function csvCell(string $value): string
    {
        return preg_match('/^[=+\-@]/', $value) === 1 ? "'".$value : $value;
    }

    private function safeFileName(string $name): string
    {
        $name = basename(str_replace('\\', '/', $name));
        $name = preg_replace('/[\x00-\x1F\x7F]/u', '', $name) ?? '';
        $name = ImportValueNormalizer::text($name);

        return mb_substr($name, 0, 120);
    }
}
