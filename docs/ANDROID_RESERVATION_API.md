# راهنمای API رزرو سالن برای اپ اندروید

این راهنما قرارداد صفحه‌های ۰۹، ۱۰ و ۱۱ را توضیح می‌دهد. تاریخ‌ها میلادی و منطقهٔ زمانی محاسبه‌ها Asia/Tehran است. ساعت‌ها با قالب HH:mm برمی‌گردند.

## مسیرها

| مسیر | کاربرد | احراز هویت |
|---|---|---|
| GET /api/halls | فهرست سالن‌های فعال، ورزش‌های مجاز و برنامهٔ هفتگی | ندارد |
| GET /api/halls/{hall}/slots?date=YYYY-MM-DD | مسیر قبلی برای وضعیت آزاد بودن سانس‌های یک روز | ندارد |
| GET /api/halls/{hall}/availability?from=YYYY-MM-DD | جزئیات بازه، وضعیت سانس، رزرو من و جزئیات رزرو دیگران | Bearer لازم |
| GET /api/reservations | فهرست رزروهای همان کاربر | ندارد؛ کدملی و شماره دانشجویی |
| POST /api/reservations | ثبت رزرو | ندارد؛ کدملی و شماره دانشجویی |
| POST /api/reservations/{reservation}/cancel | لغو رزرو متعلق به همان کاربر | ندارد؛ کدملی و شماره دانشجویی |

Availability برای تشخیص mine و محاسبهٔ سقف رزرو نیاز به توکن ورود برنامه دارد. مسیرهای قبلی بدون Bearer حفظ شده‌اند.

## فهرست سالن‌ها

GET /api/halls برمی‌گرداند:

| فیلد | نوع | معنی |
|---|---|---|
| id | عدد | شناسه سالن |
| name | رشته | نام سالن |
| type | رشته یا تهی | نوع سالن |
| description | رشته یا تهی | توضیح |
| sports | آرایه | ورزش‌های فعال و مجاز، با id و name |
| schedule | آرایه | روزهای دارای سانس فعال |
| schedule[].weekday | عدد ۰ تا ۶ | شنبه=۰ تا جمعه=۶ |
| schedule[].weekday_label | رشته | نام فارسی روز |
| schedule[].slots | آرایه | id، start_time و end_time برای سانس‌های فعال |
| active_weekdays | آرایه عددی | روزهای دارای سانس فعال |

خروجی واقعی GET /api/halls از سرور محلی، خلاصه‌شده از پاسخ صفحه‌بندی‌شده:

~~~json
{
  "data": [
    {
      "id": 2,
      "name": "سالن بدنسازی",
      "type": "gym",
      "description": null,
      "sports": [],
      "schedule": [
        {
          "weekday": 0,
          "weekday_label": "شنبه",
          "slots": [{"id": 2, "start_time": "09:54", "end_time": "21:54"}]
        },
        {
          "weekday": 1,
          "weekday_label": "یکشنبه",
          "slots": [{"id": 3, "start_time": "09:55", "end_time": "09:55"}]
        }
      ],
      "active_weekdays": [0, 1, 2]
    }
  ],
  "meta": {"current_page": 1, "per_page": 15, "total": 3}
}
~~~

نمونه درخواست:

~~~bash
curl -X GET "https://YOUR_HOST/api/halls" -H "Accept: application/json"
~~~

سالن غیرفعال و سانس غیرفعال نمایش داده نمی‌شوند. پاسخ کامل علاوه بر نمونه بالا، همه سالن‌ها و فیلدهای صفحه‌بندی را دارد.

### مسیر قبلی دریافت سانس‌های یک روز

GET /api/halls/{hall}/slots?date=YYYY-MM-DD برای حفظ سازگاری باقی مانده است. پارامتر hall شناسه سالن و date تاریخ میلادی است. پاسخ data هر سانس فعال آن روز را با id، start_time، end_time و is_available می‌دهد. تاریخ بعد از آخرین روز مجاز، پاسخ موفق با data خالی دارد؛ سانس امروز پس از ساعت شروع is_available=false می‌شود. تاریخ نامعتبر ۴۲۲ و سالن غیرفعال/نامعتبر ۴۰۴ است.

~~~bash
curl -G "https://YOUR_HOST/api/halls/1/slots" --data-urlencode "date=2026-11-23" -H "Accept: application/json"
~~~

## وضعیت برنامهٔ هفتگی و سانس‌ها

GET /api/halls/{hall}/availability?from=YYYY-MM-DD

| پارامتر | جایگاه | نوع | اجباری | معنی |
|---|---|---|---|---|
| hall | مسیر | عدد | بله | شناسه سالن |
| from | پرس‌وجو | YYYY-MM-DD | خیر | روز آغاز؛ پیش‌فرض امروز تهران |
| Authorization | هدر | Bearer token | بله | توکن ورود |

تعداد روزها همیشه reservation_window_days است؛ پیش‌فرض ۷ روز شامل امروز. کل بازه باید در محدوده مجاز رزرو جا شود؛ درخواست بازه بیرون از محدوده ۴۲۲ می‌گیرد. سالن نامعتبر یا غیرفعال ۴۰۴ می‌دهد.

~~~bash
curl -X GET "https://YOUR_HOST/api/halls/1/availability" \
  -H "Accept: application/json" \
  -H "Authorization: Bearer YOUR_ACCESS_TOKEN"
~~~

پاسخ موفق:

~~~json
{
  "generated_at": "2026-11-22T09:00:00+03:30",
  "server_time": "2026-11-22T09:00:00+03:30",
  "timezone": "Asia/Tehran",
  "window": {"from": "2026-11-22", "to": "2026-11-28", "days": 7},
  "limits": {"max_active_per_user": 2, "active_count": 1, "remaining": 1},
  "hall": {"id": 1, "name": "سالن نمونه", "type": "gym"},
  "sports": [{"id": 1, "name": "والیبال"}],
  "days": [
    {
      "date": "2026-11-22",
      "weekday": 1,
      "weekday_label": "یکشنبه",
      "slots": [
        {
          "slot_id": 10,
          "start_time": "09:00",
          "end_time": "10:00",
          "status": "available",
          "reservation": null
        },
        {
          "slot_id": 11,
          "start_time": "10:00",
          "end_time": "11:00",
          "status": "reserved",
          "reservation": {
            "reserver_name": "علی ر.",
            "sport": {"id": 1, "name": "والیبال"},
            "team_size": 8
          }
        },
        {
          "slot_id": 12,
          "start_time": "11:00",
          "end_time": "12:00",
          "status": "mine",
          "reservation": {
            "id": 25,
            "sport": {"id": 1, "name": "والیبال"},
            "team_size": 5,
            "note": "تمرین",
            "can_cancel": true
          }
        },
        {
          "slot_id": 13,
          "start_time": "06:00",
          "end_time": "07:00",
          "status": "past",
          "reservation": null
        }
      ]
    }
  ]
}
~~~

پاسخ هر روز فقط سانس‌های فعال همان روز هفته را دارد و ساعت شروع، مرتب‌سازی را تعیین می‌کند. رزرو لغوشده سانس را آزاد می‌کند. در حالت reserved نام طبق تنظیم reservation_reserver_visibility است: masked نام و حرف اول نام خانوادگی، full نام کامل، none مقدار null. پاسخ هیچ‌وقت national_id، student_number، phone یا شناسه کاربر دیگر را ندارد.

## رزروهای من

GET /api/reservations

| پارامتر | جایگاه | نوع | اجباری | معنی |
|---|---|---|---|---|
| national_id | پرس‌وجو | رشته ۱۰ رقمی | بله | کدملی |
| student_number | پرس‌وجو | رشته حداکثر ۲۰ نویسه | بله | شماره دانشجویی همان حساب |
| status | پرس‌وجو | active یا cancelled | خیر | فیلتر وضعیت |
| page | پرس‌وجو | عدد | خیر | صفحه؛ ۱۵ مورد در هر صفحه |

رزروهای فعال آینده اول مرتب می‌شوند. خروجی هر مورد شامل id، hall، reserve_date، weekday_label، start_time، end_time، sport، team_size، note، status، can_cancel و created_at است. فیلدهای قبلی slot، is_active، reserve_date_jalali و cancelled_at برای سازگاری باقی مانده‌اند.

~~~bash
curl -G "https://YOUR_HOST/api/reservations" \
  --data-urlencode "national_id=0000000000" \
  --data-urlencode "student_number=TEST001" \
  --data-urlencode "status=active" \
  -H "Accept: application/json"
~~~

نمونه مورد:

~~~json
{
  "id": 25,
  "hall": {"id": 1, "name": "سالن نمونه"},
  "reserve_date": "2026-11-23",
  "weekday_label": "دوشنبه",
  "start_time": "09:00",
  "end_time": "10:00",
  "sport": {"id": 1, "name": "والیبال"},
  "team_size": 5,
  "note": "تمرین",
  "status": "active",
  "can_cancel": true,
  "created_at": "2026-11-22T09:00:00+03:30"
}
~~~

## ثبت رزرو

POST /api/reservations با JSON ارسال می‌شود.

| فیلد | نوع | اجباری | قانون |
|---|---|---|---|
| national_id | رشته | بله | ۱۰ رقم |
| student_number | رشته | بله | حداکثر ۲۰ نویسه؛ هر دو باید به حساب فعال دانشجویی برسند |
| hall_slot_id | عدد | بله | شناسه سانس فعال |
| reserve_date | تاریخ | بله | YYYY-MM-DD و داخل بازه مجاز |
| sport_id | عدد یا null | خیر | ورزش فعال و مجاز سالن |
| team_size | عدد یا null | خیر | ۱ تا ۱۰۰ |
| note | رشته یا null | خیر | حداکثر ۲۵۵ نویسه |

~~~bash
curl -X POST "https://YOUR_HOST/api/reservations" \
  -H "Accept: application/json" \
  -H "Content-Type: application/json" \
  -d '{"national_id":"0000000000","student_number":"TEST001","hall_slot_id":10,"reserve_date":"2026-11-23","sport_id":1,"team_size":5,"note":"تمرین"}'
~~~

پاسخ موفق ۲۰۱ است و data شامل رزرو کامل با همان فیلدهای فهرست رزروهاست. درخواست رد می‌شود اگر سانس یا سالن غیرفعال باشد، ورزش مجاز نباشد، روز هفته متفاوت باشد، تاریخ بیرون از بازه باشد، ساعت شروع امروز گذشته باشد یا کاربر به سقف رزرو فعال آینده رسیده باشد.

## لغو رزرو

POST /api/reservations/{reservation}/cancel بدنه‌ای با national_id و student_number می‌گیرد. فقط همان کاربر می‌تواند رزرو را لغو کند. رزرو حذف نمی‌شود؛ وضعیت آن cancelled می‌شود و سانس آزاد خواهد شد.

~~~bash
curl -X POST "https://YOUR_HOST/api/reservations/25/cancel" \
  -H "Accept: application/json" \
  -H "Content-Type: application/json" \
  -d '{"national_id":"0000000000","student_number":"TEST001"}'
~~~

### نمونه‌های واقعی curl با دادهٔ آزمایشی موقت

سرور محلی روی پایگاه SQLite موقت اجرا شد؛ داده‌های این مثال پس از ثبت نمونه‌ها حذف می‌شوند. پاسخ کامل availability شامل ۷ روز است؛ اینجا دو روز دارای سانس نشان داده شده‌اند.

~~~json
{
  "generated_at": "2026-11-22T12:55:05+03:30",
  "server_time": "2026-11-22T12:55:05+03:30",
  "timezone": "Asia/Tehran",
  "window": {"from": "2026-11-22", "to": "2026-11-28", "days": 7},
  "limits": {"max_active_per_user": 2, "active_count": 2, "remaining": 0},
  "hall": {"id": 1, "name": "سالن نمونه", "type": "multi_purpose"},
  "sports": [{"id": 1, "name": "والیبال"}],
  "days": [
    {"date": "2026-11-22", "weekday": 1, "weekday_label": "یکشنبه",
      "slots": [{"slot_id": 4, "start_time": "08:00", "end_time": "09:00", "status": "past", "reservation": null}]},
    {"date": "2026-11-23", "weekday": 2, "weekday_label": "دوشنبه",
      "slots": [
        {"slot_id": 1, "start_time": "17:00", "end_time": "18:00", "status": "mine",
          "reservation": {"id": 3, "sport": {"id": 1, "name": "والیبال"}, "team_size": 4, "note": "Sample practice", "can_cancel": true}},
        {"slot_id": 2, "start_time": "18:00", "end_time": "19:00", "status": "reserved",
          "reservation": {"reserver_name": "مهدی ک.", "sport": {"id": 1, "name": "والیبال"}, "team_size": 8}},
        {"slot_id": 3, "start_time": "19:00", "end_time": "20:00", "status": "mine",
          "reservation": {"id": 2, "sport": {"id": 1, "name": "والیبال"}, "team_size": 5, "note": "تمرین", "can_cancel": true}},
        {"slot_id": 5, "start_time": "20:00", "end_time": "21:00", "status": "available", "reservation": null}
      ]}
  ]
}
~~~

خروجی واقعی GET /api/reservations برای همان داده شامل رزرو شناسهٔ ۲ در سالن «سالن نمونه»، تاریخ ۲۰۲۶-۱۱-۲۳، روز دوشنبه، ساعت ۱۹:۰۰ تا ۲۰:۰۰، ورزش والیبال، ۵ نفر، یادداشت «تمرین»، وضعیت active و can_cancel برابر true بود. POST موفق نیز شناسهٔ رزرو ۳ را برای ساعت ۱۷:۰۰ تا ۱۸:۰۰ با ۴ نفر برگرداند. شناسه‌ها صرفاً متعلق به پایگاه موقت بودند.

~~~
## مقادیر وضعیت

| مقدار | برچسب | معنی |
|---|---|---|
| available | آزاد | رزرو فعال ندارد |
| reserved | رزروشده | کاربر دیگری رزرو فعال دارد |
| mine | رزرو من | کاربر جاری این رزرو را ثبت کرده |
| past | گذشته | ساعت شروع امروز گذشته |
| active | فعال | رزرو ثبت‌شده و لغونشده |
| cancelled | لغوشده | رزرو نگه داشته شده ولی لغو شده است |

## خطاها

خطای اعتبارسنجی معمولاً شامل message و errors است.

| کد | علت | نمونه |
|---|---|---|
| 401 | توکن availability ارسال نشده یا نامعتبر است | {"message":"Unauthenticated."} |
| 403 | دسترسی در سیاست یا لایه میزبانی رد شده | {"message":"دسترسی مجاز نیست."} |
| 404 | سالن یا رزرو پیدا نشد، یا رزرو متعلق به شناسه‌های ارسالی نیست | {"message":"Not Found"} |
| 409 | همان سانس در تاریخ انتخابی رزرو فعال دارد | {"message":"این سانس قبلاً رزرو شده است."} |
| 422 | تاریخ، ورزش، ساعت، سقف یا ورودی نامعتبر است | {"message":"زمان شروع این سانس گذشته است و امکان رزرو آن وجود ندارد."} |
| 429 | محدودکننده‌ای در دروازه شبکه یا میزبانی اعمال شده | {"message":"Too Many Requests"} |

در نسخه فعلی برنامه روی مسیرهای سالن و رزرو rate limit قرار ندارد؛ ۴۲۹ فقط ممکن است از لایه میزبانی یا دروازه شبکه برسد.

## مدل‌های پیشنهادی Kotlin

~~~kotlin
import kotlinx.serialization.SerialName
import kotlinx.serialization.Serializable

@Serializable
data class SportDto(val id: Long, val name: String)

@Serializable
data class HallDto(
    val id: Long,
    val name: String,
    val type: String? = null,
    val description: String? = null,
    val sports: List<SportDto> = emptyList(),
    val schedule: List<WeekdayScheduleDto> = emptyList(),
    @SerialName("active_weekdays") val activeWeekdays: List<Int> = emptyList()
)

@Serializable
data class WeekdayScheduleDto(
    val weekday: Int,
    @SerialName("weekday_label") val weekdayLabel: String,
    val slots: List<HallSlotDto>
)

@Serializable
data class HallSlotDto(
    val id: Long,
    @SerialName("start_time") val startTime: String,
    @SerialName("end_time") val endTime: String
)

@Serializable
data class AvailabilityDto(
    @SerialName("generated_at") val generatedAt: String,
    @SerialName("server_time") val serverTime: String,
    val timezone: String,
    val window: ReservationWindowDto,
    val limits: ReservationLimitsDto,
    val hall: HallSummaryDto,
    val sports: List<SportDto>,
    val days: List<AvailabilityDayDto>
)

@Serializable
data class ReservationWindowDto(val from: String, val to: String, val days: Int)

@Serializable
data class ReservationLimitsDto(
    @SerialName("max_active_per_user") val maxActivePerUser: Int,
    @SerialName("active_count") val activeCount: Int,
    val remaining: Int
)

@Serializable
data class HallSummaryDto(val id: Long, val name: String, val type: String?)

@Serializable
data class AvailabilityDayDto(
    val date: String,
    val weekday: Int,
    @SerialName("weekday_label") val weekdayLabel: String,
    val slots: List<AvailabilitySlotDto>
)

@Serializable
data class AvailabilitySlotDto(
    @SerialName("slot_id") val slotId: Long,
    @SerialName("start_time") val startTime: String,
    @SerialName("end_time") val endTime: String,
    val status: String,
    val reservation: ReservationDetailsDto? = null
)

@Serializable
data class ReservationDetailsDto(
    val id: Long? = null,
    @SerialName("reserver_name") val reserverName: String? = null,
    val sport: SportDto? = null,
    @SerialName("team_size") val teamSize: Int? = null,
    val note: String? = null,
    @SerialName("can_cancel") val canCancel: Boolean? = null
)

@Serializable
data class ReservationDto(
    val id: Long,
    val hall: HallSummaryDto,
    @SerialName("reserve_date") val reserveDate: String,
    @SerialName("weekday_label") val weekdayLabel: String,
    @SerialName("start_time") val startTime: String,
    @SerialName("end_time") val endTime: String,
    val sport: SportDto? = null,
    @SerialName("team_size") val teamSize: Int? = null,
    val note: String? = null,
    val status: String,
    @SerialName("can_cancel") val canCancel: Boolean,
    @SerialName("created_at") val createdAt: String
)
~~~

## نگاشت به صفحه‌های اپ

| صفحه | API و حالت‌های رابط |
|---|---|
| ۰۹ انتخاب سالن، روز و سانس | هنگام ورود GET /api/halls؛ پس از انتخاب سالن availability با Bearer. Loading: progress یا shimmer. خالی: سالن/سانس فعال موجود نیست. خطا: تلاش دوباره. روی reserved دیالوگ نام قابل نمایش، ورزش و نفرات؛ روی mine جزئیات رزرو خود کاربر. |
| ۱۰ تأیید رزرو | POST /api/reservations. هنگام ارسال دکمه غیرفعال و loading. موفق: نمایش رسید. خطای 409: availability را تازه کنید. خطای 422: پیام سرور را نمایش دهید و امکان اصلاح ورودی بدهید. |
| ۱۱ رزروهای من | هنگام ورود GET /api/reservations با کدملی و شماره دانشجویی. Loading: progress. خالی: پیام «رزروی ثبت نشده». خطا: تلاش دوباره. دکمه لغو فقط اگر can_cancel برابر true است. پس از لغو موفق فهرست و availability را تازه کنید. |

هنگام بازشدن صفحه رزرو یا بازگشت از ثبت، availability را تازه کنید. بعد از 409 هم دوباره بخوانید. تاریخ و ساعت را مطابق پاسخ سرور و منطقه زمانی Asia/Tehran نشان دهید.
