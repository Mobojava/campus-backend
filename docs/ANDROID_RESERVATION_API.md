# مستندات API رزرو سالن برای اپ اندروید

این سند قرارداد کامل صفحه‌های ۰۹ (انتخاب سالن، روز و سانس)، ۱۰ (تأیید رزرو) و ۱۱ (رزروهای من) را با پیاده‌سازی فعلی سرور توضیح می‌دهد.

- آخرین به‌روزرسانی: ۲۰۲۶-۱۱-۲۳
- تاریخ‌ها میلادی و قالب `YYYY-MM-DD` هستند.
- ساعت‌ها با قالب `HH:mm` برمی‌گردند.
- همهٔ محاسبه‌های زمانی با منطقهٔ زمانی `Asia/Tehran` انجام می‌شوند.
- پاسخ‌های نمونهٔ این سند با curl از یک پایگاه دادهٔ موقت و دادهٔ ساختگی گرفته شده‌اند. هیچ رمز، توکن یا هویت واقعی در سند نیست.
- قرارداد ماشین‌خوان همین مسیرها در `docs/openapi.json` (خروجی Scramble) نیز موجود است.

## ۱. قراردادهای عمومی

### آدرس پایه و هدرها

~~~text
Base URL: https://YOUR_HOST/api
Accept: application/json
Content-Type: application/json   (فقط برای POST)
Authorization: Bearer <ACCESS_TOKEN>   (فقط availability)
~~~

توکن را از مسیرهای ورود موجود بگیرید:

- ورود محلی: `POST /api/login` با `national_id`، `password`، `captcha_key` و `captcha_answer`. پاسخ شامل `token` و `token_type` است.
- ورود ساماد: `POST /api/auth/samad` با `samad_token`، `national_id`، `student_number`، `first_name` و `last_name`. پاسخ شامل `token` و `token_type` است.

توکن را فقط در حافظهٔ امن دستگاه نگه دارید و در لاگ، پیام خطا یا گزارش crash چاپ نکنید.

### احراز هویت هر مسیر

| مسیر | احراز هویت |
|---|---|
| `GET /api/halls` | عمومی |
| `GET /api/halls/{hall}/slots?date=YYYY-MM-DD` | عمومی؛ مسیر قدیمی برای سازگاری |
| `GET /api/halls/{hall}/availability` | `Authorization: Bearer`؛ حساب باید دانشجوی فعال باشد |
| `GET /api/reservations` | عمومی؛ با `national_id` و `student_number` |
| `POST /api/reservations` | عمومی؛ با `national_id` و `student_number` |
| `POST /api/reservations/{reservation}/cancel` | عمومی؛ با `national_id` و `student_number` |

مسیرهای رزرو در نسخهٔ فعلی برای سازگاری با اپ از هویت کدملی و شماره دانشجویی استفاده می‌کنند. این قرارداد را حفظ کنید؛ در صورت تغییر آینده، نسخهٔ جدید API اعلام می‌شود.

### قالب زمان

| مقدار | قالب | نمونه |
|---|---|---|
| `reserve_date` | `YYYY-MM-DD` میلادی | `2026-11-24` |
| `start_time` / `end_time` | `HH:mm` | `17:00` |
| `created_at` / `generated_at` | ISO 8601 با offset | `2026-11-23T14:05:51+03:30` |
| `server_time` | ISO 8601 با offset | `2026-11-23T14:05:51+03:30` |
| `cancelled_at` | رشتهٔ جلالی `YYYY/MM/DD HH:mm` یا `null` | `1405/09/02 14:05` |
| `reserve_date_jalali` | رشتهٔ جلالی `YYYY/MM/DD` | `1405/09/03` |

برای تشخیص گذشته‌بودن سانس، به وضعیت برگشتی سرور اعتماد کنید. `server_time` و `generated_at` برای تشخیص اختلاف ساعت دستگاه مفیدند، اما مرجع نهایی وضعیت، همان `status` است.

## ۲. فهرست endpointها

| متد | مسیر | کاربرد | صفحهٔ اپ |
|---|---|---|---|
| GET | `/api/halls` | فهرست سالن‌های فعال، ورزش‌های مجاز و برنامهٔ هفتگی | ۰۹ |
| GET | `/api/halls/{hall}/slots?date=` | وضعیت آزاد بودن سانس‌های یک روز؛ فقط سازگاری | ۰۹ قدیمی |
| GET | `/api/halls/{hall}/availability` | پنجرهٔ رزرو، وضعیت چهارگانهٔ سانس‌ها، سقف رزرو و جزئیات رزرو | ۰۹ |
| GET | `/api/reservations` | فهرست رزروهای کاربر | ۱۱ |
| POST | `/api/reservations` | ثبت رزرو | ۱۰ |
| POST | `/api/reservations/{reservation}/cancel` | لغو رزرو | ۱۱ |

## ۳. تنظیمات رزرو

این تنظیمات در جدول `settings` نگه‌داری می‌شوند و در پنل مدیریت، صفحهٔ تنظیمات، قابل ویرایش‌اند. تغییری در ساختار جدول‌های دیگر داده نشده است.

| کلید | برچسب پنل | پیش‌فرض | مقدار مجاز | اثر |
|---|---|---|---|---|
| `reservation_window_days` | بازهٔ رزرو سالن به روز | `7` | عدد صحیح ≥ ۱ | تعداد روزهای قابل رزرو شامل امروز؛ آخرین روز مجاز = امروز + مقدار − ۱ |
| `reservation_max_active_per_user` | سقف رزرو فعال هر کاربر | `2` | عدد صحیح ≥ ۰ | بیشترین تعداد رزرو فعال آینده برای هر کاربر در همهٔ سالن‌ها |
| `reservation_reserver_visibility` | نمایش اطلاعات رزروکننده | `masked` | `masked` یا `full` یا `none` | نحوهٔ نمایش نام رزروکننده در سانس رزروشده |

- مقدار `reservation_window_days` در محاسبه حداقل ۱ در نظر گرفته می‌شود.
- مقدار `reservation_max_active_per_user` در محاسبه حداقل ۰ در نظر گرفته می‌شود؛ مقدار ۰ یعنی امکان ثبت رزرو جدید وجود ندارد.
- هر مقدار ناشناخته برای `reservation_reserver_visibility` مانند `masked` رفتار می‌کند.
- تنظیمات در هر درخواست خوانده می‌شوند؛ تغییر در پنل از درخواست بعدی اثر می‌گذارد.
- در پنل، هنگام ویرایش هر تنظیم، دکمهٔ راهنمای «راهنمای تنظیمات» توضیح همین کلیدها را نشان می‌دهد.

### حالت‌های نمایش نام رزروکننده

| مقدار | رفتار | نمونه |
|---|---|---|
| `masked` | نام + فاصله + حرف اول نام خانوادگی + نقطه | `مهدی ک.` |
| `full` | نام و نام خانوادگی کامل | `مهدی کریمی` |
| `none` | نام نمایش داده نمی‌شود | `null` |

در حالت `masked` اگر نام خانوادگی خالی باشد، نقطه هم اضافه نمی‌شود. ورزش و تعداد نفرات در همهٔ حالت‌ها (در صورت وجود) نمایش داده می‌شوند.

## ۴. نقشهٔ روزهای هفته

| مقدار `weekday` | برچسب |
|---|---|
| 0 | شنبه |
| 1 | یکشنبه |
| 2 | دوشنبه |
| 3 | سه‌شنبه |
| 4 | چهارشنبه |
| 5 | پنجشنبه |
| 6 | جمعه |

سرور این مقدار را از تاریخ میلادی محاسبه می‌کند. برای محاسبهٔ محلی، فرمول `(ISO weekday + 1) % 7` است؛ مثلاً دوشنبه `ISO=1` می‌شود `2`. برای نمایش، از `weekday_label` پاسخ استفاده کنید و آن را دوباره از تقویم جلالی استخراج نکنید.

## ۵. فهرست سالن‌ها

`GET /api/halls`

### پارامترها

| پارامتر | جایگاه | نوع | اجباری | معنی |
|---|---|---|---|---|
| `page` | query | عدد | خیر | شمارهٔ صفحه؛ هر صفحه ۱۵ سالن |

### فیلدهای پاسخ

| فیلد | نوع | معنی |
|---|---|---|
| `data` | آرایه | سالن‌های فعال |
| `data[].id` | عدد | شناسهٔ سالن |
| `data[].name` | رشته | نام سالن |
| `data[].type` | رشته یا `null` | نوع سالن: `multi_purpose` (چندمنظوره) یا `gym` (ورزشی) |
| `data[].description` | رشته یا `null` | توضیح سالن |
| `data[].sports` | آرایه | ورزش‌های فعال و مجاز سالن با `id` و `name` |
| `data[].schedule` | آرایه | فقط روزهای دارای سانس فعال |
| `data[].schedule[].weekday` | عدد ۰ تا ۶ | روز هفته |
| `data[].schedule[].weekday_label` | رشته | نام فارسی روز |
| `data[].schedule[].slots` | آرایه | سانس‌های فعال با `id`، `start_time` و `end_time` |
| `data[].active_weekdays` | آرایهٔ عددی | روزهای دارای سانس فعال |
| `links` / `meta` | شیء | صفحه‌بندی استاندارد Laravel؛ `per_page` برابر ۱۵ |

سالن غیرفعال، سانس غیرفعال و ورزش غیرفعال در پاسخ نمی‌آیند. `schedule` فقط روزهایی را دارد که حداقل یک سانس فعال دارند؛ اگر سالنی سانس فعال نداشته باشد، `schedule` و `active_weekdays` خالی‌اند.

نمونهٔ واقعی (لینک‌های صفحه‌بندی برای کوتاهی با `YOUR_HOST` جایگزین شده‌اند):

~~~json
{
  "data": [
    {
      "id": 2,
      "name": "سالن بدنسازی",
      "type": "gym",
      "description": null,
      "sports": [],
      "schedule": [],
      "active_weekdays": []
    },
    {
      "id": 1,
      "name": "سالن منظوره",
      "type": "multi_purpose",
      "description": null,
      "sports": [
        {"id": 1, "name": "فوتسال"},
        {"id": 2, "name": "والیبال"},
        {"id": 3, "name": "بسکتبال"}
      ],
      "schedule": [
        {
          "weekday": 2,
          "weekday_label": "دوشنبه",
          "slots": [
            {"id": 1, "start_time": "12:00", "end_time": "13:00"}
          ]
        },
        {
          "weekday": 3,
          "weekday_label": "سه‌شنبه",
          "slots": [
            {"id": 2, "start_time": "17:00", "end_time": "18:00"},
            {"id": 3, "start_time": "18:00", "end_time": "19:00"},
            {"id": 4, "start_time": "19:00", "end_time": "20:00"},
            {"id": 5, "start_time": "20:00", "end_time": "21:00"}
          ]
        }
      ],
      "active_weekdays": [2, 3]
    }
  ],
  "links": {
    "first": "https://YOUR_HOST/api/halls?page=1",
    "last": "https://YOUR_HOST/api/halls?page=1",
    "prev": null,
    "next": null
  },
  "meta": {
    "current_page": 1,
    "per_page": 15,
    "total": 2
  }
}
~~~

## ۶. مسیر قدیمی سانس‌های یک روز

`GET /api/halls/{hall}/slots?date=YYYY-MM-DD`

این مسیر برای سازگاری با نسخه‌های قبلی باقی مانده است و برای صفحه‌های جدید توصیه نمی‌شود؛ چون جزئیات رزرو، نام رزروکننده، سقف رزرو و وضعیت `mine` را برنمی‌گرداند.

| پارامتر | جایگاه | نوع | اجباری | معنی |
|---|---|---|---|---|
| `hall` | path | عدد | بله | شناسهٔ سالن |
| `date` | query | `YYYY-MM-DD` | بله | تاریخ میلادی؛ نمی‌تواند قبل از امروز باشد |

پاسخ:

~~~json
{
  "date": "2026-11-24",
  "weekday": 3,
  "data": [
    {"id": 2, "start_time": "17:00", "end_time": "18:00", "is_available": false},
    {"id": 3, "start_time": "18:00", "end_time": "19:00", "is_available": true},
    {"id": 4, "start_time": "19:00", "end_time": "20:00", "is_available": false},
    {"id": 5, "start_time": "20:00", "end_time": "21:00", "is_available": true}
  ]
}
~~~

- `is_available` وقتی `false` است که رزرو فعال برای آن سانس/تاریخ وجود داشته باشد یا سانس امروز و ساعت شروع آن گذشته باشد.
- تاریخ بعد از آخرین روز مجاز، پاسخ `200` با `data` خالی دارد.
- تاریخ نامعتبر یا قبل از امروز `422` و سالن غیرفعال یا نامعتبر `404` می‌دهد.
- این مسیر اطلاعات رزروکننده را برنمی‌گرداند و برای تشخیص `mine` مناسب نیست.

## ۷. وضعیت رزرو و سانس‌ها (availability)

`GET /api/halls/{hall}/availability`

### پارامترها و احراز هویت

| پارامتر | جایگاه | نوع | اجباری | معنی |
|---|---|---|---|---|
| `hall` | path | عدد | بله | شناسهٔ سالن |
| `from` | query | `YYYY-MM-DD` | خیر | روز آغاز؛ پیش‌فرض امروز تهران |
| `Authorization` | header | `Bearer <token>` | بله | توکن ورود حساب دانشجوی فعال |

### محدودهٔ پنجره

تعداد روزها همیشه `reservation_window_days` است (پیش‌فرض ۷ روز شامل امروز). آخرین روز مجاز رزرو = امروز + مقدار تنظیم − ۱.

در پیاده‌سازی فعلی، کل پنجره باید داخل محدودهٔ مجاز رزرو جا شود. چون طول پنجره ثابت است، `from` فقط می‌تواند امروز باشد. اگر `from` فردا یا بعدتر باشد، پاسخ `422` با پیام «بازه درخواستی از آخرین روز مجاز رزرو عبور می‌کند.» برمی‌گردد. برای دریافت پنجرهٔ کامل، `from` را اصلاً نفرستید و روزهای آینده را از همان پاسخ استخراج کنید.

### خطاهای احراز هویت و سالن

| وضعیت | شرط | پیام واقعی |
|---|---|---|
| 401 | توکن ارسال نشده یا نامعتبر | `Unauthenticated.` |
| 403 | حساب دانشجوی فعال نیست | `حساب فعال دانشجویی برای این درخواست لازم است.` |
| 404 | سالن نامعتبر یا غیرفعال | پیام فنی مدل، مثلاً `No query results for model [App\\Models\\Hall] 999` |
| 422 | `from` نامعتبر یا بیرون از محدوده | `تاریخ شروع خارج از بازه مجاز رزرو است.` یا `بازه درخواستی از آخرین روز مجاز رزرو عبور می‌کند.` |

پیام `404` ممکن است نام کلاس مدل را داشته باشد؛ در اپ پیام دوستانهٔ «سالن پیدا نشد» نمایش دهید و متن فنی را به کاربر نشان ندهید.

### ساختار پاسخ موفق

| فیلد | نوع | معنی |
|---|---|---|
| `generated_at` | رشته | زمان تولید پاسخ |
| `server_time` | رشته | زمان سرور |
| `timezone` | رشته | همیشه `Asia/Tehran` |
| `window.from` | تاریخ | اولین روز پنجره |
| `window.to` | تاریخ | آخرین روز پنجره |
| `window.days` | عدد | طول پنجره |
| `limits.max_active_per_user` | عدد | سقف رزرو فعال آینده |
| `limits.active_count` | عدد | تعداد رزروهای فعال آیندهٔ کاربر در همهٔ سالن‌ها؛ «آینده» یعنی تاریخ بعد از امروز یا امروز با ساعت شروع نرسیده |
| `limits.remaining` | عدد | باقی‌ماندهٔ مجاز؛ حداقل ۰ |
| `hall.id` / `hall.name` / `hall.type` | عدد / رشته | مشخصات سالن |
| `sports` | آرایه | ورزش‌های فعال سالن با `id` و `name` |
| `days` | آرایه | دقیقاً `window.days` روز؛ هر روز شامل `date`، `weekday`، `weekday_label` و `slots` |
| `days[].slots[].slot_id` | عدد | شناسهٔ سانس |
| `days[].slots[].start_time` | رشته | ساعت شروع `HH:mm` |
| `days[].slots[].end_time` | رشته | ساعت پایان `HH:mm` |
| `days[].slots[].status` | رشته | دقیقاً یکی از `available`، `reserved`، `mine`، `past` |
| `days[].slots[].reservation` | شیء یا `null` | جزئیات رزرو؛ برای `available` و `past` برابر `null` |

ساختار `reservation` بر اساس وضعیت:

| وضعیت | فیلدهای `reservation` |
|---|---|
| `available` | `null` |
| `past` | `null` |
| `reserved` | `reserver_name` (یا `null`)، `sport` (یا `null`)، `team_size` |
| `mine` | `id`، `sport`، `team_size`، `note`، `can_cancel` |

### نمونهٔ واقعی

این پاسخ با دو رزرو فعال برای کاربر جاری و یک رزرو برای کاربر دیگر گرفته شده است. پنج روز بعدی سانس فعال ندارند و با `slots` خالی برگشته‌اند.

~~~json
{
  "generated_at": "2026-11-23T14:05:51+03:30",
  "server_time": "2026-11-23T14:05:51+03:30",
  "timezone": "Asia/Tehran",
  "window": {"from": "2026-11-23", "to": "2026-11-29", "days": 7},
  "limits": {"max_active_per_user": 2, "active_count": 2, "remaining": 0},
  "hall": {"id": 1, "name": "سالن منظوره", "type": "multi_purpose"},
  "sports": [
    {"id": 3, "name": "بسکتبال"},
    {"id": 1, "name": "فوتسال"},
    {"id": 2, "name": "والیبال"}
  ],
  "days": [
    {
      "date": "2026-11-23",
      "weekday": 2,
      "weekday_label": "دوشنبه",
      "slots": [
        {
          "slot_id": 1,
          "start_time": "12:00",
          "end_time": "13:00",
          "status": "past",
          "reservation": null
        }
      ]
    },
    {
      "date": "2026-11-24",
      "weekday": 3,
      "weekday_label": "سه‌شنبه",
      "slots": [
        {
          "slot_id": 2,
          "start_time": "17:00",
          "end_time": "18:00",
          "status": "mine",
          "reservation": {
            "id": 1,
            "sport": {"id": 2, "name": "والیبال"},
            "team_size": 4,
            "note": "تمرین",
            "can_cancel": true
          }
        },
        {
          "slot_id": 3,
          "start_time": "18:00",
          "end_time": "19:00",
          "status": "mine",
          "reservation": {
            "id": 5,
            "sport": {"id": 2, "name": "والیبال"},
            "team_size": 5,
            "note": "جلسه تمرین",
            "can_cancel": true
          }
        },
        {
          "slot_id": 4,
          "start_time": "19:00",
          "end_time": "20:00",
          "status": "reserved",
          "reservation": {
            "reserver_name": "مهدی ک.",
            "sport": {"id": 3, "name": "بسکتبال"},
            "team_size": 8
          }
        },
        {
          "slot_id": 5,
          "start_time": "20:00",
          "end_time": "21:00",
          "status": "available",
          "reservation": null
        }
      ]
    },
    {"date": "2026-11-25", "weekday": 4, "weekday_label": "چهارشنبه", "slots": []},
    {"date": "2026-11-26", "weekday": 5, "weekday_label": "پنجشنبه", "slots": []},
    {"date": "2026-11-27", "weekday": 6, "weekday_label": "جمعه", "slots": []},
    {"date": "2026-11-28", "weekday": 0, "weekday_label": "شنبه", "slots": []},
    {"date": "2026-11-29", "weekday": 1, "weekday_label": "یکشنبه", "slots": []}
  ]
}
~~~

### قواعد وضعیت

- فقط سانس‌های فعال (`is_active = true`) و مربوط به روز هفتهٔ همان تاریخ برمی‌گردند.
- سانس‌ها در هر روز بر اساس `start_time` صعودی مرتب‌اند.
- روز بدون سانس فعال با `slots: []` برمی‌گردد؛ روز حذف نمی‌شود.
- اگر سانس امروز و ساعت شروع آن گذشته باشد، حتی اگر رزرو فعال داشته باشد، وضعیت `past` و `reservation=null` است.
- رزرو لغوشده (`is_active = null`) سانس را آزاد می‌کند و در availability دیده نمی‌شود.
- فقط رزروهای فعال در وضعیت‌های `mine` و `reserved` در نظر گرفته می‌شوند.
- ترتیب اولویت وضعیت: `past` بر همه چیره است؛ سپس اگر رزرو فعال متعلق به کاربر جاری باشد `mine`؛ اگر متعلق به کاربر دیگر باشد `reserved`؛ وگرنه `available`.
- `active_count` همهٔ رزروهای فعال آیندهٔ کاربر را در همهٔ سالن‌ها می‌شمارد، نه فقط سالن درخواستی. «آینده» شامل امروز با ساعت شروع نرسیده هم می‌شود.
- `remaining = max(0, max_active_per_user - active_count)`.
- `can_cancel` فقط وقتی `true` است که رزرو فعال باشد و تاریخ آن بعد از امروز باشد، یا امروز باشد و ساعت شروع سانس هنوز نرسیده باشد.

### حالت‌های نمایش نام رزروکننده (نمونهٔ واقعی)

~~~json
{"reserver_name": "مهدی ک.", "sport": {"id": 3, "name": "بسکتبال"}, "team_size": 8}
~~~

~~~json
{"reserver_name": "مهدی کریمی", "sport": {"id": 3, "name": "بسکتبال"}, "team_size": 8}
~~~

~~~json
{"reserver_name": null, "sport": {"id": 3, "name": "بسکتبال"}, "team_size": 8}
~~~

### حریم خصوصی

پاسخ availability هرگز `national_id`، `student_number`، `phone` یا شناسهٔ کاربر رزروکننده را برنمی‌گرداند. برای سانس `reserved` فقط نام قابل نمایش، ورزش و تعداد نفرات برمی‌گردد. برای `mine` شناسهٔ خود رزرو، یادداشت و `can_cancel` هم برمی‌گردد. این موارد در تست‌ها بررسی شده‌اند.

### کارایی

تعداد کوئری‌های availability با تعداد روزها و سانس‌ها رشد نمی‌کند؛ سانس‌ها و رزروها یک‌جا خوانده و در حافظه به روزها نگاشت می‌شوند. تست ثابت‌بودن تعداد کوئری‌ها این رفتار را تضمین می‌کند.

## ۸. رزروهای من

`GET /api/reservations`

### پارامترها

| پارامتر | جایگاه | نوع | اجباری | معنی |
|---|---|---|---|---|
| `national_id` | query | رشتهٔ ۱۰ رقمی | بله | کدملی؛ رقم فارسی هم پذیرفته و به انگلیسی تبدیل می‌شود |
| `student_number` | query | رشته، حداکثر ۲۰ نویسه | بله | شمارهٔ دانشجویی همان حساب |
| `status` | query | `active` یا `cancelled` | خیر | فیلتر وضعیت |
| `page` | query | عدد | خیر | صفحه؛ هر صفحه ۱۵ مورد |

### فیلدهای هر رزرو

| فیلد | نوع | معنی |
|---|---|---|
| `id` | عدد | شناسهٔ رزرو |
| `hall` | شیء | `id` و `name` سالن |
| `reserve_date` | تاریخ میلادی | تاریخ رزرو |
| `reserve_date_jalali` | رشته | تاریخ جلالی برای نمایش (فیلد سازگاری) |
| `weekday_label` | رشته | نام فارسی روز |
| `start_time` / `end_time` | رشته | `HH:mm` |
| `sport` | شیء یا `null` | `id` و `name` ورزش |
| `team_size` | عدد یا `null` | تعداد نفرات |
| `note` | رشته یا `null` | یادداشت |
| `status` | رشته | `active` یا `cancelled` |
| `can_cancel` | بولی | امکان لغو از دید اپ |
| `created_at` | رشته | ISO 8601 |
| `cancelled_at` | رشته یا `null` | زمان لغو به جلالی |
| `is_active` | بولی یا `null` | فیلد سازگاری؛ `null` یعنی لغوشده |
| `slot` | شیء | فیلد سازگاری با `id`، `weekday`، ساعت‌ها و نام سالن |

### ترتیب و فیلتر

- رزروهای فعال آینده اول می‌آیند؛ سپس بقیه.
- در هر گروه، `reserve_date` و سپس `created_at` صعودی است.
- `status=active` همهٔ رزروهای لغونشده را برمی‌گرداند؛ ممکن است رزرو گذشته هم در آن باشد. برای تصمیم نمایش دکمهٔ لغو، از `can_cancel` استفاده کنید، نه از `status`.
- `status=cancelled` فقط رزروهای لغوشده را برمی‌گرداند.
- مقدار نامعتبر `status` پاسخ `422` با پیام «وضعیت انتخاب‌شده معتبر نیست.» می‌دهد.
- اگر هویت با هیچ حساب دانشجوی فعالی مطابقت نداشته باشد، پاسخ `404` است.

### نمونهٔ واقعی

~~~json
{
  "data": [
    {
      "id": 1,
      "hall": {"id": 1, "name": "سالن منظوره"},
      "reserve_date": "2026-11-24",
      "reserve_date_jalali": "1405/09/03",
      "weekday_label": "سه‌شنبه",
      "start_time": "17:00",
      "end_time": "18:00",
      "is_active": true,
      "status": "active",
      "can_cancel": true,
      "cancelled_at": null,
      "created_at": "2026-11-23T14:04:47+03:30",
      "slot": {
        "id": 2,
        "weekday": 3,
        "start_time": "17:00",
        "end_time": "18:00",
        "hall": "سالن منظوره"
      },
      "sport": {"id": 2, "name": "والیبال"},
      "team_size": 4,
      "note": "تمرین"
    }
  ],
  "links": {
    "first": "https://YOUR_HOST/api/reservations?page=1",
    "last": "https://YOUR_HOST/api/reservations?page=1",
    "prev": null,
    "next": null
  },
  "meta": {
    "current_page": 1,
    "per_page": 15,
    "total": 1
  }
}
~~~

`links` و `meta` ساختار استاندارد صفحه‌بندی Laravel هستند؛ برای کوتاهی، `meta.links` در نمونه نیامده است.

## ۹. ثبت رزرو

`POST /api/reservations`

### بدنهٔ درخواست

| فیلد | نوع | اجباری | قانون |
|---|---|---|---|
| `national_id` | رشته | بله | ۱۰ رقم؛ رقم فارسی به انگلیسی تبدیل می‌شود |
| `student_number` | رشته | بله | حداکثر ۲۰ نویسه؛ باید به حساب دانشجوی فعال برسد |
| `hall_slot_id` | عدد | بله | شناسهٔ سانس موجود |
| `reserve_date` | `YYYY-MM-DD` | بله | تاریخ میلادی، امروز یا بعد از امروز، داخل بازهٔ مجاز |
| `sport_id` | عدد یا `null` | خیر | باید ورزش فعال و متصل به همان سالن باشد |
| `team_size` | عدد یا `null` | خیر | ۱ تا ۱۰۰ |
| `note` | رشته یا `null` | خیر | حداکثر ۲۵۵ نویسه |

نمونهٔ درخواست:

~~~bash
curl -X POST "https://YOUR_HOST/api/reservations" \
  -H "Accept: application/json" \
  -H "Content-Type: application/json" \
  -d '{
    "national_id": "0012345678",
    "student_number": "14030001",
    "hall_slot_id": 3,
    "reserve_date": "2026-11-24",
    "sport_id": 2,
    "team_size": 5,
    "note": "جلسه تمرین"
  }'
~~~

### پاسخ موفق

وضعیت `201` و بدنهٔ `{"data": {...}}` با همان فیلدهای فهرست رزروها. نمونهٔ واقعی:

~~~json
{
  "data": {
    "id": 5,
    "hall": {"id": 1, "name": "سالن منظوره"},
    "reserve_date": "2026-11-24",
    "reserve_date_jalali": "1405/09/03",
    "weekday_label": "سه‌شنبه",
    "start_time": "18:00",
    "end_time": "19:00",
    "is_active": true,
    "status": "active",
    "can_cancel": true,
    "cancelled_at": null,
    "created_at": "2026-11-23T14:05:50+03:30",
    "slot": {
      "id": 3,
      "weekday": 3,
      "start_time": "18:00",
      "end_time": "19:00",
      "hall": "سالن منظوره"
    },
    "sport": {"id": 2, "name": "والیبال"},
    "team_size": 5,
    "note": "جلسه تمرین"
  }
}
~~~

### قواعد ثبت

- سالن و سانس باید فعال باشند.
- اگر `sport_id` ارسال شود، ورزش باید فعال و به سالن متصل باشد.
- تاریخ باید داخل بازهٔ مجاز باشد و روز هفتهٔ آن با `weekday` سانس یکی باشد.
- اگر تاریخ امروز باشد و ساعت شروع سانس گذشته باشد، رزرو رد می‌شود.
- تعداد رزروهای فعال آیندهٔ کاربر (در همهٔ سالن‌ها) باید کمتر از سقف باشد.
- برای هر `hall_slot_id` و `reserve_date` فقط یک رزرو فعال مجاز است؛ رزرو لغوشده مانع رزرو جدید نیست.
- در شرایط همزمانی، قید یکتای پایگاه داده مانع دو رزرو فعال می‌شود و درخواست دوم `409` می‌گیرد.

### خطاهای واقعی ثبت

| وضعیت | شرط | پیام |
|---|---|---|
| 404 | حساب دانشجویی فعال پیدا نشد (یا سانس بین اعتبارسنجی و ثبت حذف شد) | پیام فنی مدل؛ در اپ «حساب یا سانس پیدا نشد» نمایش دهید |
| 409 | همان سانس در همان تاریخ رزرو فعال دارد | `این سانس قبلاً رزرو شده است.` |
| 422 | `hall_slot_id` ناموجود | پیام اعتبارسنجی مثل `سانس انتخاب‌شده معتبر نیست.` |
| 422 | سالن یا سانس غیرفعال | `این سالن یا سانس غیرفعال است.` |
| 422 | `sport_id` ناموجود یا غیرمجاز | پیام فنی فعلی `sport id انتخاب‌شده معتبر نیست.` یا `این ورزش برای سالن انتخاب‌شده مجاز نیست.` |
| 422 | `reserve_date` قبل از امروز | `تاریخ رزرو نمی‌تواند در گذشته باشد.` |
| 422 | تاریخ بیرون از بازه | `تاریخ رزرو خارج از بازه مجاز رزرو است.` |
| 422 | روز هفتهٔ تاریخ با سانس نمی‌خواند | `این سانس در روز انتخاب‌شده برگزار نمی‌شود.` |
| 422 | ساعت شروع امروز گذشته است | `زمان شروع این سانس گذشته است و امکان رزرو آن وجود ندارد.` |
| 422 | سقف رزرو فعال آینده پر است | `تعداد رزروهای فعال آینده شما به سقف مجاز رسیده است.` |
| 422 | ورودی نامعتبر (مثلاً `team_size` صفر) | `message` و `errors`؛ نمونه: `تعداد اعضای گروه باید حداقل 1 باشد.` |
| 429 | محدودیت لایهٔ میزبانی یا دروازهٔ شبکه | در نسخهٔ فعلی مسیرهای سالن و رزرو rate limit اختصاصی ندارند |

نمونهٔ خطای اعتبارسنجی:

~~~json
{
  "message": "تعداد اعضای گروه باید حداقل 1 باشد.",
  "errors": {
    "team_size": ["تعداد اعضای گروه باید حداقل 1 باشد."]
  }
}
~~~

نمونهٔ خطای تکراری (واقعی):

~~~json
{"message": "این سانس قبلاً رزرو شده است."}
~~~

نمونهٔ خطای سقف (واقعی):

~~~json
{"message": "تعداد رزروهای فعال آینده شما به سقف مجاز رسیده است."}
~~~

نمونهٔ خطای گذشته‌بودن سانس (واقعی):

~~~json
{"message": "زمان شروع این سانس گذشته است و امکان رزرو آن وجود ندارد."}
~~~

نمونهٔ خطای ناسازگاری روز هفته (واقعی):

~~~json
{"message": "این سانس در روز انتخاب‌شده برگزار نمی‌شود."}
~~~

نمونهٔ خطای بیرون از بازه (واقعی):

~~~json
{"message": "تاریخ رزرو خارج از بازه مجاز رزرو است."}
~~~

### نکتهٔ مهم تقویم

`reserve_date` در درخواست باید میلادی باشد. اگر کاربر در اپ تاریخ جلالی انتخاب می‌کند، پیش از ارسال با یک کتابخانهٔ تبدیل تقویم به میلادی تبدیل کنید. برای نمایش تاریخ‌های برگشتی، از `reserve_date_jalali` استفاده کنید. پاسخ availability فیلد تاریخ جلالی ندارد؛ برای نمایش روزها در صفحهٔ ۰۹، `date` میلادی را در اپ به جلالی تبدیل کنید.

## ۱۰. لغو رزرو

`POST /api/reservations/{reservation}/cancel`

### بدنهٔ درخواست

| فیلد | نوع | اجباری | معنی |
|---|---|---|---|
| `national_id` | رشته | بله | کدملی صاحب رزرو |
| `student_number` | رشته | بله | شمارهٔ دانشجویی صاحب رزرو |

~~~bash
curl -X POST "https://YOUR_HOST/api/reservations/5/cancel" \
  -H "Accept: application/json" \
  -H "Content-Type: application/json" \
  -d '{"national_id": "0012345678", "student_number": "14030001"}'
~~~

### پاسخ موفق

وضعیت `200` و رزرو با `status=cancelled`؛ `can_cancel=false` و `cancelled_at` پر می‌شود. نمونهٔ واقعی:

~~~json
{
  "data": {
    "id": 5,
    "hall": {"id": 1, "name": "سالن منظوره"},
    "reserve_date": "2026-11-24",
    "reserve_date_jalali": "1405/09/03",
    "weekday_label": "سه‌شنبه",
    "start_time": "18:00",
    "end_time": "19:00",
    "is_active": null,
    "status": "cancelled",
    "can_cancel": false,
    "cancelled_at": "1405/09/02 14:05",
    "created_at": "2026-11-23T14:05:50+03:30",
    "slot": {
      "id": 3,
      "weekday": 3,
      "start_time": "18:00",
      "end_time": "19:00",
      "hall": "سالن منظوره"
    },
    "sport": {"id": 2, "name": "والیبال"},
    "team_size": 5,
    "note": "جلسه تمرین"
  }
}
~~~

### خطاها

| وضعیت | شرط | پیام |
|---|---|---|
| 404 | رزرو پیدا نشد یا متعلق به این هویت نیست | پیام فنی مدل؛ در اپ «رزرو پیدا نشد» نمایش دهید |
| 409 | رزرو قبلاً لغو شده است | `این رزرو قبلاً لغو شده است.` |
| 422 | هویت ناقص یا نامعتبر | `message` و `errors` |

نمونهٔ خطای لغو تکراری (واقعی):

~~~json
{"message": "این رزرو قبلاً لغو شده است."}
~~~

سرور رزرو را حذف نمی‌کند؛ فقط `is_active` را `null` و `cancelled_at` را پر می‌کند. بنابراین سانس در availability آزاد می‌شود. سرور برای رزرو فعال گذشته هم مانع لغو نیست؛ اپ باید دکمهٔ لغو را فقط وقتی `can_cancel=true` است نمایش دهد.

## ۱۱. جدول وضعیت‌ها و enumها

### وضعیت سانس در availability

| مقدار | برچسب پیشنهادی | معنی | رفتار اپ |
|---|---|---|---|
| `available` | آزاد | رزرو فعال ندارد | قابل انتخاب برای صفحهٔ ۱۰ |
| `reserved` | رزروشده | رزرو فعال کاربر دیگر | نمایش دیالوگ جزئیات نام/ورزش/نفرات |
| `mine` | رزرو من | رزرو فعال کاربر جاری | نمایش جزئیات و در صورت `can_cancel` دکمهٔ لغو |
| `past` | گذشته | ساعت شروع امروز گذشته | غیرفعال |

### وضعیت رزرو در فهرست رزروها

| مقدار | برچسب | معنی |
|---|---|---|
| `active` | فعال | رزرو ثبت‌شده و لغونشده |
| `cancelled` | لغوشده | رزرو نگه‌داری‌شده ولی لغوشده |

### حالت‌های نمایش نام

| مقدار | برچسب پنل | رفتار |
|---|---|---|
| `masked` | نام کوتاه | نام و حرف اول نام خانوادگی |
| `full` | نام کامل | نام و نام خانوادگی |
| `none` | پنهان | نام `null` |

### نوع سالن

| مقدار | برچسب |
|---|---|
| `multi_purpose` | چندمنظوره |
| `gym` | ورزشی |

## ۱۲. جدول خطاها

| کد | معنی | نمونهٔ بدنه | رفتار پیشنهادی اپ |
|---|---|---|---|
| 401 | توکن availability نیست یا معتبر نیست | `{"message":"Unauthenticated."}` | پاک‌کردن توکن و هدایت به ورود |
| 403 | حساب دانشجوی فعال نیست | `{"message":"حساب فعال دانشجویی برای این درخواست لازم است."}` | نمایش پیام و عدم تلاش دوباره |
| 404 | سالن، حساب یا رزرو پیدا نشد | پیام فنی مدل | پیام دوستانه و بازگشت/تازه‌سازی |
| 409 | سانس تکراری یا رزرو قبلاً لغوشده | `{"message":"این سانس قبلاً رزرو شده است."}` | تازه‌سازی availability و نمایش پیام |
| 422 | ورودی یا قانون رزرو نقض شده | `message` و گاهی `errors` | نمایش پیام؛ اصلاح ورودی یا تازه‌سازی |
| 429 | محدودیت زیرساخت | `{"message":"Too Many Requests"}` | عقب‌نشینی و تلاش دوباره بعدی |
| 5xx | خطای سرور | پیام عمومی | تلاش دوباره و گزارش بدون اطلاعات حساس |

- در حالت `APP_DEBUG=true` ممکن است `exception`، `file` و `trace` هم در بدنه بیاید؛ اپ نباید این فیلدها را نمایش دهد و باید فقط `message` را بخواند.
- در پاسخ‌های `422` اعتبارسنجی، کلیدهای `errors` به نام فیلدها نگاشت شده‌اند.
- برای `national_id` با قالب نامعتبر، پاسخ واقعی فعلی `message` و `errors.national_id` برابر `validation.regex` است؛ اپ باید پیش از ارسال، ۱۰ رقم بودن را تضمین کند.

## ۱۳. مدل‌های پیشنهادی Kotlin

با `kotlinx.serialization` و پیکربندی زیر. `ignoreUnknownKeys` باعث می‌شود افزودن فیلدهای جدید سرور، اپ را نشکند.

~~~kotlin
import kotlinx.serialization.SerialName
import kotlinx.serialization.Serializable
import kotlinx.serialization.json.Json

val apiJson = Json {
    ignoreUnknownKeys = true
    explicitNulls = false
}

@Serializable
data class SportDto(val id: Long, val name: String)

@Serializable
data class PageMetaDto(
    @SerialName("current_page") val currentPage: Int,
    @SerialName("per_page") val perPage: Int,
    val total: Int
)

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
data class HallsPageDto(val data: List<HallDto>, val meta: PageMetaDto)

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
data class HallSummaryDto(val id: Long, val name: String, val type: String? = null)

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
    val reservation: AvailabilityReservationDto? = null
)

@Serializable
data class AvailabilityReservationDto(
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
    @SerialName("reserve_date_jalali") val reserveDateJalali: String? = null,
    @SerialName("weekday_label") val weekdayLabel: String,
    @SerialName("start_time") val startTime: String,
    @SerialName("end_time") val endTime: String,
    @SerialName("is_active") val isActive: Boolean? = null,
    val status: String,
    @SerialName("can_cancel") val canCancel: Boolean,
    @SerialName("cancelled_at") val cancelledAt: String? = null,
    @SerialName("created_at") val createdAt: String,
    val slot: ReservationSlotDto? = null,
    val sport: SportDto? = null,
    @SerialName("team_size") val teamSize: Int? = null,
    val note: String? = null
)

@Serializable
data class ReservationSlotDto(
    val id: Long,
    val weekday: Int,
    @SerialName("start_time") val startTime: String,
    @SerialName("end_time") val endTime: String,
    val hall: String? = null
)

@Serializable
data class ReservationsPageDto(
    val data: List<ReservationDto>,
    val meta: PageMetaDto
)

@Serializable
data class ReservationResponseDto(val data: ReservationDto)
~~~

برای وضعیت‌ها می‌توانید در لایهٔ UI از enum کمکی استفاده کنید؛ اما نوع `String` را در DTO نگه دارید تا وضعیت ناشناختهٔ آینده باعث خطای deserialize نشود:

~~~kotlin
enum class SlotStatus(val wire: String, val label: String) {
    Available("available", "آزاد"),
    Reserved("reserved", "رزروشده"),
    Mine("mine", "رزرو من"),
    Past("past", "گذشته");

    companion object {
        fun from(value: String?): SlotStatus? = entries.firstOrNull { it.wire == value }
    }
}
~~~

## ۱۴. نگاشت به صفحه‌های ۰۹، ۱۰ و ۱۱

### صفحهٔ ۰۹: انتخاب سالن، روز و سانس

| مرحله | API | حالت‌های رابط |
|---|---|---|
| ورود به صفحه | `GET /api/halls` | Loading: skeleton یا progress؛ Empty: «سالن فعالی وجود ندارد»؛ Error: پیام و دکمهٔ تلاش دوباره |
| انتخاب سالن | `GET /api/halls/{hall}/availability` با Bearer | Loading روی گرید؛ Empty: روزها با `slots` خالی؛ Error: 401 → ورود، 403 → پیام حساب، 404 → بازگشت به فهرست، 422 → پیام بازه |
| نمایش روزها | `days` پاسخ | هفت تب/کارت با `weekday_label` و تاریخ جلالی تبدیل‌شده در اپ |
| نمایش سانس‌ها | `days[].slots` | هر سانس با ساعت و رنگ وضعیت: آزاد، رزروشده، رزرو من، گذشته |
| کلیک روی آزاد | — | رفتن به صفحهٔ ۱۰ با `slot_id`، تاریخ و ساعت انتخاب‌شده |
| کلیک روی رزروشده | — | دیالوگ نام قابل نمایش، ورزش و تعداد نفرات؛ هیچ شناسه یا تماس دیگری نشان ندهید |
| کلیک روی رزرو من | — | دیالوگ جزئیات خود رزرو و دکمهٔ لغو فقط اگر `can_cancel=true` |
| کلیک روی گذشته | — | غیرفعال؛ پیام «این سانس گذشته است» |
| نوار سقف | `limits` | نمایش `active_count/max_active_per_user` و `remaining`؛ اگر `remaining=0` دکمه‌های رزرو آزاد غیرفعال شوند |

### صفحهٔ ۱۰: تأیید رزرو

| مرحله | API | حالت‌های رابط |
|---|---|---|
| نمایش خلاصه | دادهٔ انتخاب‌شده از صفحهٔ ۰۹ | سالن، تاریخ، روز، ساعت، ورزش و تعداد نفرات |
| انتخاب ورزش | `sports` پاسخ availability | فقط ورزش‌های مجاز همان سالن |
| ارسال | `POST /api/reservations` | Loading و غیرفعال‌کردن دکمه تا پایان درخواست |
| موفق | `201` | نمایش رسید با شناسه و جزئیات؛ سپس تازه‌سازی صفحهٔ ۰۹ و ۱۱ |
| 409 | سانس گرفته شده | پیام «این سانس رزرو شده است» و تازه‌سازی availability |
| 422 | قاعده یا اعتبارسنجی | نمایش `message`؛ فرم و ورودی‌ها حفظ شوند تا کاربر اصلاح کند |
| 401/403 | حساب/توکن | هدایت به ورود یا نمایش پیام حساب |
| 404 | سانس/حساب پیدا نشد | تازه‌سازی و بازگشت به صفحهٔ ۰۹ |
| 429/5xx | محدودیت یا خطای سرور | پیام عمومی و تلاش دوباره با عقب‌نشینی |

### صفحهٔ ۱۱: رزروهای من

| مرحله | API | حالت‌های رابط |
|---|---|---|
| ورود به صفحه | `GET /api/reservations` با هویت | Loading: progress؛ Empty: «رزروی ثبت نشده»؛ Error: پیام و تلاش دوباره |
| فیلتر | `status=active` یا `status=cancelled` | تب‌های «فعال» و «لغوشده» |
| نمایش مورد | فیلدهای `ReservationDto` | نام سالن، تاریخ جلالی، روز، ساعت، ورزش، نفرات، وضعیت |
| دکمهٔ لغو | `can_cancel` | فقط وقتی `true` نمایش داده شود؛ تأیید بگیرید و سپس cancel را صدا بزنید |
| لغو موفق | `POST .../cancel` | مورد را با وضعیت cancelled نشان دهید و هم فهرست و هم availability را تازه کنید |
| 409 | قبلاً لغو شده | پیام و تازه‌سازی فهرست |

### حالت‌های خطای مشترک

| حالت | رفتار |
|---|---|
| Loading | نمایش placeholder/گرید خالی با اسکلت؛ دکمه‌ها غیرفعال |
| Empty | پیام روشن و امکان تغییر سالن یا فیلتر |
| Error | پیام کوتاه، دکمهٔ تلاش دوباره، و در صورت 401 هدایت به ورود |
| Conflict (409) | تازه‌سازی داده و نمایش پیام «این سانس رزرو شده است» |
| Validation (422) | نمایش مستقیم `message` و نگه‌داشتن ورودی‌ها |
| Offline/Timeout | پیام شبکه و تلاش دوباره؛ از ارسال خودکار بی‌نهایت خودداری کنید |

## ۱۵. رفتار پیشنهادی اپ

- هنگام ورود به صفحهٔ ۰۹ و بازگشت از صفحهٔ ۱۰، availability را دوباره بگیرید.
- بعد از موفقیت در ثبت یا لغو، هر دو صفحهٔ ۰۹ و ۱۱ را تازه کنید.
- بعد از پاسخ `409` هم availability را دوباره بخوانید؛ ممکن است کاربر دیگری همان لحظه رزرو کرده باشد.
- برای تشخیص گذشته‌بودن سانس، به `status` سرور اعتماد کنید؛ ساعت دستگاه ممکن است تغییر کرده باشد.
- دکمهٔ لغو را فقط با `can_cancel=true` نمایش دهید؛ `status=active` به‌تنهایی کافی نیست.
- روی سانس `reserved` فقط نام قابل نمایش، ورزش و تعداد نفرات را نشان دهید؛ هیچ شناسه، کدملی، شماره دانشجویی یا تلفنی نمایش ندهید.
- اگر `limits.remaining=0` است، از ارسال درخواست رزرو جدید جلوگیری کنید و پیام سقف را نشان دهید.
- تاریخ‌های جلالی نمایشی را در اپ تبدیل کنید؛ در درخواست، `reserve_date` میلادی بفرستید.
- برای درخواست‌های شبکه، timeout و تلاش دوبارهٔ محدود داشته باشید؛ 401 را با پاک‌کردن توکن مدیریت کنید.
- از لاگ‌کردن کدملی، شماره دانشجویی، توکن و بدنهٔ کامل درخواست‌ها خودداری کنید.

## ۱۶. تست و اعتبارسنجی

در تاریخ به‌روزرسانی این سند، اجرای `php artisan test --compact` روی پروژه با نتیجهٔ زیر انجام شد:

~~~text
Tests: 32 passed (147 assertions)
Duration: 57.01s
~~~

پوشش مرتبط با این قرارداد:

- چهار وضعیت `available`، `reserved`، `mine` و `past`.
- سه حالت نمایش نام: `masked`، `full` و `none`.
- نبودن `national_id`، `student_number`، `phone` و شناسهٔ کاربر دیگر در JSON.
- مرز پنجرهٔ ۷ روزه و رد روز هشتم.
- گذشته‌بودن سانس امروز پس از ساعت شروع.
- نمایش‌ندادن سالن غیرفعال و سانس غیرفعال.
- آزادشدن سانس پس از لغو.
- نگاشت روزهای هفته برای هر هفت روز.
- ثابت‌ماندن تعداد کوئری‌ها در availability.

## ۱۷. نکات و محدودیت‌های شناخته‌شده

- در نسخهٔ فعلی `from` در availability فقط می‌تواند امروز باشد؛ برای پنجرهٔ کامل آن را نفرستید.
- مسیرهای `GET/POST /api/reservations` و cancel با کدملی و شماره دانشجویی کار می‌کنند، نه Bearer؛ این رفتار برای سازگاری حفظ شده است.
- سرور برای لغو رزرو فعال گذشته محدودیت اضافه ندارد؛ تصمیم نمایش دکمه با `can_cancel` در اپ گرفته شود.
- پاسخ availability تاریخ جلالی هر روز را ندارد؛ تبدیل نمایشی در اپ انجام شود.
- در حالت debug، بدنهٔ خطاهای 404/422 ممکن است `trace` و نام کلاس مدل داشته باشد؛ اپ فقط `message` را نمایش دهد.
- مسیرهای سالن و رزرو rate limit اختصاصی ندارند؛ `429` معمولاً از لایهٔ میزبانی یا دروازهٔ شبکه می‌آید.
- داده‌های نمونهٔ این سند ساختگی‌اند و شناسه‌های عددی آن‌ها به پایگاه دادهٔ موقت تعلق دارند.

---

فرض: اپ اندروید توکن دانشجویی را از مسیرهای ورود موجود می‌گیرد، تاریخ انتخاب کاربر جلالی است و پیش از ارسال به میلادی تبدیل می‌شود، و دکمهٔ لغو فقط با `can_cancel=true` نمایش داده می‌شود.
