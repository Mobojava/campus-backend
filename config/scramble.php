<?php

use Dedoc\Scramble\Http\Middleware\RestrictedDocsAccess;
use Dedoc\Scramble\OpenApiVersion;
use Dedoc\Scramble\SecurityDocumentation\MiddlewareAuthSecurityStrategy;

return [
    /*
     * Which routes to document. String or array form; use Scramble::routes() for custom selection.
     *
     * 'api_path' => [
     *     'include' => 'api',
     *     'exclude' => ['api/internal'],
     * ],
     *
     * Without *, patterns match path segments (api matches api and api/users, not apiary).
     * With *, Str::is is used (e.g. api/v*).
     *
     * One static include → default server is /{include} and paths are stripped (/users).
     * Multiple includes or wildcards → server defaults to / and paths stay full (/api/users).
     * Override with `servers`, or use Scramble::registerApi() for separate bases.
     */
    'api_path' => [
        'include' => 'api',
        'exclude' => [],
    ],

    /*
     * Your API domain. By default, app domain is used. This is also a part of the default API routes
     * matcher, so when implementing your own, make sure you use this config if needed.
     */
    'api_domain' => null,

    /*
     * The path where your OpenAPI specification will be exported.
     */
    'export_path' => 'api.json',

    /*
     * Cache configuration for the generated OpenAPI document.
     *
     * Use `scramble:cache` to warm the cache and `scramble:clear` to invalidate it.
     */
    'cache' => [
        'key' => 'scramble.openapi',
        'store' => 'file',
    ],

    /*
     * OpenAPI version of the resulting document.
     */
    'openapi_version' => OpenApiVersion::V3_1,

    'info' => [
        /*
         * API version.
         */
        'version' => env('API_VERSION', '0.0.1'),

        /*
         * Description rendered on the home page of the API documentation (`/docs/api`).
         */
        'description' => <<<'MARKDOWN'
## ورود مستقیم دانشجو

ثبت‌نام آزاد بسته است؛ حساب دانشجو را ادمین در پنل می‌سازد. اپلیکیشن ابتدا `GET /api/auth/methods` را برای دیدن روش‌های فعال می‌خواند، از `GET /api/captcha` کپچا می‌گیرد و سپس `POST /api/login` را با `student_number`، `national_id`، `password` و پاسخ کپچا می‌فرستد. هر سه مقدار هویتی باید با یک حساب فعال مطابق باشد؛ در غیر این صورت پاسخ یکسان `invalid_credentials` برمی‌گردد. پس از تلاش‌های ناموفق، ورود موقتاً قفل می‌شود و پاسخ 429 با `retry_after` می‌آید.

اگر `must_change_password` برابر `true` باشد، توکن صادرشده فقط برای `GET /api/me`، `POST /api/auth/change-password`، `POST /api/logout` و `POST /api/auth/logout-all` کار می‌کند و سایر مسیرها با کد `password_change_required` پاسخ 403 می‌دهند. پس از تغییر گذرواژه، توکن تازه صادر و توکن‌های قبلی باطل می‌شوند. رمز اولیهٔ منقضی با کد `initial_password_expired` رد می‌شود و باید توسط دفتر دانشگاه بازنشانی شود.

## ورود با ساماد (اختیاری)

این روش فقط وقتی فعال است که `SAMAD_LOGIN_ENABLED=true` باشد؛ در غیر این صورت `POST /api/auth/samad` پاسخ 404 می‌دهد و `auth/methods` مقدار `samad` را `false` برمی‌گرداند.

برنامه فقط رشتهٔ اثبات هویت ساماد را در فیلد `samad_token` می‌فرستد. هویت (کدملی، شمارهٔ دانشجویی، نام) هرگز از ورودی کلاینت خوانده نمی‌شود؛ سرور آن را از طریق `SamadIdentityVerifier` از همان توکن استخراج می‌کند. رشتهٔ اثبات فقط در همان درخواست استفاده و دور ریخته می‌شود و در دیتابیس، کش، نشست یا لاگ ذخیره نمی‌شود. اگر حساب دانشجویی فعالی با هویت تأییدشده وجود نداشته باشد، حساب فعال جدید ساخته می‌شود و پاسخ شامل `account_created: true` است. اثبات نامعتبر 401 `samad_verification_failed` می‌گیرد و تداخل کدملی یا شمارهٔ دانشجویی با حساب دیگری 409 `samad_identity_conflict` برمی‌گرداند. تأییدکنندهٔ پیش‌فرض `JwtPayloadVerifier` مشخصات را از payload توکن سماد می‌خواند؛ امضای توکن در دسترس سرور نیست.

## دسته‌های فقط سماد

دسته‌هایی که `requires_samad` دارند (و فرزندان آن‌ها) برای کاربران بدون اتصال سماد در `GET /api/categories` نمایش داده نمی‌شوند. ثبت تیکت در این دسته‌ها و فهرست `GET /api/guest-requests` برای این کاربران با 403 `samad_required` رد می‌شود.

## تیکت‌ها بدون توکن

همهٔ مسیرهای تیکت بدون هدر Authorization کار می‌کنند. در هر درخواست برای شناسایی مالک تیکت، کدملی و شمارهٔ دانشجویی را بفرستید. این دو مقدار فقط با حساب دانشجویی فعال تطبیق داده می‌شوند و رمزعبور یا توکن لازم نیست.

### ثبت تیکت
درخواست POST /api/tickets از نوع multipart/form-data است. فیلدهای لازم: national_id، category_id، type، title و body. attachments اختیاری است و حداکثر پنج تصویر JPG، PNG یا WebP تا حجم ۵ مگابایت برای هر تصویر می‌پذیرد. نوع گزارش یکی از problem، criticism، suggestion یا comment است. پاسخ موفق 201 است.

### فهرست تیکت‌های کاربر
درخواست GET /api/tickets با پارامترهای کدملی و شمارهٔ دانشجویی ارسال می‌شود. فیلترهای اختیاری category_id، type، status، date_from، date_to و page نیز پشتیبانی می‌شوند. فقط تیکت‌های همان حساب برمی‌گردند.

### بازکردن گفت‌وگو
برای دریافت جزئیات و پیام‌ها، GET /api/tickets/{ticket} را همراه پارامترهای national_id و student_number بفرستید. شناسهٔ تیکت از پاسخ ثبت تیکت در data.id گرفته می‌شود.

### ارسال پیام در گفت‌وگو
درخواست POST /api/tickets/{ticket}/replies با JSON شامل national_id، student_number و body ارسال می‌شود. body متن پیام و حداکثر ۱۰۰۰۰ نویسه است. برای تیکت بسته پاسخ تازه پذیرفته نمی‌شود و پاسخ 409 برمی‌گردد.

### بستن تیکت
برای بستن، POST /api/tickets/{ticket}/close را با JSON شامل national_id و student_number بفرستید.

### محدودیت درخواست
ثبت تیکت: حداکثر ۵ درخواست در دقیقه و ۲۰ درخواست در ساعت برای هر IP. فهرست، مشاهده، پاسخ و بستن: حداکثر ۳۰ درخواست در دقیقه و ۳۰۰ درخواست در ساعت برای هر IP. خطای اعتبارسنجی 422، تیکت ناموجود یا متعلق به شناسه‌های ارسالی 404 و پاسخ به تیکت بسته 409 است.

**هشدار هویت:** چون توکن یا عامل تأییدشده‌ای ارسال نمی‌شود، کدملی و شمارهٔ دانشجویی قابل جعل هستند. این API مالکیت هویت را اثبات نمی‌کند؛ هرکس این دو مقدار را بداند می‌تواند تیکت‌های آن حساب را بخواند، پیام بفرستد یا تیکت را ببندد.

**محدودیت اعتماد:** سرور امضای توکن ساماد را بررسی نمی‌کند و ارتباط توکن با مشخصات ارسالی را اثبات نمی‌کند. این روش فقط زمانی هویت واقعی را تضمین می‌کند که برنامهٔ اندروید خودش دادهٔ معتبر را ارسال کند.

## اعلان‌های درون‌برنامه

این مسیرها به توکن Bearer و حساب فعال نیاز دارند و هر کاربر فقط اعلان‌های خودش را می‌بیند. اعلان دیگری 404 برمی‌گرداند.

- `GET /api/notifications` فهرست را از جدید به قدیم می‌دهد. پارامترهای اختیاری: `after_id` (فقط شناسه‌های بزرگ‌تر از این مقدار) و `limit` (۱ تا ۵۰، پیش‌فرض ۲۰). پاسخ شامل `items`، `unread_count` و `latest_id` است.
- `GET /api/notifications/unread-count` فقط شمار خوانده‌نشده‌ها را برمی‌گرداند.
- `POST /api/notifications/{notification}/read` یک اعلان را خوانده‌شده می‌کند.
- `POST /api/notifications/read-all` همهٔ اعلان‌های خوانده‌نشدهٔ کاربر را خوانده‌شده می‌کند.

نوع اعلان (`type`) یکی از `ticket_replied`، `ticket_closed`، `guest_request_updated` یا `announcement` است. فیلد `data` فقط شناسه‌های فنی مثل `ticket_id`، `guest_request_id` یا `announcement_id` را دارد و متن تیکت، کد ملی، شمارهٔ همراه یا گذرواژه در آن نیست. برای polling از `after_id=latest_id` استفاده کنید؛ اعلان فوری بیرون از برنامه (FCM) در این نسخه پیاده‌سازی نشده و فقط کانال درون‌برنامه وجود دارد.

اعلان‌های خوانده‌نشدهٔ قدیمی‌تر از مدت تنظیم‌شده (پیش‌فرض ۳۰ روز) به‌صورت روزانه حذف می‌شوند؛ اعلان‌های خوانده‌شده حذف نمی‌شوند. واکشی `/api/notifications` این حذف را فوراً نشان می‌دهد و `unread_count` کاهش می‌یابد. دانشجوی تازه‌ساخته فقط اطلاعیه‌های ۳۰ روز گذشته را به‌عنوان پیام اولیه می‌گیرد.

## به‌روزرسانی اپلیکیشن اندروید

فایل APK روی دیسک خصوصی سرور نگهداری می‌شود و مسیر واقعی آن در پاسخ‌ها نمی‌آید. اپلیکیشن نسخهٔ خود را با `versionCode` مقایسه می‌کند.

- `GET /api/app/version?current_version=2.3.0` کلیدهای قبلی را با همان نام برمی‌گرداند (این کلیدها اکنون از آخرین نسخهٔ فعال مشتق می‌شوند) و کلیدهای تازهٔ `latest_version_code`، `latest_version_name`، `min_required_version_code`، `release_notes`، `apk_size`، `apk_sha256`، `download_url`، `external_download_url` و `is_mandatory` را اضافه می‌کند. اگر نسخهٔ فعالی نباشد این کلیدها `null` هستند.
- `GET /api/app/download/{version_code}` فقط نسخهٔ فعال را با `Content-Type: application/vnd.android.package-archive` و پشتیبانی از `Range` می‌فرستد. هدر `ETag` برابر SHA-256 فایل است و نسخهٔ غیرفعال یا نامعتبر `404` می‌گیرد.
- `GET /download/latest` به آخرین نسخهٔ فعال هدایت می‌کند و برای دکمهٔ دانلود صفحهٔ اصلی است.
- `external_download_url` نشانی جایگزین اختیاری (`https`) است که در پنل «نسخه‌های برنامه» ثبت می‌شود؛ اپ می‌تواند کاربر را برای دانلود به آن بفرستد.

حداقل نسخهٔ لازم (`min_required_version_code`) از آخرین نسخهٔ فعال اجباری می‌آید و اگر نسخهٔ اجباری فعالی نباشد مقدار `0` است. این API وضعیت را اعلام می‌کند؛ نمایش پنجره، مسدودکردن ادامهٔ کار و بازکردن لینک دانلود باید در اپلیکیشن پیاده‌سازی شود.
MARKDOWN,
    ],

    'ui' => [
        'title' => null,
    ],

    /*
     * Load Scramble's development tools on documentation pages. An explicit
     * SCRAMBLE_DEV_TOOLS value takes precedence over APP_DEBUG.
     */
    'dev_tools' => [
        'enabled' => env('SCRAMBLE_DEV_TOOLS', env('APP_DEBUG', false)),
    ],

    'renderer' => 'elements',

    'renderers' => [
        /*
         * Stoplight Elements config options: https://docs.stoplight.io/docs/elements/b074dc47b2826-elements-configuration-options
         */
        'elements' => [
            'view' => 'vendor.scramble.docs',
            'theme' => 'light',
            'hideTryIt' => false,
            'hideSchemas' => false,
            'logo' => '',
            'tryItCredentialsPolicy' => 'include',
            'layout' => 'responsive',
            'router' => 'hash',
        ],
        /*
         * Scalar API reference config options: https://scalar.com/products/api-references/configuration
         */
        'scalar' => [
            'view' => 'scramble::scalar',
            'cdn' => 'https://cdn.jsdelivr.net/npm/@scalar/api-reference',
            'theme' => 'laravel',
            'proxyUrl' => 'https://proxy.scalar.com',
            'darkMode' => false,
            'showDeveloperTools' => 'never',
            'agent' => ['disabled' => true],
            'credentials' => 'include',
        ],
    ],

    /*
     * The list of servers of the API. By default, when `null`, server URL will be created from
     * `scramble.api_path` and `scramble.api_domain` config variables. When providing an array, you
     * will need to specify the local server URL manually (if needed).
     *
     * Example of non-default config (final URLs are generated using Laravel `url` helper):
     *
     * ```php
     * 'servers' => [
     *     'Live' => 'api',
     *     'Prod' => 'https://scramble.dedoc.co/api',
     * ],
     * ```
     */
    'servers' => null,

    /**
     * Determines how Scramble stores the descriptions of enum cases.
     * Available options:
     * - 'description' – Case descriptions are stored as the enum schema's description using table formatting.
     * - 'extension' – Case descriptions are stored in the `x-enumDescriptions` enum schema extension.
     *
     *    @see https://redocly.com/docs-legacy/api-reference-docs/specification-extensions/x-enum-descriptions
     * - false - Case descriptions are ignored.
     */
    'enum_cases_description_strategy' => 'description',

    /**
     * Determines how Scramble stores the names of enum cases.
     * Available options:
     * - 'names' – Case names are stored in the `x-enumNames` enum schema extension.
     * - 'varnames' - Case names are stored in the `x-enum-varnames` enum schema extension.
     * - false - Case names are not stored.
     */
    'enum_cases_names_strategy' => false,

    /**
     * When Scramble encounters deep objects in query parameters, it flattens the parameters so the generated
     * OpenAPI document correctly describes the API. Flattening deep query parameters is relevant until
     * OpenAPI 3.2 is released and query string structure can be described properly.
     *
     * For example, this nested validation rule describes the object with `bar` property:
     * `['foo.bar' => ['required', 'int']]`.
     *
     * When `flatten_deep_query_parameters` is `true`, Scramble will document the parameter like so:
     * `{"name":"foo[bar]", "schema":{"type":"int"}, "required":true}`.
     *
     * When `flatten_deep_query_parameters` is `false`, Scramble will document the parameter like so:
     *  `{"name":"foo", "schema": {"type":"object", "properties":{"bar":{"type": "int"}}, "required": ["bar"]}, "required":true}`.
     */
    'flatten_deep_query_parameters' => true,

    'middleware' => [
        'web',
        RestrictedDocsAccess::class,
    ],

    'extensions' => [],

    /*
     * Automatically document API security (OpenAPI `security` / `securitySchemes`) based on route
     * middleware.
     *
     * Disabled by default. Uncomment the line below to enable `MiddlewareAuthSecurityStrategy`.
     * When at least one documented route uses middleware matching the configured patterns (by default
     * `auth` and `auth:*`), bearer auth is applied globally. Routes without matching middleware are
     * marked as public (`security: []`).
     *
     * Set to `null` explicitly to disable. If you already configure security manually via
     * `afterOpenApiGenerated` / `extendOpenApi`, keep this disabled to avoid duplicate schemes.
     *
     * Customize with a class-string or [class, options]:
     *
     * 'security_strategy' => [
     *     \Dedoc\Scramble\SecurityDocumentation\MiddlewareAuthSecurityStrategy::class,
     *     [
     *         'middleware' => ['auth', 'auth:*'],
     *         'scheme' => \Dedoc\Scramble\Support\Generator\SecurityScheme::http('bearer'),
     *     ],
     * ],
     */
    // 'security_strategy' => \Dedoc\Scramble\SecurityDocumentation\MiddlewareAuthSecurityStrategy::class,
    'security_strategy' => MiddlewareAuthSecurityStrategy::class,
];
