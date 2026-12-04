# ورود و احراز هویت در برنامهٔ اندروید

این سند قرارداد جاری API ورود را برای تیم اندروید توضیح می‌دهد. همهٔ مسیرها با پیشوند `/api` هستند و پاسخ‌ها JSON‌اند.

## ۱. روش‌های ورود

`GET /api/auth/methods`

```json
{
  "direct": true,
  "samad": false
}
```

`samad` فقط وقتی `true` است که سرور با `SAMAD_LOGIN_ENABLED=true` و یک بررسی‌کنندهٔ رسمی سماد پیکربندی شده باشد. در غیر این صورت مسیر سماد وجود ندارد و پاسخ آن `404` است.

## ۲. کپچا

`GET /api/captcha`

```json
{
  "key": "Yt7...",
  "image": "data:image/png;base64,...",
  "expires_in": 180
}
```

پاسخ کپچا در سرور یک‌بار مصرف می‌شود. تصویر را نمایش دهید و `key` را همراه پاسخ کاربر بفرستید.

## ۳. ورود مستقیم

`POST /api/login`

```json
{
  "student_number": "<شمارهٔ دانشجویی>",
  "national_id": "<کد ملی ۱۰ رقمی>",
  "password": "<گذرواژه>",
  "captcha_key": "Yt7...",
  "captcha_answer": "AB12C"
}
```

ارقام فارسی و عربی در `student_number` و `national_id` در سرور به رقم لاتین تبدیل می‌شوند. ورود فقط وقتی موفق است که هر سه مقدار هویتی با یک حساب دانشجوی فعال مطابق باشد.

پاسخ موفق:

```json
{
  "data": {
    "id": 12,
    "first_name": "سارا",
    "last_name": "احمدی",
    "national_id": "001****678",
    "student_number": "40123456",
    "phone": "0912***4567",
    "gender": "female",
    "course_type": "daily",
    "role": "student",
    "status": "active",
    "must_change_password": false,
    "capabilities": {
      "can_use_self": false,
      "can_use_dorm": false,
      "samad_linked": false,
      "must_change_password": false
    },
    "created_at": "1405/08/28"
  },
  "token": "12|plain-text-token",
  "token_type": "Bearer",
  "must_change_password": false
}
```

توکن را در هدر `Authorization: Bearer <token>` بفرستید. عمر پیش‌فرض توکن ۳۰ روز است و با `SANCTUM_TOKEN_EXPIRATION_MINUTES` قابل تغییر است.

## ۴. خطاهای ورود

| وضعیت | کد | معنا |
| --- | --- | --- |
| 401 | `invalid_credentials` | هر ترکیبی از شمارهٔ دانشجویی، کد ملی یا گذرواژه نادرست است؛ پیام همهٔ حالت‌ها یکسان است |
| 403 | `initial_password_expired` | رمز اولیه منقضی شده؛ دانشجو باید به دفتر دانشگاه مراجعه کند |
| 422 | — | ورودی نامعتبر یا کپچا نادرست/منقضی |
| 429 | `too_many_attempts` | قفل موقت به دلیل تلاش‌های ناموفق |

نمونهٔ پاسخ یکسان:

```json
{
  "message": "اطلاعات واردشده درست نیست.",
  "code": "invalid_credentials"
}
```

قفل تدریجی برای هر حساب (ترکیب شمارهٔ دانشجویی و کد ملی) و هر IP جداگانه در بازهٔ یک‌ساعته اعمال می‌شود:

| تعداد خطا | مدت قفل |
| --- | --- |
| ۵ | ۶۰ ثانیه |
| ۸ | ۳۰۰ ثانیه |
| ۱۲ | ۹۰۰ ثانیه |

پاسخ `429` شامل `retry_after` (ثانیه) و هدر `Retry-After` است:

```json
{
  "message": "به دلیل تلاش‌های ناموفق، ورود موقتاً قفل شده است. لطفاً بعداً دوباره تلاش کنید.",
  "code": "too_many_attempts",
  "retry_after": 60
}
```

## ۵. تغییر اجباری گذرواژه

اگر `must_change_password` برابر `true` باشد، توکن صادرشده فقط به این مسیرها دسترسی دارد:

- `GET /api/me`
- `POST /api/auth/change-password`
- `POST /api/logout`
- `POST /api/auth/logout-all`

سایر مسیرها با `403` و کد ثابت پاسخ می‌دهند:

```json
{
  "message": "برای ادامه باید گذرواژهٔ اولیه را تغییر دهید.",
  "code": "password_change_required"
}
```

`POST /api/auth/change-password`

```json
{
  "current_password": "<گذرواژهٔ فعلی>",
  "password": "<گذرواژهٔ تازه>",
  "password_confirmation": "<تکرار گذرواژهٔ تازه>"
}
```

قواعد گذرواژهٔ تازه:

- حداقل ۸ نویسه
- برابر یا شامل کد ملی، شمارهٔ دانشجویی یا شمارهٔ همراه نباشد
- جزو فهرست کوچک گذرواژه‌های رایج نباشد
- با گذرواژهٔ فعلی یکسان نباشد

پاسخ موفق، توکن تازه و عادی برمی‌گرداند و همهٔ توکن‌های قبلی باطل می‌شوند:

```json
{
  "message": "گذرواژهٔ شما با موفقیت تغییر کرد.",
  "data": { "...": "..." },
  "token": "13|new-plain-text-token",
  "token_type": "Bearer",
  "must_change_password": false
}
```

پس از موفقیت، اعلان «رمز شما تغییر کرد» برای کاربر ثبت می‌شود.

## ۶. دسترسی‌ها

`GET /api/me` فیلد `capabilities` را برمی‌گرداند:

| کلید | معنا |
| --- | --- |
| `can_use_self` | استفاده از خدمات سلف، فقط برای حساب متصل به سماد |
| `can_use_dorm` | استفاده از خدمات خوابگاه، فقط برای حساب متصل به سماد |
| `samad_linked` | حساب دست‌کم یک‌بار با سماد وارد شده است |
| `must_change_password` | کاربر هنوز باید رمز اولیه را تغییر دهد |

دسته‌بندی‌هایی که «فقط سماد» هستند (و فرزندانشان) برای کاربران بدون اتصال سماد در `GET /api/categories` نمایش داده نمی‌شوند. ثبت تیکت در این دسته‌ها و `GET /api/guest-requests` برای این کاربران `403` برمی‌گرداند:

```json
{
  "message": "این بخش فقط برای ورود از طریق سماد فعال است.",
  "code": "samad_required"
}
```

فرم عمومی `POST /api/guest-requests` بدون ورود تغییر نکرده است.

## ۷. ورود با سماد

`POST /api/auth/samad` (فقط وقتی سرویس فعال است)

```json
{
  "samad_token": "<اثبات هویت صادرشده توسط سماد>"
}
```

- هویت فقط در سرور و با بررسی‌کنندهٔ رسمی سماد تأیید می‌شود؛ هیچ فیلد هویتی از بدنهٔ درخواست پذیرفته نمی‌شود.
- حساب جدید ساخته نمی‌شود؛ فقط حساب از پیش ساخته‌شده‌ای که کد ملی و شمارهٔ دانشجویی تأییدشدهٔ آن با رکورد سماد یکی باشد وصل می‌شود.
- اثبات هویت در دیتابیس، کش، نشست یا لاگ ذخیره نمی‌شود.
- پاسخ موفق همان ساختار ورود مستقیم را دارد؛ `capabilities.samad_linked` برابر `true` است.

| وضعیت | کد | معنا |
| --- | --- | --- |
| 401 | `samad_verification_failed` | اثبات هویت تأیید نشد |
| 403 | `samad_account_not_found` | حسابی با این هویت وجود ندارد |
| 403 | `account_inactive` | حساب فعال نیست |
| 429 | — | محدودیت تعداد درخواست |

نکته: تا زمان پیکربندی بررسی‌کنندهٔ رسمی، پیاده‌سازی پیش‌فرض `NotConfiguredVerifier` همهٔ درخواست‌ها را رد می‌کند و سرویس نباید فعال شود.

## ۸. خروج

- `POST /api/logout`: فقط توکن جاری را باطل می‌کند.
- `POST /api/auth/logout-all`: همهٔ توکن‌های حساب را باطل می‌کند.

## ۹. مدل‌های Kotlin

```kotlin
data class LoginRequest(
    @SerializedName("student_number") val studentNumber: String,
    @SerializedName("national_id") val nationalId: String,
    val password: String,
    @SerializedName("captcha_key") val captchaKey: String,
    @SerializedName("captcha_answer") val captchaAnswer: String,
)

data class ChangePasswordRequest(
    @SerializedName("current_password") val currentPassword: String,
    val password: String,
    @SerializedName("password_confirmation") val passwordConfirmation: String,
)

data class Capabilities(
    @SerializedName("can_use_self") val canUseSelf: Boolean,
    @SerializedName("can_use_dorm") val canUseDorm: Boolean,
    @SerializedName("samad_linked") val samadLinked: Boolean,
    @SerializedName("must_change_password") val mustChangePassword: Boolean,
)

data class UserDto(
    val id: Int,
    @SerializedName("first_name") val firstName: String,
    @SerializedName("last_name") val lastName: String,
    @SerializedName("national_id") val maskedNationalId: String,
    @SerializedName("student_number") val studentNumber: String,
    val phone: String?,
    val gender: String,
    @SerializedName("course_type") val courseType: String?,
    val role: String,
    val status: String,
    @SerializedName("must_change_password") val mustChangePassword: Boolean,
    val capabilities: Capabilities,
    @SerializedName("created_at") val createdAt: String,
)

data class LoginResponse(
    val data: UserDto,
    val token: String,
    @SerializedName("token_type") val tokenType: String,
    @SerializedName("must_change_password") val mustChangePassword: Boolean,
)

data class ApiError(
    val message: String,
    val code: String? = null,
    @SerializedName("retry_after") val retryAfter: Int? = null,
)

data class MethodsResponse(val direct: Boolean, val samad: Boolean)
```

## ۱۰. بازیابی گذرواژه

در این نسخه بازیابی خودکار گذرواژه وجود ندارد. مسیر آینده از طریق قرارداد `RecoveryChannel` آماده است؛ تا آن زمان دانشجو باید برای بازنشانی به دفتر دانشگاه مراجعه کند.
