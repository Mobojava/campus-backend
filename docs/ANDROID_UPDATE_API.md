# مستندات به‌روزرسانی خودکار اپ اندروید

این سند قرارداد سرور برای انتشار فایل APK و به‌روزرسانی خودکار اپ اندروید را توضیح می‌دهد.

- آخرین به‌روزرسانی: ۲۰۲۶-۱۲-۰۶
- مسیرهای `GET /api/app/version` و `GET /api/app/download/{version_code}` و کلیدهای قدیمی پاسخ حذف نشده‌اند و اپ‌های نصب‌شدهٔ قبلی بدون تغییر کار می‌کنند. کلیدهای قدیمی حالا از آخرین نسخهٔ فعال `AppRelease` مشتق می‌شوند.
- ماژول «درخواست‌های به‌روزرسانی» (مدل `AppUpdate`، جدول `app_updates`، صفحهٔ پنل و مجوزهای `app_updates.*`) در این تاریخ به‌طور کامل حذف شده است. تنها منبع به‌روزرسانی، بخش «نسخه‌های برنامه» است.
- کلید تازهٔ `external_download_url` نشانی دانلود جایگزین (اختیاری، `https`) را برمی‌گرداند.
- پاسخ‌های نمونه در این سند با دادهٔ ساختگی گرفته شده‌اند. هیچ رمز، توکن یا هویت واقعی در سند نیست.
- قرارداد ماشین‌خوان همین مسیرها در `docs/openapi.json` و صفحهٔ مستندات `GET /docs/api` موجود است.
- وضعیت فعلی پیاده‌سازی و راهنمای عیب‌یابی «دیالوگ به‌روزرسانی نمایش داده نمی‌شود» در `docs/ANDROID_UPDATE_AGENT_HANDOFF.md` آمده است.

## ۱. جریان به‌روزرسانی

1. اپ در شروع یا بازگشت به برنامه، `GET /api/app/version?current_version=<نسخهٔ نصب‌شده>` را صدا می‌زند.
2. اگر `latest_version_code` بزرگ‌تر از `version_code` نصب‌شده باشد، نسخهٔ تازه وجود دارد.
3. اگر `min_required_version_code` بزرگ‌تر از نسخهٔ نصب‌شده باشد، به‌روزرسانی اجباری است و اپ باید تا نصب نسخهٔ تازه اجازهٔ ادامهٔ کار را ندهد.
4. اپ فوراً دیالوگ به‌روزرسانی را با **دو گزینه** نمایش می‌دهد:
   - **به‌روزرسانی در برنامه**: فایل از `download_url` دانلود می‌شود؛ درصد پیشرفت، اندازه و SHA-256 بررسی و سپس نسخهٔ تازه نصب می‌شود.
   - **دانلود مستقیم**: همان `download_url` با `Intent(Intent.ACTION_VIEW)` در مرورگر باز می‌شود تا کاربر فایل را دانلود و دستی نصب کند.
   اگر به‌روزرسانی اجباری باشد، کارت به‌صورت تمام‌صفحه و غیرقابل‌رد نمایش داده می‌شود و فقط همین دو گزینه در دسترس است.
5. نسخهٔ غیرفعال یا حذف‌شده در API دیده نمی‌شود. نسخه‌ها در پنل حذف نمی‌شوند؛ فقط غیرفعال می‌شوند.

## ۲. اطلاعات نسخه

~~~http
GET /api/app/version?current_version=2.3.0
Accept: application/json
~~~

این مسیر عمومی است و توکن نمی‌خواهد. محدودیت نرخ آن ۱۲۰ درخواست در دقیقه برای هر IP است.

### نمونهٔ پاسخ

~~~json
{
  "data": {
    "current_version": "2.3.0",
    "app_latest_version": "2.4.0",
    "app_min_version": null,
    "update_available": true,
    "update_required": false,
    "description": "نسخهٔ تازه با اصلاح خطاهای رزرو سالن",
    "published_at": "2026-11-28T10:30:00+03:30",
    "mandatory_at": "2026-12-01T10:30:00+03:30",
    "app_download_url": "https://cafebazaar.ir/app/ir.arad.student",
    "latest_version_code": 24,
    "latest_version_name": "2.4.0",
    "min_required_version_code": 20,
    "release_notes": "اصلاح نمایش سانس‌ها و بهبود صفحهٔ رزرو",
    "apk_size": 24576000,
    "apk_sha256": "064f7f6c2e9d3a1b5c8e0f4a7b2d9c6e3f1a8b5d2c9e6f3a0b7d4c1e8f5a2b9d",
    "download_url": "https://campus.example.ac.ir/api/app/download/24",
    "external_download_url": "https://cafebazaar.ir/app/ir.arad.student",
    "is_mandatory": false
  }
}
~~~

مقدار `apk_sha256` در پاسخ واقعی ۶۴ کاراکتر هگزادسیمال است.

### کلیدهای قدیمی (بدون تغییر در نام، مشتق از آخرین نسخهٔ فعال)

| کلید | معنا |
|---|---|
| `current_version` | همان مقدار ورودی؛ در صورت ارسال نشدن `null` |
| `app_latest_version` | `version_name` آخرین نسخهٔ فعال؛ اگر نسخهٔ فعالی نباشد `1.0.0` |
| `app_min_version` | `version_name` آخرین نسخهٔ فعال در صورت اجباری بودن؛ وگرنه `null` |
| `update_available` | نسخهٔ ورودی از `app_latest_version` کوچک‌تر است |
| `update_required` | به‌روزرسانی موجود است و آخرین نسخه اجباری است یا ۷۲ ساعت از انتشار گذشته است |
| `description` | `release_notes` آخرین نسخهٔ فعال |
| `published_at` / `mandatory_at` | زمان ثبت نسخهٔ فعال و ۷۲ ساعت بعد از آن |
| `app_download_url` | `external_download_url` در صورت ثبت، وگرنه نشانی دانلود سرور؛ بدون نسخهٔ فعال رشتهٔ خالی |

این کلیدها دیگر از جدول حذف‌شدهٔ `app_updates` یا تنظیمات `app_min_version` و `app_download_url` خوانده نمی‌شوند. اپ تازه نباید تصمیم نهایی را بر پایهٔ آن‌ها بگیرد.

### کلیدهای نسخهٔ APK

| کلید | نوع | معنا |
|---|---|---|
| `latest_version_code` | integer یا null | بزرگ‌ترین `version_code` بین نسخه‌های فعال |
| `latest_version_name` | string یا null | نام نمایشی همان نسخه |
| `min_required_version_code` | integer یا null | `version_code` آخرین نسخهٔ فعال اجباری؛ اگر نسخهٔ اجباری فعال نباشد `0` |
| `release_notes` | string یا null | یادداشت نسخه |
| `apk_size` | integer یا null | اندازهٔ فایل به بایت |
| `apk_sha256` | string یا null | SHA-256 فایل |
| `download_url` | string یا null | نشانی مطلق دانلود همان نسخه از سرور سامانه |
| `external_download_url` | string یا null | نشانی دانلود جایگزین ثبت‌شده در پنل (فقط `https`) |
| `is_mandatory` | boolean یا null | آخرین نسخهٔ فعال اجباری است یا نه |

اگر هیچ نسخهٔ فعالی وجود نداشته باشد، همهٔ کلیدهای جدول دوم `null` هستند؛ به‌جز `min_required_version_code` که در آن حالت هم `null` است. کلیدهای قدیمی در هر حالت سر جای خود هستند.

### نمونهٔ پاسخ بدون نسخهٔ فعال

~~~json
{
  "data": {
    "current_version": "2.3.0",
    "app_latest_version": "1.0.0",
    "app_min_version": null,
    "update_available": false,
    "update_required": false,
    "description": null,
    "published_at": null,
    "mandatory_at": null,
    "app_download_url": "",
    "latest_version_code": null,
    "latest_version_name": null,
    "min_required_version_code": null,
    "release_notes": null,
    "apk_size": null,
    "apk_sha256": null,
    "download_url": null,
    "external_download_url": null,
    "is_mandatory": null
  }
}
~~~

## ۳. دریافت فایل APK

~~~http
GET /api/app/download/{version_code}
Accept: application/vnd.android.package-archive
~~~

- عمومی است و توکن نمی‌خواهد؛ محدودیت نرخ ۶۰ درخواست در دقیقه برای هر IP.
- فقط نسخهٔ فعال با همان `version_code` سرو می‌شود.
- نسخهٔ غیرفعال، ناموجود یا فایل گم‌شده پاسخ `404` می‌گیرد.
- پاسخ `Content-Type: application/vnd.android.package-archive` دارد.
- هدر `ETag` برابر SHA-256 فایل است.
- درخواست `Range` برای ادامهٔ دانلود پشتیبانی می‌شود و پاسخ `206` برمی‌گردد.
- فایل از دیسک خصوصی خوانده می‌شود و مسیر واقعی فایل در پاسخ‌ها افشا نمی‌شود.

### نمونهٔ هدرهای پاسخ کامل

~~~text
HTTP/1.1 200 OK
Content-Type: application/vnd.android.package-archive
Content-Length: 24576000
Content-Disposition: attachment; filename="campus-services-2.4.0.apk"
Accept-Ranges: bytes
ETag: "064f7f6c2e9d3a1b5c8e0f4a7b2d9c6e3f1a8b5d2c9e6f3a0b7d4c1e8f5a2b9d"
Cache-Control: public, max-age=3600
X-Content-Type-Options: nosniff
~~~

### نمونهٔ پاسخ Range

~~~text
GET /api/app/download/24
Range: bytes=0-1048575

HTTP/1.1 206 Partial Content
Content-Range: bytes 0-1048575/24576000
Content-Length: 1048576
Accept-Ranges: bytes
~~~

### آخرین نسخه

~~~http
GET /download/latest
~~~

این مسیر عمومی با کد `302` به `GET /api/app/download/{version_code}` آخرین نسخهٔ فعال هدایت می‌کند. اگر نسخهٔ فعالی نباشد `404` برمی‌گردد.

### آزمایش با curl

~~~bash
curl -sS "https://campus.example.ac.ir/api/app/version?current_version=2.3.0" \
  -H "Accept: application/json"

curl -I "https://campus.example.ac.ir/api/app/download/24"

curl -L -o campus-services.apk \
  "https://campus.example.ac.ir/download/latest"

# ادامهٔ دانلود نیمه‌تمام
curl -C - -o campus-services.apk \
  "https://campus.example.ac.ir/api/app/download/24"
~~~

## ۴. منطق مقایسهٔ نسخه در اپ

- ملاک اصلی `version_code` است؛ نه `version_name`، نه `app_latest_version` قدیمی.
- `version_code` عدد صحیح و یکتا در سرور است و با هر انتشار باید بزرگ‌تر شود.
- اگر اپ فعلی نسخهٔ ۱ دارد و `latest_version_code` برابر ۱ است، به‌روزرسانی لازم نیست.
- اگر `min_required_version_code` بزرگ‌تر از نسخهٔ نصب‌شده باشد، اپ باید اجباری شود؛ حتی اگر `is_mandatory` آخرین نسخه `false` باشد (نسخهٔ اجباری قدیمی‌تر می‌تواند حداقل مجاز را تعیین کند).
- `app_latest_version`، `update_available` و `update_required` فقط برای سازگاری با اپ‌های قدیمی هستند. اپ تازه نباید تصمیم نهایی را بر پایهٔ آن‌ها بگیرد.

~~~kotlin
enum class UpdateDecision { UpToDate, Optional, Mandatory }

fun decide(
    installedVersionCode: Int,
    latestVersionCode: Int?,
    minRequiredVersionCode: Int?,
): UpdateDecision {
    val latest = latestVersionCode ?: return UpdateDecision.UpToDate
    if (latest <= installedVersionCode) return UpdateDecision.UpToDate

    val minimum = minRequiredVersionCode ?: 0
    return if (minimum > installedVersionCode) {
        UpdateDecision.Mandatory
    } else {
        UpdateDecision.Optional
    }
}
~~~

## ۵. مدل‌های Kotlin

~~~kotlin
data class VersionEnvelope(val data: AppVersionData)

data class AppVersionData(
    @SerializedName("current_version") val currentVersion: String?,
    @SerializedName("app_latest_version") val appLatestVersion: String?,
    @SerializedName("app_min_version") val appMinVersion: String?,
    @SerializedName("update_available") val updateAvailable: Boolean,
    @SerializedName("update_required") val updateRequired: Boolean,
    @SerializedName("description") val description: String?,
    @SerializedName("published_at") val publishedAt: String?,
    @SerializedName("mandatory_at") val mandatoryAt: String?,
    @SerializedName("app_download_url") val appDownloadUrl: String?,
    @SerializedName("latest_version_code") val latestVersionCode: Int?,
    @SerializedName("latest_version_name") val latestVersionName: String?,
    @SerializedName("min_required_version_code") val minRequiredVersionCode: Int?,
    @SerializedName("release_notes") val releaseNotes: String?,
    @SerializedName("apk_size") val apkSize: Long?,
    @SerializedName("apk_sha256") val apkSha256: String?,
    @SerializedName("download_url") val downloadUrl: String?,
    @SerializedName("external_download_url") val externalDownloadUrl: String?,
    @SerializedName("is_mandatory") val isMandatory: Boolean?,
)
~~~

~~~kotlin
interface AppUpdateApi {
    @GET("api/app/version")
    suspend fun version(
        @Query("current_version") currentVersion: String,
    ): VersionEnvelope
}
~~~

## ۶. دانلود و نصب امن

1. از `download_url` پاسخ استفاده کنید؛ نشانی را دستی نسازید.
2. فایل را در حافظهٔ داخلی اپ و در پوشهٔ موقت ذخیره کنید، نه روی حافظهٔ مشترک.
3. پس از دانلود، اندازهٔ فایل را با `apk_size` و هش SHA-256 را با `apk_sha256` مقایسه کنید. در صورت ناسازگاری، فایل را حذف کنید و دوباره تلاش کنید.
4. برای ادامهٔ دانلود از هدر `Range` استفاده کنید؛ هدر `ETag` را با هش ذخیره‌شده مقایسه کنید.
5. نصب را با `FileProvider` و Intent سیستم انجام دهید. مجوز نصب از منابع ناشناس باید از خود اپ گرفته شود.
6. APK باید با همان keystore نسخهٔ نصب‌شده امضا شده باشد؛ در غیر این صورت اندروید نصب را رد می‌کند.
7. برای به‌روزرسانی اجباری، صفحهٔ مسدودکننده نمایش دهید و تا نصب موفق، درخواست‌های اصلی اپ را ادامه ندهید؛ در این حالت فقط دو گزینهٔ «به‌روزرسانی در برنامه» و «دانلود مستقیم» مجاز است.
8. گزینهٔ «دانلود مستقیم» نشانی `download_url` را با `Intent(Intent.ACTION_VIEW, Uri.parse(url))` در مرورگر باز می‌کند. در این مسیر اپ نمی‌تواند فایل را تأیید کند؛ پس متن راهنمای دانلود و نصب دستی نمایش دهید. اگر در آینده `external_download_url` به‌عنوان نشانی جایگزین نمایش داده شود، باید `https` باشد و دامنه‌اش می‌تواند با هاست `API_BASE_URL` متفاوت باشد.

نمونهٔ بررسی هش:

~~~kotlin
fun sha256Hex(bytes: ByteArray): String =
    MessageDigest.getInstance("SHA-256")
        .digest(bytes)
        .joinToString("") { "%02x".format(it) }

val valid = sha256Hex(downloadedBytes).equals(expectedSha256, ignoreCase = true) &&
    downloadedBytes.size.toLong() == expectedSize
~~~

## ۷. انتشار نسخه در پنل

مسیر پنل: `/admin/app-releases` با مجوزهای `app_releases.view`، `app_releases.create` و `app_releases.update`.

در فرم بارگذاری:

- فایل باید پسوند `apk` داشته باشد، محتوای آن با امضای `PK` شروع شود و داخل آرشیو `AndroidManifest.xml` داشته باشد.
- `version_code` باید عدد صحیح مثبت، یکتا و بزرگ‌تر از آخرین نسخهٔ فعال باشد.
- `version_name` قالب `1.4.0` دارد و فقط نمایشی است.
- اندازه و SHA-256 توسط سرور محاسبه می‌شوند و قابل ویرایش نیستند.
- «نشانی دانلود جایگزین» اختیاری است و فقط باید با `https://` شروع شود؛ این نشانی در پاسخ API به‌صورت `external_download_url` می‌آید و در ویرایش نسخه قابل تغییر است.
- اگر `aapt2` یا `apkanalyzer` روی سرور نصب و در `.env` تنظیم شده باشد، `versionCode` و نام بستهٔ داخل APK با مقادیر فرم مقایسه می‌شوند.
- پس از ثبت، فایل قابل جایگزینی نیست؛ نسخه هم حذف نمی‌شود. برای توقف توزیع، فقط گزینهٔ «فعال» را خاموش کنید.
- هر بارگذاری و هر تغییر وضعیت در `activity_logs` ثبت می‌شود.
- فقط یک نسخهٔ فعال اجباری می‌تواند حداقل نسخهٔ مجاز را بالا ببرد.

## ۸. استقرار روی سرور

### پیش‌نیازهای اپلیکیشن

~~~bash
php artisan migrate --force
php artisan storage:link
~~~

پوشهٔ `storage/app/private/apk` باید برای کاربر وب‌سرور قابل نوشتن باشد. این پوشه نباید داخل `public` باشد. برای پشتیبان‌گیری، هم پایگاه داده و هم این پوشه را جداگانه نگه دارید.

### تنظیمات محیطی

| متغیر | پیش‌فرض | توضیح |
|---|---|---|
| `APP_RELEASE_DISK` | `local` | دیسک ذخیرهٔ APK؛ دیسک `local` ریشهٔ خصوصی دارد |
| `APP_RELEASE_DIRECTORY` | `apk` | پوشهٔ نسبی داخل دیسک |
| `APP_RELEASE_MAX_APK_MB` | `150` | سقف حجم فایل در پنل |
| `APP_RELEASE_PACKAGE_NAME` | خالی | نام بستهٔ موردانتظار مثل `ir.ac.university.campus` |
| `APP_RELEASE_AAPT2_PATH` | `aapt2` | مسیر یا نام اجرایی aapt2 |
| `APP_RELEASE_APKANALYZER_PATH` | `apkanalyzer` | مسیر یا نام اجرایی apkanalyzer |

`APP_URL` را با دامنهٔ نهایی و `https://` تنظیم کنید؛ `download_url` از همین مقدار ساخته می‌شود.

### محدودیت‌های آپلود

مقادیر اندازه‌گیری‌شده روی نصب فعلی WAMP:

| تنظیم | مقدار فعلی | مقدار پیشنهادی |
|---|---|---|
| `upload_max_filesize` | `2M` | `160M` |
| `post_max_size` | `8M` | `170M` |
| `memory_limit` | `128M` | `256M` |
| `max_execution_time` | `0` | `300` |
| `max_input_time` | پیش‌فرض | `300` |

بدون تغییر `upload_max_filesize` و `post_max_size`، بارگذاری فایل‌های بزرگ‌تر از ۲ مگابایت در پنل شکست می‌خورد. بعد از تغییر `php.ini`، سرویس Apache و PHP را ری‌استارت کنید.

برای Apache، اگر `LimitRequestBody` تنظیم نشده باشد مقدار پیش‌فرض `0` یعنی بدون محدودیت است؛ در صورت تنظیم، آن را حداقل `178257920` (۱۷۰ مگابایت) بگذارید.

برای Nginx:

~~~nginx
client_max_body_size 170m;
fastcgi_read_timeout 300s;
proxy_read_timeout 300s;
~~~

اگر پشت reverse proxy هستید، همین سقف را در لایهٔ پروکسی هم اعمال کنید.

### HTTPS

دانلود APK و بررسی هش فقط روی HTTPS معنا دارد. گواهی معتبر نصب کنید و HTTP را به HTTPS هدایت کنید. اپ نباید گواهی نامعتبر را بپذیرد.

### Xdebug

اگر Xdebug روی PHP تولیدی فعال است، آن را خاموش کنید؛ بارگذاری فایل بزرگ و تولید پاسخ دانلود را کند می‌کند.

## ۹. خطاهای رایج

| وضعیت | معنا | اقدام |
|---|---|---|
| `404` در دانلود | نسخه غیرفعال است، وجود ندارد یا فایل روی دیسک نیست | نسخهٔ فعال را بررسی و فایل را دوباره بارگذاری کنید |
| `422` در پنل | فایل APK نامعتبر، حجم بیش از سقف، `version_code` تکراری یا کوچک‌تر | پیام فرم را بخوانید و مقدار درست را وارد کنید |
| `413` هنگام آپلود | محدودیت وب‌سرور یا PHP | مقادیر بخش ۸ را افزایش دهید |
| `429` | عبور از محدودیت نرخ | درخواست را با فاصلهٔ بیشتر تکرار کنید |
| هش ناسازگار در اپ | فایل ناقص یا تغییرکرده | فایل را حذف و با `Range` یا از ابتدا دوباره دانلود کنید |

## ۱۰. سازگاری با اپ فعلی

- مسیر `GET /api/app/version` و کلیدهای قدیمی آن دست‌نخورده‌اند.
- جدول `app_updates`، مدل `AppUpdate`، صفحهٔ پنل «درخواست‌های به‌روزرسانی» و مجوزهای `app_updates.*` حذف شده‌اند. ردیف‌های احتمالی `app_min_version` و `app_download_url` در جدول `settings` دست‌نخورده‌اند، اما دیگر منبع پاسخ API نیستند.
- اپ قدیمی می‌تواند بدون تغییر ادامه دهد؛ اپ تازه باید کلیدهای `latest_version_code`، `min_required_version_code` و `download_url` را جدی بگیرد. `external_download_url` فقط نشانی جایگزین نمایشی است؛ پیاده‌سازی فعلی دیالوگ، «دانلود مستقیم» را از `download_url` در مرورگر باز می‌کند.
- اگر هیچ نسخهٔ APK فعالی ثبت نشده باشد، کلیدهای تازه و `external_download_url` برابر `null` هستند و رفتار قبلی اپ حفظ می‌شود.