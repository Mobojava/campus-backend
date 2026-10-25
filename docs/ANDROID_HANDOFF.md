# راهنمای تحویل API برای اپ اندروید

این سند مستقل از مخزن برای پیاده‌سازی کلاینت نوشته شده است. مسیرها از routeهای برنامه و پاسخ‌های مشاهده‌شده در اجرای محلی ۲۵ اکتبر ۲۰۲۶ تهیه شده‌اند. برای شفافیت، پاسخ‌هایی که واقعاً با HTTP دریافت شدند «مشاهده‌شده» و مواردی که از قرارداد Resource/Request استخراج شده‌اند «قراردادی» نام‌گذاری شده‌اند.

## ۱. خلاصه پروژه

سامانهٔ خدمات دانشجویی شامل حساب، دسته‌بندی خدمات، تیکت، رزرو سالن ورزشی، درخواست میهمان و لاگ فعالیت است. نقش‌ها `student` و `admin`؛ وضعیت حساب `pending`، `active`، `rejected`، `disabled` است. ثبت‌نام عمومی همیشه دانشجوی `pending` می‌سازد؛ ادمین باید در پنل آن را تأیید و فعال کند. احراز هویت API با توکن Sanctum است. میان‌افزار API فقط فعال بودن حساب را بررسی می‌کند و role را محدود نمی‌کند. جنسیت پیش‌فرض `male` است و اپ باید محدودیت استفادهٔ فعلی برای دانشجویان پسر را منعکس کند.

محدودهٔ MVP: ورود/ثبت‌نام، دسته‌بندی، تیکت، سالن/سانس/رزرو و درخواست میهمان. اعلان push، پرداخت، نقش سرپرست، تیکت ناشناس، حوادث/تعطیلی رزرو و جریمهٔ لغو در API نیستند.

## ۲. اتصال و اجرا

محیط فعلی: PHP 8.4.0، Laravel 13.38.0، Filament 5.10.3، Sanctum 4.3.3، MySQL، دیتابیس `campus_services`، منطقهٔ زمانی `Asia/Tehran`. مقادیر محرمانه را از `.env` وارد اپ یا سند نکنید.

```bash
composer install
copy .env.example .env
php artisan key:generate
# تنظیم MySQL و DB_DATABASE در .env
php artisan migrate --seed
php artisan storage:link
php artisan serve --host=0.0.0.0 --port=8000
```

امولاتور: `http://10.0.2.2:8000/api/`. گوشی واقعی: `http://<LAN-IP>:8000/api/`؛ سرور با `--host=0.0.0.0` و فایروال ویندوز باید پورت ۸۰۰۰ را اجازه دهد. انتشار باید HTTPS و دامنهٔ دانشگاه داشته باشد. برای توسعهٔ HTTP ممکن است Android به cleartext/network security config نیاز داشته باشد؛ آن را در release فعال نکنید. مستندات: `/docs/api`؛ OpenAPI: `docs/openapi.json`؛ پنل: `/admin`. ادمین در بخش کاربران، حساب «در انتظار» را بررسی و فعال می‌کند.

کاربران تست محلی طبق درخواست: ادمین `1111111111 / 123456789`، ادمین اصلی `0000000000 / ChangeMe@123` و دانشجوی تست `2222222222 / test-student / 123456789`. پیش از انتشار حساب‌های تست را حذف/تعویض کنید.

## ۳. قواعد کلی API

JSON: `Accept: application/json` و `Content-Type: application/json`; محافظت‌شده: `Authorization: Bearer <token>`. عکس تیکت multipart با کلید `attachments[]`. صفحه‌بندی Laravel با `data, links, meta` و پارامتر `page`، اندازه ۱۵.

نمونهٔ موفق مشاهده‌شده:
```json
{"data":{"app_min_version":"1.0.0","app_download_url":""}}
```
خطای اعتبارسنجی ۴۲۲ دارای `message` و `errors: {field: [messages]}` است. تاریخ ورودی میلادی `YYYY-MM-DD`؛ timezone برنامه `Asia/Tehran`. ساعت سانس `HH:mm:ss`. بعضی resourceها فیلد تاریخ شمسی جداگانه هم دارند.

Rate limit: کپچا ۱۲ در دقیقه/IP؛ ثبت‌نام ۵ در ساعت/IP؛ ورود ۳۰ در دقیقه/IP به‌علاوه قفل ۵ تلاش ناموفق/۳۰۰ ثانیه برای کدملی+IP؛ درخواست عمومی میهمان ۱۰ در ساعت/IP و ۳ در ساعت برای IP+کدملی میهمان. سایر routeها limiter اختصاصی ندارند. ۴۲۹ واقعی کپچا دارای `Retry-After` (در نمونه ۵۲ ثانیه) بود. در محیط فعلی `APP_DEBUG=true` پاسخ ۴۰۴ و ۴۲۹ stack trace و مسیر فایل داشت؛ production باید `APP_DEBUG=false` باشد.

تیکت: حداکثر ۵ تصویر JPG/JPEG/PNG/WEBP، هرکدام ۵۱۲۰KB. لینک پیوست با `Storage::disk('public')->url()` ساخته می‌شود و در پیکربندی معمول URL کامل است؛ برای انتشار `APP_URL` و دیسک عمومی باید درست باشد.

## ۴. جریان احراز هویت

۱) `GET /api/captcha`: خروجی `key`, `image` به صورت `data:image/png;base64,...`, `expires_in=180`. تصویر را Base64 decode و نشان دهید. کلید یک‌بارمصرف و سه‌دقیقه‌ای است.
۲) `POST /api/register`: ثبت‌نام موفق ۲۰۱، وضعیت `pending`؛ ورود تا تأیید ادمین ممکن نیست.
۳) ادمین در `/admin` حساب را تأیید و active می‌کند.
۴) `POST /api/login`: دریافت `data, token, token_type=Bearer`. توکن را در Android Keystore امن نگه دارید.
۵) هدر Bearer را برای APIهای محافظت‌شده ارسال کنید؛ `GET /api/me` پروفایل فعلی است.
۶) `POST /api/logout` توکن جاری را حذف می‌کند. در ۴۰۱ توکن محلی را پاک و صفحه ورود را نشان دهید؛ در ۴۲۹ طبق Retry-After صبر کنید.

## ۵. مرجع endpointها

۱۹ عملیات (GET/POST جداگانه شمرده شده‌اند). هر ۱۹ عملیات با HTTP مستقیم فراخوانی شدند؛ برای عملیات نوشتنی به‌جز خروج، مسیر اعتبارسنجی/شناسه ناموجود بررسی شد. پاسخ‌های موفق تغییردهنده که در این اجرا مشاهده نشده‌اند «قراردادی» هستند و نباید به‌عنوان پاسخ تست‌شده تلقی شوند.

### کپچا و حساب

- **GET `/api/captcha`، بدون توکن.** ورودی ندارد؛ ۲۰۰ شامل `key` ۴۸ نویسه، PNG data URI، `expires_in=180` (مقادیر موقت از نمونه حذف شدند). پس از ۱۲ درخواست در دقیقه، ۴۲۹ با `Retry-After`؛ نمونهٔ واقعی پیام `Too Many Attempts.`
- **POST `/api/register`، بدون توکن.** لازم: `first_name,last_name` رشته حداکثر۶۰، `national_id` کدملی معتبر/یکتا، `student_number` حداکثر۲۰/یکتا، `password` حداقل۸، `captcha_key` حداکثر۶۴، `captcha_answer` حداکثر۱۰؛ `phone` اختیاری حداکثر۱۵، `gender` اختیاری پیش‌فرض male. مثال: `curl -X POST /api/register -H 'Content-Type: application/json' -d '{...}'`. موفقیت قراردادی ۲۰۱ با `message,data` و وضعیت pending. خطای واقعی کپچای نامعتبر ۴۲۲ با `errors.captcha_answer`; سقف ۴۲۹.
- **POST `/api/login`، بدون توکن.** لازم: `national_id` ده رقم، `password,captcha_key,captcha_answer`. موفقیت قراردادی شامل `data,token,token_type`. رمز اشتباه ۴۰۱؛ کاربر pending/rejected/disabled، ۴۰۳ با `status,message`; ورودی ۴۲۲؛ قفل ۴۲۹.
- **GET `/api/me`، توکن و حساب فعال.** اطلاعات کاربر: `id,first_name,last_name,national_id,student_number,phone,gender,role,status,created_at`. کدملی در API بازگردانده می‌شود. بدون توکن، ۴۰۱ مشاهده شد.
- **POST `/api/logout`، توکن فعال.** بدنه ندارد؛ توکن جاری حذف می‌شود؛ پاسخ قراردادی `{"message":"با موفقیت خارج شدید."}`; همان توکن باید بعداً ۴۰۱ بگیرد.

### نسخه و دسته‌بندی

- **GET `/api/app/version`، عمومی.** بدون ورودی؛ پاسخ واقعی کامل: `{"data":{"app_min_version":"1.0.0","app_download_url":""}}`.
- **GET `/api/categories`، توکن فعال.** درخت دسته‌بندی فعال: `id,parent_id,name,icon,sort_order,children[]`. پاسخ واقعی ۲۰۰ شامل ریشه‌های سلف سرویس، مراکز آموزشی، خوابگاه، سیستم آموزشی؛ بدون صفحه‌بندی.

### تیکت

- **GET `/api/tickets`، توکن فعال.** فیلتر اختیاری `category_id,type,status,date_from,date_to,page`; فقط کاربر جاری. پاسخ واقعی خالی دارای `data:[]`, `links`, `meta` با `per_page:15,total:0`.
- **POST `/api/tickets`، توکن فعال.** فیلدها: `category_id` فعال، `type` یکی از problem/criticism/suggestion/comment، `title`, متن تیکت؛ `attachments[]` اختیاری. curl multipart: `curl -X POST /api/tickets -H 'Authorization: Bearer TOKEN' -F 'category_id=2' -F 'type=problem' -F 'title=عنوان' -F 'body=شرح' -F 'attachments[]=@photo.jpg'`. موفقیت قراردادی ۲۰۱ و status=open؛ درخواست واقعی خالی ۴۲۲.
- **GET `/api/tickets/{ticket}`، توکن فعال.** فقط مالک؛ جزئیات category, attachments, replies, timeline؛ پیوست URL دارد. شناسه ناموجود ۴۰۴ مشاهده شد.
- **POST `/api/tickets/{ticket}/replies`، توکن فعال.** لازم `body` حداکثر۱۰۰۰۰؛ تیکت بسته ۴۰۹. پاسخ ادمین status را answered می‌کند؛ پاسخ دانشجو به‌تنهایی نه. موفقیت قراردادی resource تیکت.
- **POST `/api/tickets/{ticket}/close`، توکن فعال.** بدون بدنه؛ مالک می‌بندد، status=closed و زمان/کاربر بستن و activity log ثبت می‌شود؛ شناسه ناموجود ۴۰۴.

### سالن و رزرو

- **GET `/api/halls`، توکن فعال.** سالن فعال با `id,name,type,description,sports[{id,name}]`, صفحه ۱۵. پاسخ واقعی دو سالن با typeهای gym و multi_purpose را نشان داد.
- **GET `/api/halls/{hall}/slots?date=YYYY-MM-DD`، توکن فعال.** تاریخ امروز یا آینده؛ پاسخ واقعی برای hall=1 و 2026-10-26: `{"date":"2026-10-26","weekday":2,"data":[]}`. سانس‌ها `id,start_time,end_time,is_available`. hall ناموجود ۴۰۴ واقعی. weekday: ۰ شنبه تا ۶ جمعه.
- **GET `/api/reservations`، توکن فعال.** رزروهای خود کاربر، صفحه ۱۵؛ پاسخ واقعی `data:[]` و links/meta؛ resource شامل `id,reserve_date,reserve_date_jalali,is_active,cancelled_at,slot,sport,team_size,note`.
- **POST `/api/reservations`، توکن فعال.** لازم `hall_slot_id,reserve_date`; اختیاری `sport_id,team_size(1..100),note(max255)`. sport باید مجاز سالن باشد، weekday تاریخ با سانس برابر باشد. رزرو اشغال ۴۰۹؛ داده ناسازگار/غیرفعال ۴۲۲. مثال: `{"hall_slot_id":1,"reserve_date":"2026-10-26","sport_id":1,"team_size":10,"note":"تمرین"}`. موفقیت قراردادی ۲۰۱.
- **POST `/api/reservations/{reservation}/cancel`، توکن فعال.** بدنه ندارد؛ فقط مالک؛ مالکیت نامنطبق ۴۰۴، لغوشدهٔ قبلی ۴۰۹؛ لغو `is_active=null,cancelled_at`. موفقیت قراردادی resource رزرو.

### میهمان

- **POST `/api/guest-requests`، عمومی.** لازم: `host_student_number,guest_first_name,guest_last_name,guest_national_id,guest_phone,arrival_date,captcha_key,captcha_answer`; `guest_university` اختیاری؛ `nights` اختیاری ۱..۷ با پیش‌فرض `guest_default_nights` یا ۱. موفقیت قراردادی ۲۰۱ و pending؛ ۴۲۲ اعتبارسنجی، ۴۲۹ rate limit. میزبان با شماره دانشجویی پیدا می‌شود.
- **GET `/api/guest-requests`، توکن فعال.** درخواست‌های میزبان جاری، صفحه ۱۵؛ پاسخ واقعی خالی دارای links/meta. Resource شامل داده مهمان، `nights,arrival_date,arrival_date_jalali,status,admin_note,assignment`.

نمونه‌های بالا، برای هر endpoint متد، مسیر، احراز هویت، ورودی و قرارداد پاسخ را می‌دهند. DTOهای ورودی/خروجی پیشنهادی از نام‌های همین فیلدها ساخته شوند؛ نمونهٔ مشترک Kotlin:

```kotlin
@Serializable data class CaptchaDto(val key: String, val image: String, @SerialName("expires_in") val expiresIn: Int)
@Serializable data class LoginRequestDto(@SerialName("national_id") val nationalId: String, val password: String,
 @SerialName("captcha_key") val captchaKey: String, @SerialName("captcha_answer") val captchaAnswer: String)
@Serializable data class UserDto(val id: Long, @SerialName("first_name") val firstName: String,
 @SerialName("last_name") val lastName: String, @SerialName("national_id") val nationalId: String,
 @SerialName("student_number") val studentNumber: String, val phone: String?, val gender: String,
 val role: String, val status: String, @SerialName("created_at") val createdAt: String?)
@Serializable data class LoginResponseDto(val data: UserDto, val token: String, @SerialName("token_type") val tokenType: String)
@Serializable data class ApiErrorDto(val message: String, val errors: Map<String, List<String>>? = null)
@Serializable data class CategoryDto(val id: Long, @SerialName("parent_id") val parentId: Long?,
 val name: String, val icon: String?, @SerialName("sort_order") val sortOrder: Int, val children: List<CategoryDto>)
```

برای بقیه resourceها DTO جدا با کلیدهای JSON endpoint بالا بسازید؛ `docs/openapi.json` مرجع schema کامل‌تر است. موارد nullable را nullable تعریف کنید.

## ۶. Enum و برچسب فارسی

| مقدار | نمایش |
|---|---|
| حساب pending/active/rejected/disabled | در انتظار تأیید/فعال/ردشده/غیرفعال |
| نقش student/admin | دانشجو/مدیر |
| gender male | مرد |
| نوع تیکت problem/criticism/suggestion/comment | مشکل/انتقاد/پیشنهاد/نظر |
| وضعیت تیکت open/answered/closed | باز/پاسخ‌داده‌شده/بسته |
| سالن gym/multi_purpose | بدنسازی/چندمنظوره |
| رزرو true/null | فعال/لغوشده |
| روز ۰ تا ۶ | شنبه، یکشنبه، دوشنبه، سه‌شنبه، چهارشنبه، پنجشنبه، جمعه |

weekday از تاریخ میلادی به نگاشت محلی شنبه‌محور تبدیل می‌شود و با ISO weekday یکی نیست.

## ۷. قوانین کسب‌وکار

تاریخ گذشته رزرو نمی‌شود؛ weekday باید با سانس تطبیق کند؛ ورزش باید برای سالن مجاز باشد؛ رزرو تکراری ۴۰۹؛ تیکت بسته پاسخ نمی‌گیرد (۴۰۹)؛ داده‌های فهرست‌شده متعلق به کاربر جاری‌اند و دسترسی غیرمجاز غالباً ۴۰۴ پنهان می‌شود. بستن تیکت activity log می‌سازد. تعداد شب میهمان از `guest_default_nights` می‌آید. درخواست میهمان بدون ورود است و میزبان را با `host_student_number` می‌یابد. نسخهٔ کلاینت را با `app_min_version` مقایسه کنید؛ API نتیجهٔ مقایسه/اجبار جدا نمی‌دهد.

## ۸. نگاشت ۱۵ صفحه طراحی

| صفحه | API و حالت |
|---|---|
| ۰۱ ورود | captcha و login؛ loading، 401، 403، 422، 429 |
| ۰۲ ثبت‌نام | captcha و register؛ اعتبارسنجی و ارسال |
| ۰۳ انتظار تأیید | login و نمایش 403/pending |
| ۰۴ خانه | me، reservations برای کارت بعدی، tickets؛ empty/loading/error |
| ۰۵ انتخاب زیردسته | categories/tree |
| ۰۶ ثبت تیکت | categories و POST tickets multipart |
| ۰۷ تیکت‌های من | GET tickets با فیلتر status/page |
| ۰۸ جزئیات تیکت | show، replies، close |
| ۰۹ رزرو سالن | halls و slots با تاریخ |
| ۱۰ تأیید رزرو | POST reservations؛ sport/team_size/note |
| ۱۱ رزروهای من | GET reservations و cancel |
| ۱۲ درخواست میهمان | captcha و POST guest-requests |
| ۱۳ درخواست‌های میهمان من | GET guest-requests |
| ۱۴ پروفایل | me و logout؛ ویرایش پروفایل وجود ندارد |
| ۱۵ به‌روزرسانی اجباری | app/version و app_min_version/app_download_url |

ناهماهنگی‌ها: کارت رزرو بعدی endpoint جدا ندارد؛ از reservations استخراج شود. صفحه خانه تجمیعی، ویرایش پروفایل، اعلان‌ها، حوادث رزرو، جریمه لغو و تیکت ناشناس API ندارند. endpoint عمومی درخواست میهمان، شماره میزبان ناموجود را فعلاً رد نمی‌کند.

## ۹. پیشنهاد پیاده‌سازی Android

ترتیب: کپچا و auth، دسته‌بندی/تیکت، سالن/رزرو، میهمان، نسخه. توکن در Android Keystore؛ 401 پاک‌کردن توکن و ورود، 429 انتظار طبق Retry-After، errors زیر فیلد مربوط. عکس‌ها با multipart و attachments[]. تاریخ شمسی را فقط برای نمایش بسازید/از فیلد Jalali استفاده کنید؛ تاریخ اصلی ارسالی میلادی است و timezone Asia/Tehran.

## ۱۰. وضعیت و مشکلات شناخته‌شده

شاخه develop؛ آخرین commit قبل از این تغییر `f7cad25 feat: api documentation page`. OpenAPI با `php artisan scramble:export --path=docs/openapi.json --no-interaction` دوباره تولید شد. سرور با host=0.0.0.0 پورت ۸۰۰۰ اجرا شد؛ `/docs/api` پاسخ ۲۰۰ و `/admin` بدون نشست redirect ۳۰۲ داد.

HTTP مستقیم: route:list تعداد ۱۹ عملیات را نشان داد و هر ۱۹ عملیات فراخوانی شدند. پاسخ‌های موفق مشاهده‌شده: version، captcha (۲۰۰)، categories، tickets خالی، halls، slots خالی، reservations خالی، guest-requests خالی، me و logout. logout با ۲۰۰ و استفادهٔ مجدد از همان توکن با ۴۰۱ تأیید شد. خطاهای واقعی: ۴۰۱ بدون توکن، ۴۰۴ hall/ticket/reply/close/cancel ناموجود، ۴۲۲ بدنه خالی ticket/login/guest/reservation و کپچای نامعتبر، ۴۲۹ پس از ۱۲ کپچا. ثبت‌نام/ورود/ارسال مهمان و mutationهای موفق تیکت/رزرو end-to-end در این نوبت اجرا نشدند؛ پاسخ موفق آن‌ها قراردادی است. خطای ۴۰۳ حساب pending از HTTP مستقیم بازتولید نشد. `php artisan test --compact` بیش از ۳۰ ثانیه بدون خروجی ماند و متوقف شد؛ نتیجه suite نامشخص است. PHP همچنین هشدار بارگذاری نشدن Xdebug داد.

یافته‌ها:
1. **بالا:** APP_DEBUG فعلی جزئیات exception/stack trace را در ۴۰۴ و ۴۲۹ نشان می‌دهد؛ در production خاموش شود.
2. **متوسط:** middleware API فقط status را می‌سنجد، نه role؛ ادمین active نیز APIهای دانشجویی را می‌بیند.
3. **متوسط:** host_student_number ناشناخته در درخواست مهمان enforce نمی‌شود.
4. **متوسط:** مسیرهای تغییردهندهٔ دادهٔ موفق end-to-end باید پیش از انتشار در staging آزموده شوند.
5. **پایین:** بعضی خطاهای Framework انگلیسی و فاقد قالب errors هستند.

پیش از استقرار: HTTPS/domain، APP_ENV=production و APP_DEBUG=false، چرخش رمزها و کلیدها، حذف کاربران تست، CORS و APP_URL، storage عمومی، پشتیبان‌گیری/بازیابی و smoke test همهٔ endpointها.
