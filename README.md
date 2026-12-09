# آراد — سامانه امور رفاهی، اداری و دانشجویی

سامانه مدیریت خدمات دانشجویی، درخواست‌های خوابگاه و میهمانی، تیکت‌ها، رزرو سالن و مسابقات دانشگاهی. پنل مدیریت با Laravel و Filament ارائه می‌شود و API برای اپلیکیشن اندروید در مسیرهای /api در دسترس است.

## فناوری‌ها

- PHP 8.3 یا بالاتر (پیشنهاد: PHP 8.4)
- Laravel 13
- Filament 5
- MySQL
- Composer و Node.js به‌همراه npm

## راه‌اندازی در محیط توسعه

### ۱. پیش‌نیازها

PHP و افزونه‌های لازم Laravel، از جمله pdo_mysql، mbstring، fileinfo، gd، openssl و curl را نصب کنید. همچنین MySQL، Composer و Node.js لازم هستند.

### ۲. دریافت وابستگی‌ها و تنظیم محیط

~~~bash
composer install
~~~

فایل محیط را از نمونه بسازید. در ویندوز:

~~~powershell
Copy-Item .env.example .env
~~~

در Linux یا macOS:

~~~bash
cp .env.example .env
~~~

یک پایگاه داده با نام campus_services در MySQL بسازید و مقادیر DB_HOST، DB_PORT، DB_DATABASE، DB_USERNAME و DB_PASSWORD را در .env تنظیم کنید. سپس کلید برنامه را بسازید:

~~~bash
php artisan key:generate
~~~

### ۳. ساخت جداول و داده‌های اولیه

~~~bash
php artisan migrate --seed
php artisan storage:link
~~~

Seeder حساب مدیر اصلی را می‌سازد. در محیط توسعهٔ محلی، اطلاعات اولیهٔ فعلی آن شماره دانشجویی 1001، کد ملی 0000000000 و گذرواژهٔ ChangeMe@123 است؛ پس از ورود، گذرواژه را تغییر دهید. این گذرواژه را در محیط عملیاتی استفاده نکنید. برای seed خارج از محیط local، مقدار امن SUPERADMIN_INITIAL_PASSWORD را در محیط سرور تنظیم کنید.

### ۴. ساخت دارایی‌های پنل

~~~bash
npm install
npm run build
~~~

### ۵. اجرای برنامه

~~~bash
php artisan serve
~~~

برنامه به‌طور پیش‌فرض در http://127.0.0.1:8000 اجرا می‌شود. پنل مدیریت در مسیر /admin و مستندات تعاملی API در /docs/api قرار دارند. فایل OpenAPI هم در docs/openapi.json نگهداری می‌شود.

برای اجرای صف پایگاه داده در محیط توسعه، در یک ترمینال جداگانه اجرا کنید:

~~~bash
php artisan queue:work
~~~

اگر زمان‌بندی پاک‌سازی فایل‌های موقت یا کارهای دوره‌ای فعال است، زمان‌بند Laravel را نیز اجرا کنید:

~~~bash
php artisan schedule:work
~~~

## نمای کلی API

همهٔ مسیرهای API زیر /api هستند. قرارداد به‌روز، پارامترها و نمونهٔ پاسخ‌ها را در صفحهٔ مستندات تعاملی /docs/api یا فایل docs/openapi.json ببینید.

| بخش | مسیرهای اصلی | کاربرد |
|---|---|---|
| ورود و حساب | /api/auth/methods، /api/auth/samad، /api/login، /api/register، /api/me | روش‌های ورود فعال، ورود سَمَد یا گذرواژه‌ای و اطلاعات حساب |
| دسته‌بندی و تیکت | /api/categories، /api/tickets و مسیرهای پاسخ و بستن تیکت | مشاهدهٔ دسته‌بندی‌ها و ثبت یا پیگیری درخواست پشتیبانی |
| خوابگاه و میهمانی | /api/dormitories، /api/guest-requests، /api/guest-requests/status | مشاهدهٔ ظرفیت خوابگاه، ثبت درخواست و پیگیری با کد ملی |
| سالن و رزرو | /api/halls، /api/halls/{hall}/slots، /api/halls/{hall}/availability، /api/reservations | برنامهٔ سالن، وضعیت سانس‌ها و مدیریت رزرو |
| اعلان‌ها و نمایه | /api/notifications، /api/notification-settings، /api/profile | اعلان‌های درون‌برنامه‌ای و تنظیمات حساب |
| نسخهٔ برنامه | /api/app/version، /api/app/download/{version_code} | بررسی نسخه و دریافت نسخهٔ منتشرشده |
| مسابقات | /api/tournaments، /api/teams و مسیرهای مرتبط | مسابقات، تیم‌ها، دعوت‌ها، بازی‌ها و جدول رتبه‌بندی |

برخی مسیرها عمومی هستند و برخی به حساب فعال و توکن دسترسی نیاز دارند. روش احراز هویت، ورودی دقیق هر مسیر و محدودیت‌ها را از مستندات همان مسیر بررسی کنید؛ برای نمونهٔ درخواست‌ها، هدر Accept: application/json را بفرستید. ورود سَمَد فقط در صورت فعال‌بودن SAMAD_LOGIN_ENABLED قابل استفاده است.

## آزمون‌ها

~~~bash
php artisan test
~~~

## نکات استقرار

- فایل .env، کلید برنامه، گذرواژه‌ها و هرگونه توکن را در مخزن عمومی قرار ندهید.
- در سرور، APP_ENV=production و APP_DEBUG=false تنظیم کنید و برای مدیر اصلی گذرواژهٔ اولیهٔ امن و اختصاصی قرار دهید.
- دسترسی نوشتن به storage و bootstrap/cache را برای کاربر اجرای PHP فراهم کنید.
- اگر از فایل‌های پیوست یا انتشار برنامه استفاده می‌کنید، مسیر ذخیره‌سازی و دسترسی وب‌سرور را مطابق تنظیمات FILESYSTEM_DISK و تنظیمات انتشار برنامه بررسی کنید.
