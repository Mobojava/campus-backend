# آراد — سامانه امور رفاهی، اداری و دانشجویی

سامانه مبتنی بر Laravel 13 برای مدیریت درخواست‌های دانشجویی، رزرو سالن و درخواست مهمان خوابگاه. پنل مدیریت با Filament 5 و API با Sanctum ارائه می‌شود.

## نیازمندی‌ها و راه‌اندازی

- PHP 8.4 به‌همراه افزونه‌های PDO MySQL، GD و mbstring
- MySQL 8 یا جدیدتر
- Composer و Node.js برای build دارایی‌های پنل

```bash
composer install
copy .env.example .env
php artisan key:generate
```

در `.env` مقادیر اتصال MySQL را تنظیم کنید. دیتابیس `campus_services` باید از قبل ساخته شده باشد. سپس اجرا کنید:

```bash
php artisan migrate --seed
php artisan storage:link
npm install
npm run build
php artisan serve
```

پنل ادمین در `/admin` قرار دارد. حساب اولیه seed شده:

- شماره دانشجویی: `1001`
- کد ملی: `0000000000`
- رمز عبور موقت: `ChangeMe@123`

پس از ورود، رمز موقت را از بخش کاربران تغییر دهید.

## API

تمام مسیرها زیر `/api` هستند. مسیرهای عمومی ثبت‌نام و ورود، کپچا، نسخه برنامه و ثبت درخواست مهمان‌اند. بقیه مسیرها به توکن Sanctum و حساب فعال نیاز دارند؛ هدر درخواست‌ها:

```http
Authorization: Bearer <token>
Accept: application/json
```

| متد | مسیر | دسترسی | کارکرد |
|---|---|---|---|
| GET | `/api/captcha` | عمومی | دریافت شناسه و تصویر کپچا |
| POST | `/api/register` | عمومی | ثبت‌نام؛ حساب جدید در انتظار تأیید است |
| POST | `/api/login` | عمومی | ورود و دریافت توکن |
| POST | `/api/guest-requests` | عمومی | ثبت درخواست مهمان با کپچا |
| GET | `/api/app/version` | عمومی | نسخه برنامه و حداقل نسخه پشتیبانی‌شده |
| POST | `/api/logout` | توکن | باطل کردن توکن جاری |
| GET | `/api/me` | توکن | اطلاعات حساب جاری |
| GET | `/api/categories` | توکن | دسته‌بندی‌های فعال و درخت فرزندها |
| GET/POST | `/api/tickets` | توکن | فهرست شخصی و ایجاد تیکت |
| GET | `/api/tickets/{ticket}` | توکن | جزئیات تیکت متعلق به کاربر |
| POST | `/api/tickets/{ticket}/replies` | توکن | پاسخ به تیکت باز |
| POST | `/api/tickets/{ticket}/close` | توکن | بستن تیکت |
| GET | `/api/halls` | توکن | سالن‌های فعال |
| GET | `/api/halls/{hall}/slots` | توکن | سانس‌های سالن |
| GET/POST | `/api/reservations` | توکن | فهرست شخصی و رزرو سانس |
| POST | `/api/reservations/{reservation}/cancel` | توکن | لغو رزرو شخصی |
| GET | `/api/guest-requests` | توکن | درخواست‌های مهمان ثبت‌شده با کد ملی میزبان |

### نمونه ورود

```bash
curl -X POST http://localhost:8000/api/login \
  -H 'Accept: application/json' -H 'Content-Type: application/json' \
  -d '{"national_id":"0012345678","password":"secret","captcha_key":"KEY","captcha_answer":"ABCDE"}'
```

ورود این مسیر نیز به کپچای تازه نیاز دارد. پاسخ موفق شامل `token` و اطلاعات کاربر در `data` است. برای ثبت‌نام، `first_name`، `last_name`، `national_id`، `student_number` و `password` به‌همراه `captcha_key` و `captcha_answer` ارسال کنید. ورود با `national_id`، `password` و فیلدهای کپچا انجام می‌شود. برای ثبت تیکت، بدنه JSON شامل `category_id`، `type`، `title` و `body` است؛ فایل‌های اختیاری `attachments[]` را با درخواست `multipart/form-data` بفرستید. فهرست تیکت از فیلترهای `category_id`، `type`، `status`، `date_from` و `date_to` پشتیبانی می‌کند.

برای رزرو، `slot_id`، `sport_id`، `reserve_date` (میلادی به صورت `YYYY-MM-DD`) و `team_size` ارسال می‌شوند. تاریخ باید با روز هفته سانس مطابقت داشته باشد. درخواست تکراری برای همان سانس و تاریخ با HTTP 409 پاسخ می‌گیرد.

## داده‌ها و ثبت رویداد

تاریخ‌های API به شکل جلالی و میلادی بازگردانده می‌شوند. فایل‌های بارگذاری‌شده در دیسک `public` قرار می‌گیرند. رخدادهای ورود، ثبت‌نام، تیکت، رزرو و درخواست مهمان در `activity_logs` ثبت می‌شوند؛ کد ملی و رمز عبور در لاگ قرار نمی‌گیرند.

## ایمپورت دانشجویان از اکسل

در پنل ادمین، صفحهٔ کاربران اکشن «ایمپورت از اکسل» دارد و یک جادوگر پنج‌مرحله‌ای را باز می‌کند: فایل و شیت، نگاشت ستون‌ها، نگاشت مقادیر، پیش‌نمایش و نتیجه. ایمپورت همگام اجرا می‌شود و به صف و worker نیاز ندارد؛ فایل‌های تا ۵٬۰۰۰ ردیف بدون تنظیم اضافه در همان درخواست پردازش می‌شوند و مقدار `QUEUE_CONNECTION` اثری بر آن ندارد.

فایل‌های موقت و خروجی در دیسک خصوصی `local` نگهداری می‌شوند. فایل موقت پس از پردازش یا انصراف حذف می‌شود و فایل‌های خروجی با زمان‌بند روزانه پاک می‌شوند؛ برای این پاک‌سازی، cron سرور باید `php artisan schedule:run` را هر دقیقه اجرا کند. راهنمای کامل: [`docs/STUDENT_IMPORT.md`](docs/STUDENT_IMPORT.md).

## آزمون‌ها

```bash
php artisan test
```
