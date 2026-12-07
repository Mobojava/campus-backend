# بررسی امنیتی پیش از انتشار عمومی (Pre-Publish Security Check)

- تاریخ بررسی: ۷ دسامبر ۲۰۲۶
- دامنه: کل مخزن `campus-services` (شاخهٔ `develop`)، تاریخچهٔ کامل git (۶۲ کامیت، بدون remote)، وضعیت فعلی، Seeder/Factory/Fixtureها، فایل‌های محیطی و باینری‌ها.
- قاعدهٔ اجرا: هیچ دادهٔ تجاری یا فایل حساسی خودسرانه حذف/تغییر نشد. فقط `.gitignore`، `.env.example` و همین گزارش نوشته/اصلاح شدند. هیچ commit یا push انجام نشده است.

## خلاصهٔ مدیریتی

| مورد | نتیجه |
| --- | --- |
| رمز/کلید واقعی در تاریخچهٔ git | پیدا نشد |
| نیاز به پاک‌سازی تاریخچه (`git filter-repo`) | **نه** (هیچ فایل حساسی هرگز commit نشده) |
| `.env` در ریپو | هرگز commit نشده و اکنون ignore است |
| APK / keystore / دیتابیس / بک‌آپ در تاریخچه | پیدا نشد |
| دادهٔ واقعی شهروندان در Seeder/Fixture | پیدا نشد؛ همه ساختگی و برچسب‌گذاری‌شده |
| ریسک‌های نیازمند اقدام پیش از عمومی‌شدن | ۲ مورد **بالا** + چند مورد متوسط/پایین |

دو ریسک «بالا» که **پیش از انتشار عمومی** باید تصمیم بگیرید:
1. Seeder سوپرادمین با رمز ثابت در همهٔ محیط‌ها (نه فقط local).
2. ورود سماد با تأییدکنندهٔ `JwtPayloadVerifier` که امضای توکن را بررسی نمی‌کند.

کلیدهای واقعی یا دادهٔ خصوصی نشت‌کرده پیدا نشد؛ بنابراین مانع اصلی انتشار، «پیکربندی/کد» است، نه تاریخچهٔ git.

---

## ۱) بررسی تاریخچهٔ git برای اسرار

دستورهای اجراشده (با پترن‌های خواسته‌شده):

```bash
git log --all --full-history --oneline -- .env '*.env*' '*secret*' '*key*' '*keystore*' '*.jks' '*.apk' '*.sqlite' '*.sql' '*.bak'
git log --all -S 'APP_KEY=base64' --oneline
git log --all -S 'PRIVATE KEY' --oneline
git rev-list --objects --all | git cat-file --batch-check ... (فهرست بزرگ‌ترین blobها)
```

| بررسی | نتیجه |
| --- | --- |
| مسیر دقیق `.env` | هیچ کامیتی ندارد |
| `*.env*` | فقط `.env.example` (فایل نمونه) |
| `*secret*`, `*key*`, `*keystore*`, `*.jks`, `*.apk`, `*.sqlite`, `*.sql`, `*.bak` | هیچ فایلی در تاریخچه نیست |
| `APP_KEY=base64` در تاریخچه | پیدا نشد |
| کلید خصوصی (`PRIVATE KEY`) | پیدا نشد |
| بزرگ‌ترین فایل‌های تاریخچه | `composer.lock` و `docs/openapi.json` (حدود ۰٫۴ مگابایت)، بدون باینری حجیم |

تنها فایل «env» در تاریخچه، `.env.example` است در این ۵ کامیت (مقدار `APP_KEY` در همهٔ نسخه‌ها خالی بوده):

- `a267bf2` — 2026-10-24 — chore: initial laravel project (افزودن)
- `e9fd5f8` — 2026-10-24 — feat: prepare Laravel project configuration
- `fb2582b` — 2026-10-24 — feat: add Filament admin panel foundation
- `d478752` — 2026-11-28 — feat: add app release schema, permissions and APK validation
- `5376c57` — 2026-12-04 — docs(auth): refresh OpenAPI, Android auth guide and panel help

نتیجه: **پاک‌سازی تاریخچه لازم نیست.** مخزن هیچ remote ندارد و تاریخچه هرگز جایی push نشده است؛ بنابراین حتی چرخش کلید هم از بابت این ریپو ضروری نیست. (اگر بعداً تاریخچه با فایل حساسی push شد، `git filter-repo` + چرخش کلیدها لازم می‌شود.)

> نمونه‌های داخل مستندات (`docs/openapi.json` و `app/Providers/AppServiceProvider.php` مثل `national_id: 0084575943` و `password: secret123` و `1|sample-token`) توکن/رمز واقعی نیستند و فقط نمونهٔ مستندسازی‌اند؛ در بخش ۷ به‌عنوان ریسک پایین ثبت شده‌اند.

---

## ۲) `.gitignore`

قبلاً `.env`، `.env.backup` و `.env.production` جدا ignore می‌شدند؛ بقیهٔ نسخه‌های `.env.*` پوشش نداشتند. تغییرات انجام‌شده:

```gitignore
/.env*
!/.env.example

/storage/app/private
*.key
*.pem
*.keystore
*.jks
*.p12
*.pfx
*.apk
*.sqlite
*.sqlite3
*.bak
*.dump
```

- `node_modules`، `vendor`، `*.log`، `/database/database.sqlite` و کش PHPUnit از قبل پوشش داشتند.
- فایل‌های موقت ایمپورت دانشجو زیر `storage/app/private/student-imports` ذخیره می‌شوند و با `/storage/app/private` پوشش داده شدند (داخل همان پوشه هم یک `.gitignore` تودرتو وجود داشت و حفظ شده است).
- صحت با `git check-ignore` بررسی شد: `.env` و `.env.local` ignore می‌شوند، `.env.example` استثناست و tracked می‌ماند؛ `*.apk`، `*.keystore` و `*.sqlite` نیز ignore می‌شوند.
- هیچ فایل tracked موجودی با این قواعد از ریپو حذف نمی‌شود (git فایل‌های tracked را ignore نمی‌کند؛ فایل `storage/app/private/.gitignore` tracked باقی می‌ماند).

---

## ۳) `.env.example`

- `SAMAD_LOGIN_ENABLED=false` ✔
- `APP_KEY=` خالی ✔
- `FILE_INSPECTOR_ENABLED` در کل کدبیس (config، app، .env نمونه و .env محلی) **وجود ندارد**؛ بنابراین قابل تنظیم نیست و N/A گزارش می‌شود. (اگر فلگ مشابه دیگری مدنظرتان است، بگویید تا بررسی شود.)
- تغییرات اعمال‌شده:
  - `APP_DEBUG=false` (قبلاً `true` بود؛ برای قالب عمومی مقدار امن‌تر است، در توسعه می‌توانید true کنید)
  - `SCRAMBLE_DEV_TOOLS=false` (ابزار تعاملی مستندات API)
  - `DB_USERNAME=` خالی (قبلاً `root` بود؛ نمونهٔ امن‌تر برای انتشار)
  - افزودن کلیدهای عملیاتی جاافتاده: `APP_RELEASE_DISK=local`، `APP_RELEASE_DIRECTORY=apk`، `APP_RELEASE_AAPT2_PATH=`، `APP_RELEASE_APKANALYZER_PATH=`
- کلیدهای عمومی Laravel که در `config/` با `env()` خوانده می‌شوند ولی در نمونه نیستند، همگی مقدار پیش‌فرض امن دارند (مثل `SESSION_SECURE_COOKIE`, `REDIS_*`, `AWS_*`) و برای اجرا الزامی نیستند.
- هشدار: خط `# SAMAD_IDENTITY_VERIFIER=...JwtPayloadVerifier` در نمونه باقی مانده است؛ به ریسک «بالا»ی بخش ۷ مراجعه کنید.

---

## ۴) داده‌های Seeder / Factory / Fixture

### Seederها

| منبع | رکورد | ساختگی است؟ | ریسک |
| --- | --- | --- | --- |
| `database/seeders/DatabaseSeeder.php:20` | کاربر سوپرادمین: کد ملی `0000000000`، شمارهٔ دانشجویی `1001`، نام «مدیر سامانه»، رمز ثابت شناخته‌شده در سورس، نقش SUPER_ADMIN، وضعیت فعال | بله، ساختگی؛ **هیچ کدملی/موبایل واقعی نیست** | **بالا** — در همهٔ محیط‌ها ساخته می‌شود |
| `database/seeders/DatabaseSeeder.php:35` | «تست ادمین»: کد ملی `1111111111`، شماره `1002`، رمز ساده | بله | پایین — فقط `app()->environment('local')` |
| `database/seeders/TestStudentSeeder.php:16` | «دانشجوی آزمایشی»: کد ملی `2222222222`، شماره `test-student`، رمز ساده | بله | پایین — فقط `local` (در محیط دیگر `return` می‌کند) |
| `DatabaseSeeder` (کتگوری‌ها) | ۴ والد و ۹ فرزند (سلف‌سرویس، مراکز، خوابگاه، سیستم) | دادهٔ ساختاری/عمومی، نه شخصی | بی‌ریسک |
| `DatabaseSeeder` (ورزش/سالن/خوابگاه) | فوتسال، والیبال، بسکتبال؛ سالن منظوره و بدنسازی؛ خوابگاه پسرانه ۱ و ۲ | عمومی/ساختگی | بی‌ریسک |
| `DatabaseSeeder` (تنظیمات) | تنظیمات مهمان/رزرو | عمومی | بی‌ریسک |

- **مسابقات و تیم‌ها در Seeder وجود ندارند.** هیچ رکورد مسابقه/تیم/رزرو/تیکت واقعی seed نمی‌شود.
- **WarehouseFactores**: ۱۰ فایل Factory (`User`, `Tournament`, `Team`, `TeamMember`, `TournamentMatch`, `Sport`, `Announcement`, `Notification`, `AppRelease`, `UserReport`) همگی از Faker استفاده می‌کنند (`numerify` برای کد ملی/موبایل، نام‌های تصادفی، رمز `password` هش‌شده). در کد اجرایی (`app/`, `routes/`, `seeders/`) هیچ فراخوانی `factory()` وجود ندارد؛ فقط در تست‌ها استفاده می‌شوند.
- **Fixtureهای ایمپورت** (`database/fixtures/students_messy.xlsx`, `students_missing_columns.csv`, `students_semicolon.csv`) توسط `database/fixtures/generate.php` ساخته شده‌اند و خود فایل صریحاً می‌گوید «داده‌ها ساختگی است». مقادیر مثل `40123456`, `1234567891`, `4000000004` ساختگی‌اند.
- **نمونه‌های مستندات API**: `0084575943` / `14030001` / `secret123` / `sample-token` در `app/Providers/AppServiceProvider.php:47` و `docs/openapi.json` نمونهٔ داستانی‌اند؛ دادهٔ دیتابیس نیستند.

نتیجه: **هیچ خطی به‌عنوان «دادهٔ واقعی» علامت‌گذاری نشد و چیزی برای حذف/تأیید شما وجود ندارد**، به‌جز ابهام احتمالی در مورد اینکه آیا کد ملی نمونهٔ `0084575943` مربوط به شخص واقعی است یا نه؛ از ساختار سورس ساختگی به نظر می‌رسد.

---

## ۵) کاربران تستی و قفل‌های آزمایشی در production

| مورد | وضعیت |
| --- | --- |
| «تست ادمین» با رمز ساده | فقط `local` ✔ (`DatabaseSeeder.php:34`) |
| «دانشجوی آزمایشی» با رمز ساده | فقط `local` ✔ (`TestStudentSeeder.php:12`) |
| سوپرادمین Seeder با رمز ثابت | **در همهٔ محیط‌ها ساخته می‌شود ✘** (`DatabaseSeeder.php:20`؛ `must_change_password` هم برای آن ست نمی‌شود) |
| کد فعال‌سازی / OTP ساختگی | وجود ندارد؛ جریان فعال‌سازی پیاده نشده و Captcha هیچ مسیر bypass ندارد (`app/Http/Controllers/Api/CaptchaController.php`) |
| Factoryها در production | استفاده نمی‌شوند ✔ |
| رمز اولیهٔ دانشجویان | تنظیم پیش‌فرض `initial_password_mode=national_id` (`database/migrations/2026_12_04_130000_add_authentication_fields_to_users_and_categories.php:33`)؛ رمز قابل حدس + اجبار تغییر در ورود (`EnsurePasswordChanged`) و مهلت ۳۰ روزه |
| `.env` محلی | `SAMAD_LOGIN_ENABLED=true` با `JwtPayloadVerifier` (فایل tracked نیست، ولی اگر عیناً به سرور منتقل شود = ریسک بالا) |

---

## ۶) APK، keystore و فایل‌های باینری بزرگ

| بررسی | نتیجه |
| --- | --- |
| فایل tracked با پسوند `.apk/.keystore/.jks/.p12/.pfx/.sqlite/.sql/.bak/.pem` | هیچ |
| همان فایل‌ها در تاریخچهٔ git | هیچ |
| کلید خصوصی در تاریخچه/فایل‌ها | هیچ |
| بزرگ‌ترین blob تاریخچه | `composer.lock` و `docs/openapi.json` ~۰٫۴MB |
| APKهای موجود در working tree | فقط زیر `storage/app/private/apk/` و `storage/framework/testing/` — همه ignore شده‌اند (خارج از ریپو) |
| فایل‌های untracked آمادهٔ افزودن | ۷۳ فایل سورس/مستند/تست؛ بدون الگوی حساس. `public/js` حدود ۴٫۶MB، `public/fonts` حدود ۶۷۲KB — دارایی‌های استاتیک سالم، بدون secret |

هشدار عملیاتی: هرگز با `git add -f` یا `git add -A` فایل‌های داخل `storage/app/private` (APKها، خروجی ایمپورت، فایل‌های موقت Livewire) را اضافه نکنید. اکنون با `.gitignore` مسدود شده‌اند.

---

## ۷) سایر یافته‌های امنیتی (خارج از فهرست درخواست ولی مرتبط با انتشار)

| شدت | یافته | محل | توضیح و پیشنهاد |
| --- | --- | --- | --- |
| **بالا** | تأییدکنندهٔ سماد امضا را بررسی نمی‌کند | `app/Services/Samad/JwtPayloadVerifier.php`، `config/services.php:38` | هر توکن JWT جعلی با `national_code` و `user_name` معتبر پذیرفته می‌شود (فقط `exp` چک می‌شود). اگر `SAMAD_LOGIN_ENABLED=true` روی سرور عمومی باشد، ساخت/تصاحب حساب دانشجویی ممکن است. تا وجود verifier رسمی سمت سرور، این فلگ در production باید `false` بماند یا verifier امن (`NotConfiguredVerifier`) پیش‌فرض شود. |
| **بالا** | رمز ثابت سوپرادمین در Seeder | `database/seeders/DatabaseSeeder.php:20` | رمز شناخته‌شده در سورس و `must_change_password=false`؛ اگر روی سرور seed شود، دسترسی کامل (`Gate::before` برای SUPER_ADMIN) با رمز عمومی. پیشنهاد: gate با `environment('local')` یا دریافت رمز از env و اجبار تغییر رمز. |
| متوسط | رمز اولیهٔ قابل حدس | migration `..._add_authentication_fields...:33` | `national_id` به‌عنوان رمز اولیه؛ با وجود اجبار تغییر و انقضا، سیاست رمز اولیه را بازبینی کنید. |
| متوسط | `APP_DEBUG` در قالب نمونه | `.env.example:5` | قبلاً `true` بود؛ اصلاح شد به `false`. در سرور، `.env` مخصوص production با `APP_DEBUG=false` بسازید. |
| متوسط | تنظیمات hardening تولید | `config/session.php` | قبل از انتشار: `APP_KEY` تازه، HTTPS، `SESSION_SECURE_COOKIE=true`، `APP_URL` دامنهٔ واقعی، دسترسی DB حداقلی (نه root)، اجرای cron برای `schedule:run` (پاک‌سازی اعلان‌ها به آن وابسته است). |
| پایین | نمونه‌های شبه‌PII در مستندات | `AppServiceProvider.php:47-55`، `docs/openapi.json` | کد ملی/موبایل نمونه واقعی نیستند ولی قالب معتبر دارند؛ توصیه: جایگزینی با مقادیر آشکارا ساختگی. |
| پایین | مستندات API در production | `AppServiceProvider.php:41` | `/docs/api` فقط برای ادمین فعال است (کاربر ناشناس 403) و dev-tools با `APP_DEBUG=false`/`SCRAMBLE_DEV_TOOLS=false` خاموش می‌شود. |
| بی‌خطر | `.mcp.json` | ریشه | فقط دستور راه‌اندازی Laravel Boost؛ توکن/سرور خارجی ندارد. |

---

## چک‌لیست نهایی

### آمادهٔ انتشار (از نظر تاریخچه و فایل‌ها)

- [x] `.env` هرگز commit نشده و اکنون ignore است.
- [x] هیچ APP_KEY، رمز، توکن، کلید خصوصی، keystore یا APK در تاریخچه نیست؛ `filter-repo` لازم نیست.
- [x] APKها/دیتابیس‌ها/بک‌آپ‌ها در ریپو نیستند و الگوهای آینده ignore شدند.
- [x] Seederها و Fixtureها دادهٔ واقعی شهروندان ندارند؛ Fixtureها صریحاً ساختگی‌اند.
- [x] کاربران تستی غیر از سوپرادمین، فقط در `local` ساخته می‌شوند.
- [x] `.env.example` کلیدهای لازم را دارد؛ `SAMAD_LOGIN_ENABLED=false` و `APP_DEBUG=false` و `SCRAMBLE_DEV_TOOLS=false` است.

### نیاز به اقدام شما (قبل از عمومی‌شدن)

- [ ] تصمیم برای سوپرادمین Seeder: محدود کردن به local یا الزام رمز env + `must_change_password` (ریسک بالا).
- [ ] تا زمان آماده‌شدن verifier رسمی سماد، `SAMAD_LOGIN_ENABLED` در production خاموش بماند (ریسک بالا).
- [ ] ساخت `.env` تولیدی جدا از `.env` محلی (چون `.env` محلی الان سماد را روشن دارد).
- [ ] چک‌لیست استقرار: `APP_KEY` تازه، `APP_DEBUG=false`، HTTPS/Secure Cookie، کاربر DB غیر root، cron برای `schedule:run`.
- [ ] (اختیاری) جایگزینی کد ملی/موبایل نمونه در مستندات با مقادیر آشکارا ساختگی.

### تغییرات اعمال‌شده در این بررسی (بدون commit)

- `/.gitignore` — پوشش `.env*`، `storage/app/private`، keystore و پسوندهای حساس.
- `/.env.example` — امن‌سازی مقادیر نمونه و افزودن کلیدهای جاافتاده.
- `/docs/PRE_PUBLISH_SECURITY_CHECK.md` — همین گزارش.

> فرض‌ها: منظور از `FILE_INSPECTOR_ENABLED` فلگ حساسی در همین پروژه بود که وجود ندارد (N/A ثبت شد)، و «انتشار» یعنی push اولیهٔ همین مخزن به GitHub بدون remote فعلی.
