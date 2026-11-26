# مستندات API اعلان‌های درون‌برنامه‌ای برای اپ اندروید

این سند قرارداد کامل سیستم اعلان درون‌برنامه‌ای را توضیح می‌دهد: فهرست اعلان‌ها، شمار خوانده‌نشده‌ها، علامت‌گذاری خوانده‌شده و پیشنهاد polling در اپ.

- آخرین به‌روزرسانی: ۲۰۲۶-۱۱-۲۶
- در این نسخه اعلان فقط درون‌برنامه‌ای است؛ پوش خارجی (FCM و مانند آن) پیاده نشده و ساختار سرور برای افزودن کانال‌های بعدی باز است.
- همهٔ مسیرها با Sanctum (`Authorization: Bearer`) و حساب فعال (middleware `EnsureActiveUser`) در دسترس‌اند.
- هر کاربر فقط اعلان‌های خودش را می‌بیند؛ اعلان متعلق به کاربر دیگر 404 برمی‌گرداند.
- تاریخ‌ها ISO 8601 با offset منطقهٔ زمانی `Asia/Tehran` هستند.
- پاسخ‌های نمونهٔ این سند با curl از یک پایگاه دادهٔ موقت و دادهٔ ساختگی گرفته شده‌اند. هیچ رمز، توکن یا هویت واقعی در سند نیست.
- خروجی خام Laravel متن فارسی را به‌صورت Unicode escape (`\u06xx`) برمی‌گرداند؛ برای خوانایی، نمونه‌های زیر به فارسی برگردانده شده‌اند و ساختار JSON تغییری نکرده است.
- قرارداد ماشین‌خوان همین مسیرها در `docs/openapi.json` (خروجی Scramble) نیز موجود است.

## ۱. قراردادهای عمومی

### آدرس پایه و هدرها

~~~text
Base URL: https://YOUR_HOST/api
Accept: application/json
Authorization: Bearer <ACCESS_TOKEN>
~~~

هدر `Content-Type: application/json` برای این مسیرها لازم نیست؛ همهٔ درخواست‌ها بدون بدنه‌اند.

توکن را از مسیرهای ورود موجود بگیرید:

- ورود محلی: `POST /api/login` با `national_id`، `password`، `captcha_key` و `captcha_answer`.
- ورود ساماد: `POST /api/auth/samad` با `samad_token`، `national_id`، `student_number`، `first_name` و `last_name`.

توکن را فقط در حافظهٔ امن دستگاه نگه دارید و در لاگ، پیام خطا یا گزارش crash چاپ نکنید.

### احراز هویت و محدودیت نرخ

| مسیر | احراز هویت |
|---|---|
| `GET /api/notifications` | Bearer؛ حساب فعال |
| `GET /api/notifications/unread-count` | Bearer؛ حساب فعال |
| `POST /api/notifications/{notification}/read` | Bearer؛ حساب فعال |
| `POST /api/notifications/read-all` | Bearer؛ حساب فعال |

این چهار مسیر سقف مشترک **۱۲۰ درخواست در دقیقه برای هر کاربر** دارند. با فاصلهٔ ۳۰ تا ۶۰ ثانیه در polling به‌راحتی زیر سقف می‌مانید. هنگام عبور از سقف، پاسخ `429` و هدر `Retry-After` برمی‌گردد.

### قالب زمان

| مقدار | قالب | نمونه |
|---|---|---|
| `created_at` | ISO 8601 با offset | `2026-11-26T11:05:08+03:30` |

`created_at` را برای نمایش تاریخ/ساعت به وقت محلی تبدیل کنید. مقدار مرجع همیشه ساعت سرور است.

## ۲. فهرست endpointها

| متد | مسیر | کاربرد |
|---|---|---|
| GET | `/api/notifications?after_id=&limit=20` | فهرست اعلان‌ها از جدید به قدیم؛ با `after_id` فقط اعلان‌های تازه‌تر |
| GET | `/api/notifications/unread-count` | فقط شمار خوانده‌نشده‌ها (سبک، مناسب پولینگ بج) |
| POST | `/api/notifications/{notification}/read` | علامت‌گذاری یک اعلان به‌عنوان خوانده‌شده |
| POST | `/api/notifications/read-all` | علامت‌گذاری همهٔ اعلان‌های خوانده‌نشده |

هیچ endpointای برای ویرایش یا حذف اعلان وجود ندارد؛ اعلان‌ها فقط‌خواندنی‌اند.

## ۳. ساختار اعلان

هر آیتم اعلان این فیلدها را دارد:

| فیلد | نوع | توضیح |
|---|---|---|
| `id` | عدد صحیح | شناسهٔ اعلان؛ برای صفحه‌بندی و `after_id` استفاده شود |
| `type` | رشته | گونهٔ اعلان؛ جدول بخش ۴ |
| `title` | رشته | عنوان فارسی، حداکثر ۱۲۰ نویسه |
| `body` | رشته | متن فارسی، حداکثر ۲۵۵ نویسه |
| `data` | شیء یا `null` | فقط شناسه‌های مرتبط؛ جدول بخش ۴ |
| `is_read` | boolean | آیا اعلان خوانده شده است |
| `created_at` | رشته | زمان ساخت با ISO 8601 |

`data` هرگز متن تیکت، نام، کدملی، شماره تلفن یا رمز ندارد؛ فقط شناسهٔ موجودیت مرتبط است. برای نمایش متن همیشه از `title` و `body` استفاده کنید.

## ۴. گونهٔ اعلان (`type`) و `data`

| `type` | برچسب فارسی | کلیدهای `data` | پیشنهاد رفتار در اپ |
|---|---|---|---|
| `ticket_replied` | پاسخ جدید تیکت | `ticket_id` | باز کردن صفحهٔ تیکت با `ticket_id` |
| `ticket_closed` | بسته شدن تیکت | `ticket_id` | باز کردن صفحهٔ تیکت (بسته) |
| `guest_request_updated` | به‌روزرسانی درخواست میهمانی | `guest_request_id` | باز کردن صفحهٔ درخواست میهمانی |
| `announcement` | اطلاعیه | `announcement_id` | نمایش صفحهٔ جزئیات از روی `title` و `body` |

- `ticket_replied` عمداً متن پاسخ ادمین را حمل نمی‌کند؛ کاربر برای دیدن متن به اپ و صفحهٔ تیکت می‌رود.
- برای نوع ناشناخته، اپ نباید crash کند؛ فقط `title`/`body` را نشان دهد و `data` را نادیده بگیرد. سرور ممکن است در آینده نوع تازه اضافه کند.

## ۵. فهرست اعلان‌ها

`GET /api/notifications?after_id=&limit=20`

پارامترها:

| پارامتر | نوع | پیش‌فرض | قواعد |
|---|---|---|---|
| `after_id` | عدد صحیح | ندارد | اختیاری؛ باید ≥ ۱. فقط اعلان‌های با `id` بزرگ‌تر برگردانده می‌شوند |
| `limit` | عدد صحیح | ۲۰ | اختیاری؛ بین ۱ تا ۵۰ |

پاسخ:

| فیلد | نوع | توضیح |
|---|---|---|
| `items` | آرایه | اعلان‌ها از جدید به قدیم (بر اساس `id` نزولی) |
| `unread_count` | عدد صحیح | شمار خوانده‌نشده‌های کل حساب (نه فقط `items`) |
| `latest_id` | عدد صحیح یا `null` | بزرگ‌ترین `id` اعلان کاربر؛ اگر هیچ اعلانی نباشد `null` |

نکته: اگر `after_id` بزرگ‌تر از `latest_id` بفرستید (مثلاً بعد از نصب دوباره یا پاک شدن حافظهٔ محلی)، `items` خالی برمی‌گردد ولی `unread_count` و `latest_id` همچنان درست‌اند.

درخواست واقعی:

~~~bash
curl -s "https://YOUR_HOST/api/notifications" \
  -H "Accept: application/json" \
  -H "Authorization: Bearer <ACCESS_TOKEN>"
~~~

پاسخ واقعی (HTTP 200):

~~~json
{
  "items": [
    {
      "id": 3,
      "type": "guest_request_updated",
      "title": "به‌روزرسانی درخواست میهمانی",
      "body": "درخواست میهمانی شما تأیید شد.",
      "data": {"guest_request_id": 42},
      "is_read": true,
      "created_at": "2026-11-26T11:05:08+03:30"
    },
    {
      "id": 2,
      "type": "announcement",
      "title": "اطلاعیهٔ آزمایشی",
      "body": "متن اطلاعیه برای دانشجویان فعال.",
      "data": {"announcement_id": 1},
      "is_read": false,
      "created_at": "2026-11-26T11:05:08+03:30"
    },
    {
      "id": 1,
      "type": "ticket_replied",
      "title": "پاسخ جدید برای تیکت شما",
      "body": "برای تیکت شما پاسخ تازه‌ای ثبت شد. برای مشاهده به برنامه مراجعه کنید.",
      "data": {"ticket_id": 5},
      "is_read": false,
      "created_at": "2026-11-26T11:05:08+03:30"
    }
  ],
  "unread_count": 2,
  "latest_id": 3
}
~~~

### فهرست با `after_id` (پولینگ)

درخواست واقعی:

~~~bash
curl -s "https://YOUR_HOST/api/notifications?after_id=2&limit=20" \
  -H "Accept: application/json" \
  -H "Authorization: Bearer <ACCESS_TOKEN>"
~~~

پاسخ واقعی (HTTP 200):

~~~json
{
  "items": [
    {
      "id": 3,
      "type": "guest_request_updated",
      "title": "به‌روزرسانی درخواست میهمانی",
      "body": "درخواست میهمانی شما تأیید شد.",
      "data": {"guest_request_id": 42},
      "is_read": true,
      "created_at": "2026-11-26T11:05:08+03:30"
    }
  ],
  "unread_count": 2,
  "latest_id": 3
}
~~~

### خطای اعتبارسنجی

درخواست `?after_id=0&limit=51` پاسخ HTTP 422 می‌دهد:

~~~json
{
  "message": "شناسهٔ مبدأ باید بزرگ‌تر از صفر باشد. (and 1 more error)",
  "errors": {
    "after_id": ["شناسهٔ مبدأ باید بزرگ‌تر از صفر باشد."],
    "limit": ["تعداد اعلان‌ها نباید بیشتر از ۵۰ باشد."]
  }
}
~~~

## ۶. شمار خوانده‌نشده‌ها

`GET /api/notifications/unread-count`

درخواست واقعی:

~~~bash
curl -s "https://YOUR_HOST/api/notifications/unread-count" \
  -H "Accept: application/json" \
  -H "Authorization: Bearer <ACCESS_TOKEN>"
~~~

پاسخ واقعی (HTTP 200):

~~~json
{"unread_count": 2}
~~~

این مسیر برای به‌روزرسانی بج اعلان سبک‌ترین گزینه است؛ اگر فقط شمار می‌خواهید، به‌جای فهرست کامل از این مسیر استفاده کنید.

## ۷. علامت‌گذاری یک اعلان به‌عنوان خوانده‌شده

`POST /api/notifications/{notification}/read`

بدنه ندارد. اگر اعلان قبلاً خوانده شده باشد، دوباره هم قابل صدا زدن است (idempotent) و همان پاسخ موفق را می‌دهد.

درخواست واقعی:

~~~bash
curl -s -X POST "https://YOUR_HOST/api/notifications/1/read" \
  -H "Accept: application/json" \
  -H "Authorization: Bearer <ACCESS_TOKEN>"
~~~

پاسخ واقعی (HTTP 200):

~~~json
{
  "message": "اعلان خوانده‌شده علامت‌گذاری شد.",
  "data": {
    "id": 1,
    "type": "ticket_replied",
    "title": "پاسخ جدید برای تیکت شما",
    "body": "برای تیکت شما پاسخ تازه‌ای ثبت شد. برای مشاهده به برنامه مراجعه کنید.",
    "data": {"ticket_id": 5},
    "is_read": true,
    "created_at": "2026-11-26T11:05:08+03:30"
  },
  "unread_count": 1
}
~~~

- `unread_count` مقدار به‌روزشدهٔ کل حساب پس از این عملیات است؛ نیازی به درخواست جداگانه برای بج نیست.
- اعلان متعلق به کاربر دیگر یا شناسهٔ ناموجود، HTTP 404 با بدنهٔ فارسی برمی‌گرداند (بخش ۹).

## ۸. علامت‌گذاری همه به‌عنوان خوانده‌شده

`POST /api/notifications/read-all`

بدنه ندارد. فقط اعلان‌های خوانده‌نشدهٔ همان کاربر تغییر می‌کنند.

درخواست واقعی:

~~~bash
curl -s -X POST "https://YOUR_HOST/api/notifications/read-all" \
  -H "Accept: application/json" \
  -H "Authorization: Bearer <ACCESS_TOKEN>"
~~~

پاسخ واقعی (HTTP 200):

~~~json
{
  "message": "همهٔ اعلان‌ها خوانده‌شده علامت‌گذاری شدند.",
  "updated_count": 1
}
~~~

`updated_count` فقط تعداد اعلان‌هایی است که پیش از این عملیات خوانده‌نشده بودند. اگر چیزی برای خواندن نباشد `updated_count` برابر `0` است. پس از این عملیات، `GET /api/notifications/unread-count` مقدار `{"unread_count": 0}` می‌دهد.

## ۹. خطاها

| وضعیت | معنا | بدنهٔ نمونه |
|---|---|---|
| 401 | توکن ارسال نشده، منقضی یا نامعتبر | `{"message": "Unauthenticated."}` |
| 403 | حساب غیرفعال است (`EnsureActiveUser`) | پیام فارسی وضعیت حساب از middleware |
| 404 | اعلان وجود ندارد یا متعلق به کاربر دیگری است | `{"message": "اعلان موردنظر پیدا نشد."}` |
| 422 | پارامتر `after_id` یا `limit` نامعتبر | ساختار `errors` مطابق بخش ۵ |
| 429 | عبور از سقف ۱۲۰ درخواست در دقیقه | بدنهٔ محدودیت نرخ؛ هدر `Retry-After` را رعایت کنید |

پاسخ 404 برای اعلان کاربر دیگر:

~~~json
{"message": "اعلان موردنظر پیدا نشد."}
~~~

اپ باید 404 را به‌عنوان «اعلان حذف/در دسترس نیست» مدیریت کند و در صورت نیاز فهرست را دوباره بگیرد؛ 401 را به جریان ورود دوباره هدایت کند؛ و برای 429 تا زمان `Retry-After` پولینگ را متوقف کند.

## ۱۰. مدل‌های Kotlin (kotlinx.serialization)

پیکربندی پیشنهادی JSON برای تحمل فیلدهای تازه در آینده:

~~~kotlin
val notificationsJson = Json {
    ignoreUnknownKeys = true
    explicitNulls = false
}

@Serializable
data class NotificationItem(
    val id: Long,
    val type: String,
    val title: String,
    val body: String,
    val data: NotificationData? = null,
    @SerialName("is_read") val isRead: Boolean,
    @SerialName("created_at") val createdAt: String,
)

@Serializable
data class NotificationData(
    @SerialName("ticket_id") val ticketId: Long? = null,
    @SerialName("guest_request_id") val guestRequestId: Long? = null,
    @SerialName("announcement_id") val announcementId: Long? = null,
)

@Serializable
data class NotificationPage(
    val items: List<NotificationItem>,
    @SerialName("unread_count") val unreadCount: Int,
    @SerialName("latest_id") val latestId: Long? = null,
)

@Serializable
data class UnreadCountResponse(
    @SerialName("unread_count") val unreadCount: Int,
)

@Serializable
data class MarkReadResponse(
    val message: String,
    val data: NotificationItem,
    @SerialName("unread_count") val unreadCount: Int,
)

@Serializable
data class ReadAllResponse(
    val message: String,
    @SerialName("updated_count") val updatedCount: Int,
)
~~~

نگاشت `type` به صفحهٔ مقصد:

~~~kotlin
fun NotificationItem.destination(): NotificationDestination = when (type) {
    "ticket_replied", "ticket_closed" ->
        data?.ticketId?.let(NotificationDestination::Ticket) ?: NotificationDestination.List
    "guest_request_updated" ->
        data?.guestRequestId?.let(NotificationDestination::GuestRequest) ?: NotificationDestination.List
    "announcement" -> NotificationDestination.Announcement(title, body)
    else -> NotificationDestination.List
}
~~~

`NotificationDestination` و کلاس‌های صفحه، بخشی از پروژهٔ اپ‌اند و این‌جا فقط نقشهٔ نگاشت نمایش داده شده است. برای گونهٔ ناشناخته، اپ فقط `title` و `body` را نشان دهد.

## ۱۱. پولینگ و استفاده از `latest_id`

پیشنهاد:

| وضعیت اپ | بازهٔ پولینگ | مسیر پیشنهادی |
|---|---|---|
| اپ در پیش‌زمینه و صفحهٔ اعلان‌ها باز است | هر ۳۰ تا ۶۰ ثانیه | `GET /api/notifications?after_id={latestId}` |
| اپ در پیش‌زمینه ولی صفحهٔ دیگری باز است | هر ۶۰ ثانیه | `GET /api/notifications/unread-count` |
| اپ در پس‌زمینه یا بسته است | بدون پولینگ | در بازگشت به پیش‌زمینه یک‌بار فهرست را بگیرید |

الگوریتم:

1. بار اول `latestId = null` را در حافظهٔ محلی ذخیره کنید.
2. `GET /api/notifications` را بدون `after_id` صدا بزنید؛ `latest_id` پاسخ را ذخیره و آیتم‌ها را به فهرست محلی اضافه کنید (با `id` یکتا).
3. در پولینگ بعدی `after_id=latestId` بفرستید؛ فقط اعلان‌های تازه برمی‌گردند و پاسخ کوچک می‌ماند.
4. پس از هر پاسخ موفق، `latestId = max(latestId, response.latestId)` و بج را با `unread_count` به‌روز کنید.
5. هنگام باز کردن یک اعلان `POST /api/notifications/{id}/read` و برای پاک کردن بج «همه را خواندم» `POST /api/notifications/read-all` را صدا بزنید و بج را از پاسخ به‌روز کنید.
6. پس از logout، `latestId` و فهرست محلی را پاک کنید تا با حساب بعدی قاطی نشود.

نکته‌ها:

- `after_id` فقط برای گرفتن اعلان‌های تازه است؛ برای دریافت تاریخچهٔ قدیمی‌تر پارامتری وجود ندارد. در صورت نیاز به صفحه‌بندی قدیمی‌تر، تغییر آیندهٔ API اعلام می‌شود.
- چون `latest_id` بزرگ‌ترین شناسهٔ کاربر است، حتی اگر همهٔ اعلان‌ها خوانده شده باشند هم مقدار معتبر دارد؛ مقدار `null` فقط یعنی هنوز اعلانی برای این کاربر ساخته نشده است.
- اگر پاسخ 401 گرفتید، پولینگ را متوقف و کاربر را به ورود هدایت کنید؛ اگر 429 گرفتید، تا `Retry-After` صبر کنید.
- در آینده ممکن است کانال پوش (FCM و مانند آن) از سمت سرور فعال شود؛ در آن صورت می‌توان پولینگ بج را سبک‌تر یا غیرفعال کرد. قرارداد فعلی اپ تغییری نمی‌کند و همین endpointها مرجع وضعیت می‌مانند.

## ۱۲. حریم خصوصی

- اعلان هر کاربر فقط با توکن خود او در دسترس است و اعلان کاربر دیگر 404 می‌شود.
- `data` فقط شناسه‌های عددی دارد؛ متن تیکت، پاسخ ادمین، نام، کدملی، شماره تماس، رمز یا توکن در اعلان قرار نمی‌گیرد.
- اعلان‌ها را در log یا analytics اپ به‌صورت کامل چاپ نکنید؛ `title` و `body` ممکن است اطلاعات شخصی محدود داشته باشند.
