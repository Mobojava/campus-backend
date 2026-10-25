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
    'api_path' => 'api',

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
## راهنمای شروع سریع

همهٔ نشانی‌ها زیر `/api` هستند. به‌جز دریافت کپچا، ثبت‌نام، ورود، ثبت درخواست میهمانی و دریافت نسخهٔ برنامه، بقیهٔ مسیرها به توکن کاربر فعال نیاز دارند.

۱. **دریافت کپچا**: پاسخ شامل `key` و تصویر رمزدار `image` است. مقدار نوشته‌شده در تصویر را همراه کلید در ثبت‌نام یا ورود بفرستید.

```bash
curl -X GET http://localhost:8000/api/captcha
```

۲. **ثبت‌نام**: کد ملی معتبر، شمارهٔ دانشجویی یکتا، نام، نام خانوادگی، گذرواژهٔ دست‌کم ۸ نویسه‌ای و اطلاعات کپچا را ارسال کنید. ثبت‌نام فقط یک درخواست با وضعیت `pending` می‌سازد و هنوز امکان ورود به API محافظت‌شده را نمی‌دهد.

```bash
curl -X POST http://localhost:8000/api/register -H 'Content-Type: application/json' -d '{"first_name":"علی","last_name":"نمونه","national_id":"0084575943","student_number":"14030001","password":"secret123","captcha_key":"کلید کپچا","captcha_answer":"ABCDE"}'
```

۳. **تأیید مدیر**: مدیر باید درخواست کاربر را در پنل مدیریت تأیید کند؛ وضعیت کاربر به `active` تغییر می‌کند. تا پیش از این تأیید، ورود با پاسخ `403` و وضعیت `pending` رد می‌شود.

۴. **ورود و دریافت توکن**: پس از تأیید، ورود با کد ملی، گذرواژه و کپچای تازه توکن Sanctum برمی‌گرداند.

```bash
curl -X POST http://localhost:8000/api/login -H 'Content-Type: application/json' -d '{"national_id":"0084575943","password":"secret123","captcha_key":"کلید کپچای تازه","captcha_answer":"ABCDE"}'
```

۵. **استفاده از توکن**: توکن برگشتی را در هدر درخواست‌های محافظت‌شده قرار دهید.

```bash
curl http://localhost:8000/api/me -H 'Authorization: Bearer YOUR_TOKEN'
```

## قوانین کلی

- خطای اعتبارسنجی با کد `422` و ساختار لاراول شامل `message` و `errors` برگردانده می‌شود.
- فهرست سالن‌ها، تیکت‌ها، رزروها و درخواست‌های میهمانی ۱۵ مورد در هر صفحه دارند؛ پارامتر `page` شمارهٔ صفحه است. دسته‌بندی‌ها صفحه‌بندی نمی‌شوند.
- محدودیت‌ها: کپچا ۱۲ درخواست در دقیقه برای هر نشانی شبکه؛ ثبت‌نام ۵ درخواست در ساعت برای هر نشانی شبکه؛ ورود ۳۰ درخواست در دقیقه برای هر نشانی شبکه و پس از ۵ ورود ناموفق، همان کد ملی/نشانی شبکه به‌مدت ۵ دقیقه مسدود می‌شود؛ ثبت درخواست میهمانی حداکثر ۱۰ درخواست در ساعت برای نشانی شبکه و ۳ درخواست در ساعت برای ترکیب نشانی شبکه و کد ملی مهمان دارد. برای سایر مسیرها محدودکنندهٔ اختصاصی تعریف نشده است.
- پیوست تیکت حداکثر ۵ تصویر با فرمت‌های JPEG، PNG یا WebP و حداکثر ۵۱۲۰ کیلوبایت برای هر تصویر است.
- ورودی تاریخ‌ها میلادی و با قالب `YYYY-MM-DD` است. برخی پاسخ‌ها علاوه بر تاریخ میلادی، فیلد تاریخ شمسی هم دارند.
- پاسخ خطاها معمولاً `message` دارد؛ خطاهای اعتبارسنجی `errors` هم دارند. کدهای متداول: `401` توکن نامعتبر/ناموجود، `403` کاربر غیرفعال یا دسترسی ردشده، `404` شناسهٔ ناموجود یا متعلق به کاربر دیگر، `422` ورودی نامعتبر، و `429` عبور از محدودیت درخواست.

مشخصات کامل مسیرها، ورودی‌ها و پاسخ‌های استنباط‌شده از کد در بخش‌های زیر آمده است. فایل قابل دریافت: `/docs/api.json`.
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
            'view' => 'scramble::docs',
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
