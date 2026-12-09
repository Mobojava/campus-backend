<x-filament-panels::page>
    @php
        $steps = [
            1 => 'فایل',
            2 => 'نگاشت ستون‌ها',
            3 => 'نگاشت مقادیر',
            4 => 'پیش‌نمایش',
            5 => 'نتیجه',
        ];

        $fields = [
            'first_name' => ['label' => 'نام', 'required' => true],
            'last_name' => ['label' => 'نام خانوادگی', 'required' => true],
            'student_number' => ['label' => 'شمارهٔ دانشجویی', 'required' => true],
            'national_id' => ['label' => 'کد ملی', 'required' => true],
            'gender' => ['label' => 'جنسیت', 'required' => false],
            'phone' => ['label' => 'شمارهٔ همراه', 'required' => false],
            'course_type' => ['label' => 'نوع دوره', 'required' => false],
        ];

        $statusLabels = [
            'new' => ['label' => 'جدید', 'color' => 'success'],
            'update' => ['label' => 'به‌روزرسانی', 'color' => 'info'],
            'error' => ['label' => 'خطا', 'color' => 'danger'],
        ];

        $duplicateWarnings = $this->duplicateMappingHeaders();
    @endphp

    <div dir="rtl" class="space-y-6 text-right">
        <nav aria-label="مراحل ایمپورت" class="rounded-2xl border border-gray-200 bg-white p-3 shadow-sm dark:border-gray-800 dark:bg-gray-900">
            <ol class="grid grid-cols-2 gap-2 sm:grid-cols-5">
                @foreach ($steps as $number => $label)
                    <li @class([
                        'flex items-center gap-2 rounded-xl px-3 py-2 text-xs font-semibold sm:text-sm',
                        'bg-primary-600 text-white' => $step === $number,
                        'bg-primary-50 text-primary-700 dark:bg-primary-950/50 dark:text-primary-300' => $step > $number,
                        'bg-gray-100 text-gray-500 dark:bg-gray-800 dark:text-gray-400' => $step < $number,
                    ])>
                        <span class="flex h-6 w-6 shrink-0 items-center justify-center rounded-full border border-current text-xs">{{ $number }}</span>
                        <span>{{ $label }}</span>
                    </li>
                @endforeach
            </ol>
        </nav>

        @if ($errors->any())
            <div class="rounded-2xl border border-red-300 bg-red-50 p-4 text-sm text-red-800 dark:border-red-800 dark:bg-red-950/40 dark:text-red-200">
                <p class="mb-1 font-bold">لطفاً موارد زیر را بررسی کنید:</p>
                <ul class="list-inside list-disc space-y-1">
                    @foreach ($errors->all() as $message)
                        <li>{{ $message }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        @if ($step === 1)
            <x-filament::section
                heading="مرحلهٔ ۱ — انتخاب فایل"
                description="فایل xlsx یا csv را بارگذاری کنید؛ نام و ترتیب ستون‌ها اهمیت ندارد. در مرحلهٔ بعد خودتان مشخص می‌کنید کدام ستون نام، نام خانوادگی، کد ملی، شمارهٔ دانشجویی و تلفن است. برای فایل‌های xls ابتدا آن را با فرمت xlsx ذخیره کنید."
                icon="heroicon-o-arrow-up-tray"
            >
                <div class="space-y-5">
                    <div class="rounded-2xl border border-dashed border-primary-300 bg-primary-50/60 p-5 dark:border-primary-700 dark:bg-primary-950/20 sm:p-8">
                        <input
                            id="student-import-file"
                            type="file"
                            wire:model="file"
                            accept=".xlsx,.csv,.xls"
                            class="peer sr-only"
                        >
                        <label for="student-import-file" class="flex cursor-pointer flex-col items-center justify-center gap-4 rounded-xl px-4 py-6 text-center outline-none transition hover:bg-white/70 focus-within:ring-2 focus-within:ring-primary-500 dark:hover:bg-gray-900/60">
                            <span class="flex size-16 items-center justify-center rounded-2xl bg-white text-primary-600 shadow-sm ring-1 ring-primary-200 dark:bg-gray-900 dark:text-primary-300 dark:ring-primary-800">
                                <x-filament::icon icon="heroicon-o-cloud-arrow-up" class="size-8" />
                            </span>
                            <span class="space-y-1">
                                <span class="block text-base font-bold text-gray-900 dark:text-white">برای انتخاب فایل کلیک کنید</span>
                                <span class="block text-sm text-gray-600 dark:text-gray-300">فایل اکسل یا CSV را از رایانه انتخاب کنید</span>
                            </span>
                            <span class="rounded-lg bg-primary-600 px-4 py-2 text-sm font-semibold text-white shadow-sm">انتخاب فایل</span>
                        </label>
                        <div wire:loading wire:target="file" class="mt-4 flex items-center justify-center gap-2 rounded-xl bg-white p-3 text-sm font-medium text-primary-700 dark:bg-gray-900 dark:text-primary-300">
                            <x-filament::icon icon="heroicon-o-arrow-path" class="size-5 animate-spin" />
                            در حال بارگذاری و بررسی فایل…
                        </div>
                        @if ($file !== null && $extension !== '')
                            <div class="mt-4 flex items-center gap-3 rounded-xl border border-success-200 bg-white p-3 dark:border-success-800 dark:bg-gray-900">
                                <span class="flex size-10 shrink-0 items-center justify-center rounded-lg bg-success-50 text-success-600 dark:bg-success-950/40 dark:text-success-300">
                                    <x-filament::icon icon="heroicon-o-document-check" class="size-5" />
                                </span>
                                <span class="min-w-0">
                                    <span class="block truncate text-sm font-semibold text-gray-900 dark:text-white">{{ $originalName !== '' ? $originalName : $file->getClientOriginalName() }}</span>
                                    <span class="block text-xs text-success-700 dark:text-success-300">فایل آمادهٔ بررسی است</span>
                                </span>
                            </div>
                        @endif
                        <div class="mt-4 flex flex-wrap items-center justify-center gap-2 text-xs text-gray-600 dark:text-gray-400">
                            <span class="rounded-full bg-white px-3 py-1 dark:bg-gray-900">Excel: xlsx</span>
                            <span class="rounded-full bg-white px-3 py-1 dark:bg-gray-900">CSV</span>
                            <span class="rounded-full bg-white px-3 py-1 dark:bg-gray-900">حداکثر ۱۰ مگابایت</span>
                        </div>
                        <p class="mt-3 text-center text-xs text-gray-500 dark:text-gray-400">
                            حداکثر ۲۰٬۰۰۰ ردیف. فایل فقط برای پردازش در فضای خصوصی ذخیره و پس از پایان پاک می‌شود.
                        </p>
                        @error('file')
                            <p class="mt-3 rounded-lg bg-danger-50 p-3 text-center text-sm font-medium text-danger-700 dark:bg-danger-950/40 dark:text-danger-300">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="flex flex-wrap items-center gap-3">
                        <x-filament::button
                            tag="a"
                            href="{{ $this->sampleUrl() }}"
                            :spa-mode="false"
                            color="gray"
                            icon="heroicon-o-arrow-down-tray"
                        >
                            دانلود فایل نمونه
                        </x-filament::button>
                        <span class="text-xs text-gray-500 dark:text-gray-400">فایل نمونه فقط برای آشنایی با ساختار است و داده‌های آن واقعی نیست.</span>
                    </div>

                    @if ($file !== null)
                        <div class="grid gap-4 sm:grid-cols-2">
                            <div>
                                <label for="student-import-sheet" class="mb-1 block text-sm font-semibold text-gray-800 dark:text-gray-200">شیت</label>
                                <x-filament::input.wrapper>
                                    <x-filament::input.select id="student-import-sheet" wire:model="selectedSheet" :disabled="count($sheets) <= 1">
                                        @foreach ($sheets as $sheet)
                                            <option value="{{ $sheet }}">{{ $sheet }}</option>
                                        @endforeach
                                    </x-filament::input.select>
                                </x-filament::input.wrapper>
                                <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">برای CSV فقط یک شیت وجود دارد.</p>
                            </div>

                            <div>
                                <label for="student-import-header-row" class="mb-1 block text-sm font-semibold text-gray-800 dark:text-gray-200">شمارهٔ ردیف سرتیتر</label>
                                <x-filament::input.wrapper>
                                    <x-filament::input
                                        id="student-import-header-row"
                                        type="number"
                                        min="1"
                                        dir="ltr"
                                        wire:model="headerRow"
                                    />
                                </x-filament::input.wrapper>
                                <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">اگر بالای جدول عنوان یا لوگو دارید، شمارهٔ ردیفی که نام ستون‌ها در آن است را وارد کنید.</p>
                                @error('headerRow')
                                    <p class="mt-1 text-sm font-medium text-red-600 dark:text-red-400">{{ $message }}</p>
                                @enderror
                            </div>
                        </div>

                        <div class="grid gap-4 sm:grid-cols-2">
                            <div>
                                <label for="student-import-gender-mode" class="mb-1 block text-sm font-semibold text-gray-800 dark:text-gray-200">جنسیت در فایل</label>
                                <x-filament::input.wrapper>
                                    <x-filament::input.select id="student-import-gender-mode" wire:model="genderMode">
                                        <option value="column">از یک ستون خوانده شود</option>
                                        <option value="male">همهٔ ردیف‌ها مرد</option>
                                        <option value="female">همهٔ ردیف‌ها زن</option>
                                    </x-filament::input.select>
                                </x-filament::input.wrapper>
                            </div>

                            <div>
                                <label for="student-import-course-mode" class="mb-1 block text-sm font-semibold text-gray-800 dark:text-gray-200">نوع دوره در فایل</label>
                                <x-filament::input.wrapper>
                                    <x-filament::input.select id="student-import-course-mode" wire:model="courseTypeMode">
                                        <option value="column">از یک ستون خوانده شود</option>
                                        <option value="daily">همهٔ ردیف‌ها روزانه</option>
                                        <option value="evening">همهٔ ردیف‌ها نوبت دوم</option>
                                    </x-filament::input.select>
                                </x-filament::input.wrapper>
                            </div>
                        </div>
                    @endif
                </div>

                <x-slot name="footer">
                    <div class="flex flex-wrap justify-end gap-3">
                        <x-filament::button wire:click="continueFromFile" wire:loading.attr="disabled" icon="heroicon-o-arrow-left">
                            ادامه به نگاشت ستون‌ها
                        </x-filament::button>
                    </div>
                </x-slot>
            </x-filament::section>
        @endif

        @if ($step === 2)
            <x-filament::section
                heading="مرحلهٔ ۲ — نگاشت ستون‌ها"
                description="هر فیلد سامانه را به ستون مناسب همان فایل وصل کنید؛ نام سرتیترها هرچه باشد مشکلی ندارد. حدس اولیه بر اساس نام سرتیترها انجام شده است و هر زمان قابل تغییر است."
                icon="heroicon-o-table-cells"
            >
                <div class="space-y-5">
                    @if ($savedPatterns !== [])
                        <div class="grid gap-3 rounded-xl border border-gray-200 bg-gray-50 p-4 dark:border-gray-700 dark:bg-gray-950/40 sm:grid-cols-[1fr_auto]">
                            <div>
                                <label for="student-import-pattern" class="mb-1 block text-sm font-semibold text-gray-800 dark:text-gray-200">بارگذاری الگوی نگاشت</label>
                                <x-filament::input.wrapper>
                                    <x-filament::input.select id="student-import-pattern" wire:model="selectedPattern">
                                        <option value="">الگو را انتخاب کنید</option>
                                        @foreach ($savedPatterns as $pattern)
                                            <option value="{{ $pattern }}">{{ $pattern }}</option>
                                        @endforeach
                                    </x-filament::input.select>
                                </x-filament::input.wrapper>
                                <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">الگو با نام سرتیترها تطبیق داده می‌شود، نه ترتیب ستون‌ها.</p>
                            </div>
                            <div class="flex items-end">
                                <x-filament::button wire:click="applyPattern" color="gray" icon="heroicon-o-arrow-path">
                                    اعمال الگو
                                </x-filament::button>
                            </div>
                        </div>
                    @endif

                    <label for="student-import-full-name" class="flex items-start gap-2 text-sm font-semibold text-gray-800 dark:text-gray-200">
                        <x-filament::input.checkbox
                            id="student-import-full-name"
                            wire:model.live="fullNameInOneColumn"
                        />
                        <span>نام و نام خانوادگی در یک ستون است</span>
                    </label>
                    <p class="text-xs text-gray-500 dark:text-gray-400">
                        با فعال کردن این گزینه، کلمهٔ اول نام و بقیهٔ متن نام خانوادگی در نظر گرفته می‌شود. این روش «تقریبی» است و ممکن است برای نام‌های چندجزئی یا ترتیب متفاوت درست نباشد.
                    </p>

                    <div class="space-y-4">
                        @if ($fullNameInOneColumn)
                            <div class="rounded-xl border border-gray-200 p-3 dark:border-gray-700">
                                <label for="mapping-full_name" class="mb-1 block text-sm font-semibold text-gray-800 dark:text-gray-200">
                                    نام کامل <span class="text-red-600">*</span>
                                </label>
                                <x-filament::input.wrapper>
                                    <x-filament::input.select id="mapping-full_name" wire:model.live="mapping.full_name">
                                        <option value="">ستونی وجود ندارد</option>
                                        @foreach ($headers as $header)
                                            <option value="{{ $header }}">
                                                {{ $header }}@if (($headerSamples[$header][0] ?? '') !== '') — نمونه: {{ \Illuminate\Support\Str::limit($headerSamples[$header][0], 30) }}@endif
                                            </option>
                                        @endforeach
                                    </x-filament::input.select>
                                </x-filament::input.wrapper>
                                @error('mapping.full_name')
                                    <p class="mt-1 text-sm font-medium text-red-600 dark:text-red-400">{{ $message }}</p>
                                @enderror
                                @if (($mapping['full_name'] ?? '') !== '')
                                    <p class="mt-2 text-xs text-gray-500 dark:text-gray-400">
                                        نمونه‌ها:
                                        @foreach (array_slice($headerSamples[$mapping['full_name']] ?? [], 0, 5) as $sample)
                                            <span class="mx-1 inline-block rounded bg-gray-100 px-2 py-0.5 text-gray-700 dark:bg-gray-800 dark:text-gray-200">{{ $sample }}</span>
                                        @endforeach
                                    </p>
                                @endif
                            </div>
                        @else
                            @foreach (['first_name', 'last_name'] as $field)
                                @include('filament.resources.users.pages.partials.import-mapping-field', [
                                    'field' => $field,
                                    'label' => $fields[$field]['label'],
                                    'required' => true,
                                    'headers' => $headers,
                                    'mapping' => $mapping,
                                    'headerSamples' => $headerSamples,
                                ])
                            @endforeach
                        @endif

                        @foreach (['student_number', 'national_id'] as $field)
                            @include('filament.resources.users.pages.partials.import-mapping-field', [
                                'field' => $field,
                                'label' => $fields[$field]['label'],
                                'required' => true,
                                'headers' => $headers,
                                'mapping' => $mapping,
                                'headerSamples' => $headerSamples,
                            ])
                        @endforeach

                        @if ($genderMode === 'column')
                            @include('filament.resources.users.pages.partials.import-mapping-field', [
                                'field' => 'gender',
                                'label' => 'جنسیت',
                                'required' => false,
                                'headers' => $headers,
                                'mapping' => $mapping,
                                'headerSamples' => $headerSamples,
                            ])
                        @endif

                        @include('filament.resources.users.pages.partials.import-mapping-field', [
                            'field' => 'phone',
                            'label' => 'شمارهٔ همراه',
                            'required' => false,
                            'headers' => $headers,
                            'mapping' => $mapping,
                            'headerSamples' => $headerSamples,
                        ])

                        @if ($courseTypeMode === 'column')
                            @include('filament.resources.users.pages.partials.import-mapping-field', [
                                'field' => 'course_type',
                                'label' => 'نوع دوره',
                                'required' => false,
                                'headers' => $headers,
                                'mapping' => $mapping,
                                'headerSamples' => $headerSamples,
                            ])
                        @endif
                    </div>

                    @if ($duplicateWarnings !== [])
                        <x-filament::callout color="warning" icon="heroicon-o-exclamation-triangle" heading="یک ستون برای بیش از یک فیلد انتخاب شده است">
                            @foreach ($duplicateWarnings as $warning)
                                <p class="text-sm">{{ $warning }}</p>
                            @endforeach
                            <p class="mt-1 text-xs">از ستون مشترک برای دو فیلد مختلف استفاده نکنید، مگر اینکه واقعاً یک مقدار برای هر دو لازم است.</p>
                        </x-filament::callout>
                    @endif

                    <div class="grid gap-3 rounded-xl border border-gray-200 bg-gray-50 p-4 dark:border-gray-700 dark:bg-gray-950/40 sm:grid-cols-[1fr_auto]">
                        <div>
                            <label for="student-import-pattern-name" class="mb-1 block text-sm font-semibold text-gray-800 dark:text-gray-200">ذخیرهٔ این نگاشت به‌عنوان الگو</label>
                            <x-filament::input.wrapper>
                                <x-filament::input
                                    id="student-import-pattern-name"
                                    type="text"
                                    maxlength="80"
                                    placeholder="مثلاً فایل آموزش"
                                    wire:model="patternName"
                                />
                            </x-filament::input.wrapper>
                            @error('patternName')
                                <p class="mt-1 text-sm font-medium text-red-600 dark:text-red-400">{{ $message }}</p>
                            @enderror
                        </div>
                        <div class="flex items-end">
                            <x-filament::button wire:click="savePattern" color="gray" icon="heroicon-o-bookmark">
                                ذخیرهٔ الگو
                            </x-filament::button>
                        </div>
                    </div>
                </div>

                <x-slot name="footer">
                    <div class="flex flex-wrap justify-between gap-3">
                        <x-filament::button wire:click="goBack" color="gray" icon="heroicon-o-arrow-right">مرحلهٔ قبل</x-filament::button>
                        <x-filament::button wire:click="continueFromMapping" icon="heroicon-o-arrow-left">ادامه به نگاشت مقادیر</x-filament::button>
                    </div>
                </x-slot>
            </x-filament::section>
        @endif

        @if ($step === 3)
            <x-filament::section
                heading="مرحلهٔ ۳ — نگاشت مقادیر"
                description="مقادیر موجود در فایل را به معنی درست در سامانه وصل کنید. هر مقدار بدون نگاشت، آن ردیف را خطادار می‌کند."
                icon="heroicon-o-adjustments-horizontal"
            >
                <div class="space-y-6">
                    @if ($genderMode === 'column')
                        <div>
                            <h3 class="mb-3 text-sm font-bold text-gray-900 dark:text-white">جنسیت</h3>
                            @if ($genderValues === [])
                                <p class="rounded-xl bg-gray-100 px-3 py-2 text-sm text-gray-600 dark:bg-gray-800 dark:text-gray-300">مقدار غیرخالی در ستون جنسیت پیدا نشد. اگر ستون اشتباه است به مرحلهٔ قبل برگردید.</p>
                            @else
                                <div class="grid gap-3 md:grid-cols-2 xl:grid-cols-3">
                                    @foreach ($genderValues as $value)
                                        <div class="rounded-xl border border-gray-200 p-3 dark:border-gray-700">
                                            <p class="mb-2 break-all text-sm font-semibold text-gray-900 dark:text-white">{{ $value }}</p>
                                            <x-filament::input.wrapper>
                                                <x-filament::input.select wire:model="genderMappings.{{ $value }}">
                                                    <option value="">نامشخص — ردیف خطا</option>
                                                    <option value="male">مرد</option>
                                                    <option value="female">زن</option>
                                                    <option value="ignore">نادیده بگیر</option>
                                                </x-filament::input.select>
                                            </x-filament::input.wrapper>
                                        </div>
                                    @endforeach
                                </div>
                            @endif
                        </div>
                    @endif

                    @if ($courseTypeMode === 'column')
                        <div>
                            <h3 class="mb-3 text-sm font-bold text-gray-900 dark:text-white">نوع دوره</h3>
                            @if ($courseTypeValues === [])
                                <p class="rounded-xl bg-gray-100 px-3 py-2 text-sm text-gray-600 dark:bg-gray-800 dark:text-gray-300">مقدار غیرخالی در ستون نوع دوره پیدا نشد. اگر ستون اشتباه است به مرحلهٔ قبل برگردید.</p>
                            @else
                                <div class="grid gap-3 md:grid-cols-2 xl:grid-cols-3">
                                    @foreach ($courseTypeValues as $value)
                                        <div class="rounded-xl border border-gray-200 p-3 dark:border-gray-700">
                                            <p class="mb-2 break-all text-sm font-semibold text-gray-900 dark:text-white">{{ $value }}</p>
                                            <x-filament::input.wrapper>
                                                <x-filament::input.select wire:model="courseTypeMappings.{{ $value }}">
                                                    <option value="">نامشخص — ردیف خطا</option>
                                                    <option value="daily">روزانه</option>
                                                    <option value="evening">نوبت دوم</option>
                                                    <option value="ignore">نادیده بگیر</option>
                                                </x-filament::input.select>
                                            </x-filament::input.wrapper>
                                        </div>
                                    @endforeach
                                </div>
                            @endif
                        </div>
                    @endif

                    <x-filament::callout color="info" icon="heroicon-o-information-circle">
                        <p class="text-sm">«نادیده بگیر» یعنی این مقدار خاص پذیرفته نمی‌شود و ردیفش خطادار ثبت می‌شود؛ از آن برای مقادیر ناخواسته یا تکراری استفاده کنید. حداکثر ۲۰۰ مقدار یکتا برای هر فیلد نمایش داده می‌شود.</p>
                    </x-filament::callout>
                </div>

                <x-slot name="footer">
                    <div class="flex flex-wrap justify-between gap-3">
                        <x-filament::button wire:click="goBack" color="gray" icon="heroicon-o-arrow-right">مرحلهٔ قبل</x-filament::button>
                        <x-filament::button wire:click="continueFromValues" icon="heroicon-o-arrow-left">ادامه به پیش‌نمایش</x-filament::button>
                    </div>
                </x-slot>
            </x-filament::section>
        @endif

        @if ($step === 4)
            <x-filament::section
                heading="مرحلهٔ ۴ — پیش‌نمایش و بررسی"
                description="در این مرحله هیچ داده‌ای در پایگاه داده نوشته نمی‌شود. فقط نتیجهٔ نگاشت و اعتبارسنجی نمایش داده می‌شود."
                icon="heroicon-o-eye"
            >
                <div class="space-y-6">
                    <div class="grid grid-cols-2 gap-3 lg:grid-cols-6">
                        @foreach ([
                            ['label' => 'کل ردیف‌ها', 'value' => $preview['total'] ?? 0, 'color' => 'gray'],
                            ['label' => 'حساب جدید', 'value' => $preview['new'] ?? 0, 'color' => 'success'],
                            ['label' => 'به‌روزرسانی', 'value' => $preview['updated'] ?? 0, 'color' => 'info'],
                            ['label' => 'خطادار', 'value' => $preview['error'] ?? 0, 'color' => 'danger'],
                            ['label' => 'تکراری در فایل', 'value' => $preview['duplicates'] ?? 0, 'color' => 'warning'],
                            ['label' => 'کد ملی اصلاح‌شده', 'value' => $preview['corrected_national_ids'] ?? 0, 'color' => 'primary'],
                        ] as $card)
                            <div class="rounded-xl border border-gray-200 bg-white p-3 text-center dark:border-gray-800 dark:bg-gray-900">
                                <p class="text-xs text-gray-500 dark:text-gray-400">{{ $card['label'] }}</p>
                                <p @class([
                                    'mt-1 text-2xl font-black',
                                    'text-gray-900 dark:text-white' => $card['color'] === 'gray',
                                    'text-success-600 dark:text-success-400' => $card['color'] === 'success',
                                    'text-info-600 dark:text-info-400' => $card['color'] === 'info',
                                    'text-danger-600 dark:text-danger-400' => $card['color'] === 'danger',
                                    'text-warning-600 dark:text-warning-400' => $card['color'] === 'warning',
                                    'text-primary-600 dark:text-primary-400' => $card['color'] === 'primary',
                                ])>{{ number_format($card['value']) }}</p>
                            </div>
                        @endforeach
                    </div>

                    @if (($preview['warnings'] ?? 0) > 0)
                        <x-filament::callout color="warning" icon="heroicon-o-exclamation-triangle">
                            <p class="text-sm">{{ number_format($preview['warnings']) }} هشدار در شمارهٔ همراه وجود دارد. ردیف‌ها ثبت می‌شوند اما شمارهٔ همراه نامعتبر خالی می‌ماند.</p>
                        </x-filament::callout>
                    @endif

                    <div>
                        <h3 class="mb-2 text-sm font-bold text-gray-900 dark:text-white">۲۰ ردیف اول</h3>
                        <div class="overflow-x-auto rounded-xl border border-gray-200 dark:border-gray-800">
                            <table class="w-full min-w-[46rem] divide-y divide-gray-200 text-sm dark:divide-gray-800">
                                <thead class="bg-gray-50 text-xs font-semibold text-gray-600 dark:bg-gray-900 dark:text-gray-300">
                                    <tr>
                                        <th class="px-3 py-2 text-right">ردیف</th>
                                        <th class="px-3 py-2 text-right">نام</th>
                                        <th class="px-3 py-2 text-right">شمارهٔ دانشجویی</th>
                                        <th class="px-3 py-2 text-right">کد ملی</th>
                                        <th class="px-3 py-2 text-right">وضعیت</th>
                                        <th class="px-3 py-2 text-right">پیام</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-gray-100 bg-white dark:divide-gray-800 dark:bg-gray-950">
                                    @forelse ($preview['preview'] ?? [] as $row)
                                        @php($status = $statusLabels[$row['status']] ?? ['label' => $row['status'], 'color' => 'gray'])
                                        <tr>
                                            <td class="whitespace-nowrap px-3 py-2 text-gray-500 dark:text-gray-400">{{ number_format($row['row']) }}</td>
                                            <td class="px-3 py-2 font-medium text-gray-900 dark:text-white">{{ $row['name'] }}</td>
                                            <td class="whitespace-nowrap px-3 py-2 text-gray-700 dark:text-gray-200" dir="ltr">{{ $row['student_number'] }}</td>
                                            <td class="whitespace-nowrap px-3 py-2 text-gray-700 dark:text-gray-200" dir="ltr">{{ $row['national_id'] }}</td>
                                            <td class="whitespace-nowrap px-3 py-2">
                                                <x-filament::badge :color="$status['color']">{{ $status['label'] }}</x-filament::badge>
                                            </td>
                                            <td class="px-3 py-2 text-xs text-gray-600 dark:text-gray-300">
                                                {{ trim($row['reasons'].' '.$row['warnings']) ?: '—' }}
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="6" class="px-3 py-6 text-center text-gray-500 dark:text-gray-400">ردیفی برای نمایش نیست.</td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>

                    @if (($preview['error'] ?? 0) > 0)
                        <div class="rounded-xl border border-red-200 bg-red-50 p-4 dark:border-red-900 dark:bg-red-950/30">
                            <div class="flex flex-wrap items-center justify-between gap-3">
                                <div>
                                    <h3 class="text-sm font-bold text-red-800 dark:text-red-200">ردیف‌های خطادار</h3>
                                    <p class="mt-1 text-xs text-red-700 dark:text-red-300">فهرست کامل ({{ number_format($preview['error_rows_total'] ?? 0) }} خطا) قابل دانلود است. فایل گزارش فقط شمارهٔ ردیف، نام فیلد و دلیل را دارد و دادهٔ هویتی ندارد.</p>
                                </div>
                                @if ($this->errorReportUrl() !== null)
                                    <x-filament::button tag="a" href="{{ $this->errorReportUrl() }}" :spa-mode="false" color="danger" icon="heroicon-o-arrow-down-tray">
                                        دانلود فهرست خطاها
                                    </x-filament::button>
                                @endif
                            </div>

                            <div class="mt-3 max-h-64 overflow-y-auto rounded-lg border border-red-200 bg-white dark:border-red-900 dark:bg-gray-950">
                                <table class="w-full text-xs">
                                    <thead class="bg-red-100 text-right text-red-900 dark:bg-red-950 dark:text-red-200">
                                        <tr>
                                            <th class="px-3 py-2">ردیف</th>
                                            <th class="px-3 py-2">فیلد</th>
                                            <th class="px-3 py-2">دلیل</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-red-100 dark:divide-red-950">
                                        @foreach ($preview['error_rows'] ?? [] as $error)
                                            <tr>
                                                <td class="whitespace-nowrap px-3 py-1.5 text-gray-700 dark:text-gray-200">{{ number_format($error['row']) }}</td>
                                                <td class="whitespace-nowrap px-3 py-1.5 text-gray-700 dark:text-gray-200">{{ $error['field'] }}</td>
                                                <td class="px-3 py-1.5 text-gray-700 dark:text-gray-200">{{ $error['reason'] }}</td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>

                            <label for="student-import-skip-rejected" class="mt-4 flex cursor-pointer items-start gap-2 text-sm text-red-900 dark:text-red-200">
                                <x-filament::input.checkbox
                                    id="student-import-skip-rejected"
                                    wire:model.live="skipRejected"
                                    :disabled="$importInProgress"
                                />
                                <span>ردیف‌های خطادار رد شوند و بقیه ثبت شوند. (پیش‌فرض: خاموش)</span>
                            </label>
                        </div>
                    @endif

                    <x-filament::callout color="gray" icon="heroicon-o-shield-check">
                        <p class="text-sm">دانشجویان موجود فقط از نظر نام، نام خانوادگی، شمارهٔ همراه و نوع دوره به‌روزرسانی می‌شوند. گذرواژه، وضعیت فعال/مسدود، توکن‌ها و اتصال سماد هرگز تغییر نمی‌کنند. تعارض شمارهٔ دانشجویی و کد ملی با دو حساب مختلف، خطا محسوب می‌شود.</p>
                    </x-filament::callout>

                    @if ($importInProgress)
                        @php($importProgressPercent = $importTotal > 0 ? (int) floor(($importProcessed / $importTotal) * 100) : 0)
                        <div
                            class="rounded-2xl border border-primary-200 bg-primary-50/70 p-5 dark:border-primary-800 dark:bg-primary-950/30"
                            role="status"
                            aria-live="polite"
                            x-data="{
                                advanceImport() {
                                    $wire.processNextImportChunk().then((hasMore) => {
                                        if (hasMore) {
                                            window.setTimeout(() => this.advanceImport(), 100);
                                        }
                                    }).catch(() => {});
                                }
                            }"
                            x-init="$nextTick(() => advanceImport())"
                        >
                            <div class="mb-3 flex flex-wrap items-center justify-between gap-2">
                                <div>
                                    <h3 class="font-bold text-gray-900 dark:text-white">در حال ثبت دانشجویان</h3>
                                    <p class="mt-1 text-sm text-gray-600 dark:text-gray-300">لطفاً این صفحه را تا پایان پردازش باز نگه دارید.</p>
                                </div>
                                <span class="rounded-full bg-white px-3 py-1 text-sm font-bold text-primary-700 dark:bg-gray-900 dark:text-primary-300">{{ number_format($importProgressPercent) }}٪</span>
                            </div>
                            <div
                                class="h-3 overflow-hidden rounded-full bg-primary-100 dark:bg-gray-800"
                                role="progressbar"
                                aria-label="پیشرفت ثبت دانشجویان"
                                aria-valuemin="0"
                                aria-valuemax="100"
                                aria-valuenow="{{ $importProgressPercent }}"
                            >
                                <div class="h-full rounded-full bg-primary-600 transition-all duration-300 dark:bg-primary-400" style="width: {{ $importProgressPercent }}%"></div>
                            </div>
                            <div class="mt-3 flex flex-wrap gap-x-5 gap-y-2 text-sm text-gray-700 dark:text-gray-200">
                                <span>{{ number_format($importProcessed) }} از {{ number_format($importTotal) }} ردیف سالم پردازش شده</span>
                                <span class="font-semibold text-success-700 dark:text-success-300">{{ number_format($importNew) }} دانشجوی جدید اضافه شده</span>
                                <span class="text-info-700 dark:text-info-300">{{ number_format($importUpdated) }} حساب به‌روزرسانی شده</span>
                                @if ($importRejected > 0)
                                    <span class="text-danger-700 dark:text-danger-300">{{ number_format($importRejected) }} ردیف خطادار رد می‌شود</span>
                                @endif
                            </div>
                        </div>
                    @elseif ($importFailure !== '')
                        <x-filament::callout color="warning" icon="heroicon-o-exclamation-triangle">
                            <div class="flex flex-wrap items-center justify-between gap-3">
                                <p class="text-sm">{{ $importFailure }}</p>
                                <x-filament::button wire:click="resumeImport" icon="heroicon-o-play">ادامهٔ پردازش</x-filament::button>
                            </div>
                        </x-filament::callout>
                    @endif
                </div>

                <x-slot name="footer">
                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <x-filament::button wire:click="goBack" color="gray" icon="heroicon-o-arrow-right" :disabled="$importInProgress">مرحلهٔ قبل</x-filament::button>
                        <div class="flex flex-wrap items-center gap-3">
                            <span class="text-xs text-gray-500 dark:text-gray-400">
                                @if (! $this->canImport())
                                    چیزی برای ثبت وجود ندارد یا خطاها حل نشده‌اند.
                                @endif
                            </span>
                            <x-filament::button
                                wire:click="startImport"
                                wire:loading.attr="disabled"
                                wire:target="startImport"
                                :disabled="! $this->canImport() || $importInProgress || $importFailure !== ''"
                                icon="heroicon-o-check-circle"
                            >
                                <span wire:loading.remove wire:target="startImport">ثبت ایمپورت</span>
                                <span wire:loading wire:target="startImport">آماده‌سازی…</span>
                            </x-filament::button>
                        </div>
                    </div>
                </x-slot>
            </x-filament::section>
        @endif

        @if ($step === 5)
            <x-filament::section
                heading="ایمپورت انجام شد"
                description="گزارش نهایی و فایل‌های قابل دانلود در اختیار شماست. این فایل‌ها به‌صورت خصوصی ذخیره می‌شوند و پس از مهلت مشخص حذف می‌شوند."
                icon="heroicon-o-check-badge"
            >
                <div class="space-y-6">
                    <div class="grid grid-cols-2 gap-3 lg:grid-cols-5">
                        @foreach ([
                            ['label' => 'حساب جدید', 'value' => $report['new'] ?? 0, 'tone' => 'text-success-600 dark:text-success-400'],
                            ['label' => 'به‌روزرسانی', 'value' => $report['updated'] ?? 0, 'tone' => 'text-info-600 dark:text-info-400'],
                            ['label' => 'ردشده', 'value' => $report['rejected'] ?? 0, 'tone' => 'text-danger-600 dark:text-danger-400'],
                            ['label' => 'تکراری در فایل', 'value' => $report['duplicates'] ?? 0, 'tone' => 'text-warning-600 dark:text-warning-400'],
                            ['label' => 'کد ملی اصلاح‌شده', 'value' => $report['corrected_national_ids'] ?? 0, 'tone' => 'text-primary-600 dark:text-primary-400'],
                        ] as $card)
                            <div class="rounded-xl border border-gray-200 bg-white p-3 text-center dark:border-gray-800 dark:bg-gray-900">
                                <p class="text-xs text-gray-500 dark:text-gray-400">{{ $card['label'] }}</p>
                                <p class="mt-1 text-2xl font-black {{ $card['tone'] }}">{{ number_format($card['value']) }}</p>
                            </div>
                        @endforeach
                    </div>

                    <p class="text-sm text-gray-700 dark:text-gray-200">
                        فایل: <span class="font-semibold">{{ $report['file_name'] ?? '' }}</span>
                        @if (($report['warnings'] ?? 0) > 0)
                            · {{ number_format($report['warnings']) }} هشدار شمارهٔ همراه
                        @endif
                    </p>

                    <div class="flex flex-wrap gap-3">
                        @if (($report['credentials_url'] ?? null) !== null)
                            <x-filament::button tag="a" href="{{ $report['credentials_url'] }}" :spa-mode="false" icon="heroicon-o-key">
                                دانلود فایل رمزهای اولیه
                            </x-filament::button>
                            <p class="w-full text-xs text-amber-700 dark:text-amber-300">
                                این فایل فقط یک‌بار قابل دانلود است و حداکثر ۲۴ ساعت بعد حذف می‌شود. رمزها در پایگاه داده یا گزارش فعالیت ذخیره نمی‌شوند.
                            </p>
                        @endif

                        @if (($report['rejected_url'] ?? null) !== null)
                            <x-filament::button tag="a" href="{{ $report['rejected_url'] }}" :spa-mode="false" color="gray" icon="heroicon-o-arrow-down-tray">
                                دانلود فایل ردیف‌های ردشده
                            </x-filament::button>
                        @endif
                    </div>

                    <div class="flex flex-wrap gap-3">
                        <x-filament::button wire:click="resetForNewImport" color="gray" icon="heroicon-o-arrow-path">
                            ایمپورت فایل دیگر
                        </x-filament::button>
                        <x-filament::button tag="a" href="{{ \App\Filament\Resources\Users\UserResource::getUrl('index') }}" icon="heroicon-o-users">
                            بازگشت به دانشجویان
                        </x-filament::button>
                    </div>
                </div>
            </x-filament::section>
        @endif
    </div>
</x-filament-panels::page>
