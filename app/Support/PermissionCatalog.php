<?php

namespace App\Support;

final class PermissionCatalog
{
    public const SUPER_ADMIN = 'super_admin';

    /**
     * @return array<string, array{label: string, permissions: array<string, string>}>
     */
    public static function groups(): array
    {
        return [
            'dashboard' => [
                'label' => 'داشبورد',
                'permissions' => [
                    'dashboard.view' => 'مشاهدهٔ داشبورد',
                ],
            ],
            'activity_logs' => [
                'label' => 'گزارش فعالیت‌ها',
                'permissions' => [
                    'activity_logs.view' => 'مشاهدهٔ گزارش فعالیت‌ها',
                ],
            ],
            'reports' => [
                'label' => 'گزارش‌ها',
                'permissions' => [
                    'reports.view' => 'مشاهدهٔ گزارش‌ها و خروجی اکسل',
                ],
            ],
            'users' => [
                'label' => 'دانشجویان',
                'permissions' => [
                    'users.view' => 'مشاهدهٔ دانشجویان',
                    'users.create' => 'افزودن دانشجو',
                    'users.update' => 'ویرایش دانشجو',
                    'users.delete' => 'حذف دانشجو',
                    'users.approve' => 'تأیید یا رد ثبت‌نام',
                    'users.block' => 'مسدودسازی و رفع مسدودی',
                    'users.reset_password' => 'تغییر گذرواژهٔ دانشجو',
                ],
            ],
            'admins' => [
                'label' => 'مدیران',
                'permissions' => [
                    'admins.view' => 'مشاهدهٔ مدیران',
                    'admins.create' => 'افزودن مدیر',
                    'admins.update' => 'ویرایش مدیر و نقش‌ها',
                    'admins.block' => 'مسدودسازی و رفع مسدودی مدیر',
                    'admins.reset_password' => 'تغییر گذرواژهٔ مدیر',
                ],
            ],
            'roles' => [
                'label' => 'نقش‌ها و دسترسی‌ها',
                'permissions' => [
                    'roles.view' => 'مشاهدهٔ نقش‌ها',
                    'roles.create' => 'ایجاد نقش',
                    'roles.update' => 'ویرایش نقش و دسترسی‌ها',
                    'roles.delete' => 'حذف نقش',
                ],
            ],
            'tickets' => [
                'label' => 'تیکت‌ها',
                'permissions' => [
                    'tickets.view' => 'مشاهدهٔ تیکت‌ها',
                    'tickets.create' => 'ثبت تیکت',
                    'tickets.update' => 'ویرایش تیکت',
                    'tickets.reply' => 'پاسخ به تیکت',
                    'tickets.close' => 'بستن تیکت',
                    'tickets.reopen' => 'بازگشایی تیکت',
                ],
            ],
            'guest_requests' => [
                'label' => 'درخواست‌های مهمان',
                'permissions' => [
                    'guest_requests.view' => 'مشاهدهٔ درخواست‌های مهمان',
                    'guest_requests.assign' => 'تخصیص خوابگاه به مهمان',
                    'guest_requests.approve' => 'تأیید درخواست مهمان',
                    'guest_requests.reject' => 'رد درخواست مهمان',
                ],
            ],
            'guest_assignments' => [
                'label' => 'تخصیص‌های مهمان',
                'permissions' => [
                    'guest_assignments.view' => 'مشاهدهٔ تخصیص‌های مهمان',
                ],
            ],
            'reservations' => [
                'label' => 'رزرو سالن',
                'permissions' => [
                    'reservations.view' => 'مشاهدهٔ رزروها',
                    'reservations.cancel' => 'لغو رزرو',
                ],
            ],
            'user_reports' => [
                'label' => 'گزارش‌های تخلف',
                'permissions' => [
                    'user_reports.view' => 'مشاهدهٔ گزارش‌های تخلف',
                    'user_reports.create' => 'ثبت گزارش تخلف',
                    'user_reports.review' => 'بررسی گزارش تخلف',
                ],
            ],
            'announcements' => [
                'label' => 'اعلان‌ها',
                'permissions' => [
                    'announcements.view' => 'مشاهدهٔ اعلان‌های ارسالی',
                    'announcements.create' => 'ارسال اعلان',
                ],
            ],
            'app_updates' => [
                'label' => 'به‌روزرسانی برنامه',
                'permissions' => [
                    'app_updates.view' => 'مشاهدهٔ درخواست‌های به‌روزرسانی',
                    'app_updates.create' => 'ثبت درخواست به‌روزرسانی',
                    'app_updates.update' => 'ویرایش درخواست به‌روزرسانی',
                    'app_updates.delete' => 'حذف درخواست به‌روزرسانی',
                ],
            ],
            'app_releases' => [
                'label' => 'نسخه‌های اپ',
                'permissions' => [
                    'app_releases.view' => 'مشاهدهٔ نسخه‌های اپ',
                    'app_releases.create' => 'بارگذاری نسخهٔ تازهٔ اپ',
                    'app_releases.update' => 'ویرایش و فعال/غیرفعال‌سازی نسخهٔ اپ',
                ],
            ],
            'dormitories' => [
                'label' => 'خوابگاه‌ها',
                'permissions' => [
                    'dormitories.view' => 'مشاهدهٔ خوابگاه‌ها',
                    'dormitories.create' => 'افزودن خوابگاه',
                    'dormitories.update' => 'ویرایش خوابگاه',
                    'dormitories.delete' => 'حذف خوابگاه',
                ],
            ],
            'halls' => [
                'label' => 'سالن‌ها',
                'permissions' => [
                    'halls.view' => 'مشاهدهٔ سالن‌ها',
                    'halls.create' => 'افزودن سالن',
                    'halls.update' => 'ویرایش سالن',
                    'halls.delete' => 'حذف سالن',
                ],
            ],
            'hall_slots' => [
                'label' => 'سانس‌های سالن',
                'permissions' => [
                    'hall_slots.view' => 'مشاهدهٔ سانس‌ها',
                    'hall_slots.create' => 'افزودن سانس',
                    'hall_slots.update' => 'ویرایش سانس',
                    'hall_slots.delete' => 'حذف سانس',
                ],
            ],
            'sports' => [
                'label' => 'رشته‌های ورزشی',
                'permissions' => [
                    'sports.view' => 'مشاهدهٔ رشته‌های ورزشی',
                    'sports.create' => 'افزودن رشتهٔ ورزشی',
                    'sports.update' => 'ویرایش رشتهٔ ورزشی',
                    'sports.delete' => 'حذف رشتهٔ ورزشی',
                ],
            ],
            'tournaments' => [
                'label' => 'مسابقات',
                'permissions' => [
                    'tournaments.view' => 'مشاهدهٔ مسابقات',
                    'tournaments.create' => 'افزودن مسابقه',
                    'tournaments.update' => 'ویرایش مسابقه',
                    'tournaments.delete' => 'حذف مسابقه',
                ],
            ],
            'teams' => [
                'label' => 'تیم‌های مسابقات',
                'permissions' => [
                    'teams.view' => 'مشاهدهٔ تیم‌ها و صف بررسی',
                    'teams.review' => 'تأیید، رد یا درخواست اصلاح تیم',
                    'teams.update' => 'ویرایش نام و اعضای تیم',
                ],
            ],
            'categories' => [
                'label' => 'دسته‌بندی‌ها',
                'permissions' => [
                    'categories.view' => 'مشاهدهٔ دسته‌بندی‌ها',
                    'categories.create' => 'افزودن دسته‌بندی',
                    'categories.update' => 'ویرایش دسته‌بندی',
                    'categories.delete' => 'حذف دسته‌بندی',
                ],
            ],
            'settings' => [
                'label' => 'تنظیمات',
                'permissions' => [
                    'settings.view' => 'مشاهدهٔ تنظیمات',
                    'settings.create' => 'افزودن تنظیم',
                    'settings.update' => 'ویرایش تنظیم',
                    'settings.delete' => 'حذف تنظیم',
                ],
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public static function permissions(): array
    {
        $permissions = [];

        foreach (self::groups() as $group) {
            $permissions = [...$permissions, ...$group['permissions']];
        }

        return $permissions;
    }

    /**
     * @return array<string, string>
     */
    public static function options(): array
    {
        $options = [];

        foreach (self::groups() as $group) {
            foreach ($group['permissions'] as $name => $label) {
                $options[$name] = $group['label'].' — '.$label;
            }
        }

        return $options;
    }

    public static function label(string $permission): string
    {
        return self::permissions()[$permission] ?? $permission;
    }

    /**
     * @return array<string, array{label: string, description: string, permissions: array<int, string>}>
     */
    public static function presets(): array
    {
        $all = array_keys(self::permissions());
        $viewOnly = array_values(array_filter($all, fn (string $permission): bool => str_ends_with($permission, '.view')));

        return [
            self::SUPER_ADMIN => [
                'label' => 'مدیر کل',
                'description' => 'دسترسی کامل به همهٔ بخش‌های سامانه؛ این نقش قابل حذف یا محدودسازی نیست.',
                'permissions' => $all,
            ],
            'system_manager' => [
                'label' => 'مدیر سامانه',
                'description' => 'مدیریت کاربران، تنظیمات، اعلان‌ها و اطلاعات پایهٔ سامانه.',
                'permissions' => [
                    'dashboard.view', 'activity_logs.view',
                    'reports.view',
                    'users.view', 'users.create', 'users.update', 'users.delete', 'users.approve', 'users.block', 'users.reset_password',
                    'announcements.view', 'announcements.create',
                    'app_updates.view', 'app_updates.create', 'app_updates.update', 'app_updates.delete',
                    'app_releases.view', 'app_releases.create', 'app_releases.update',
                    'settings.view', 'settings.create', 'settings.update', 'settings.delete',
                    'categories.view', 'categories.create', 'categories.update', 'categories.delete',
                    'dormitories.view', 'dormitories.create', 'dormitories.update', 'dormitories.delete',
                    'halls.view', 'halls.create', 'halls.update', 'halls.delete',
                    'hall_slots.view', 'hall_slots.create', 'hall_slots.update', 'hall_slots.delete',
                    'sports.view', 'sports.create', 'sports.update', 'sports.delete',
                    'tournaments.view', 'tournaments.create', 'tournaments.update', 'tournaments.delete',
                    'teams.view', 'teams.review', 'teams.update',
                    'reservations.view', 'reservations.cancel',
                    'guest_requests.view', 'guest_assignments.view',
                    'tickets.view', 'user_reports.view',
                ],
            ],
            'student_services_manager' => [
                'label' => 'مدیر خدمات دانشجویی',
                'description' => 'پیگیری تیکت‌ها، مهمانان، رزروها و گزارش‌های تخلف.',
                'permissions' => [
                    'dashboard.view',
                    'tickets.view', 'tickets.create', 'tickets.update', 'tickets.reply', 'tickets.close', 'tickets.reopen',
                    'guest_requests.view', 'guest_requests.assign', 'guest_requests.approve', 'guest_requests.reject',
                    'guest_assignments.view',
                    'reservations.view', 'reservations.cancel',
                    'tournaments.view', 'teams.view', 'teams.review',
                    'dormitories.view', 'halls.view', 'hall_slots.view', 'sports.view', 'categories.view',
                    'user_reports.view', 'user_reports.create', 'user_reports.review',
                    'users.view', 'announcements.view',
                ],
            ],
            'dormitory_guest_manager' => [
                'label' => 'مدیر خوابگاه و مهمان',
                'description' => 'مدیریت درخواست‌ها و تخصیص‌های مهمان و اطلاعات خوابگاه.',
                'permissions' => [
                    'dashboard.view',
                    'guest_requests.view', 'guest_requests.assign', 'guest_requests.approve', 'guest_requests.reject',
                    'guest_assignments.view',
                    'dormitories.view', 'dormitories.update',
                    'halls.view',
                    'reservations.view',
                    'users.view',
                    'user_reports.view', 'user_reports.create',
                    'categories.view',
                ],
            ],
            'sports_manager' => [
                'label' => 'مدیر ورزش',
                'description' => 'مدیریت سالن‌ها، سانس‌ها، رشته‌های ورزشی و رزروها.',
                'permissions' => [
                    'dashboard.view',
                    'sports.view', 'sports.create', 'sports.update', 'sports.delete',
                    'tournaments.view', 'tournaments.create', 'tournaments.update', 'tournaments.delete',
                    'teams.view', 'teams.review', 'teams.update',
                    'halls.view', 'halls.create', 'halls.update', 'halls.delete',
                    'hall_slots.view', 'hall_slots.create', 'hall_slots.update', 'hall_slots.delete',
                    'categories.view',
                    'reservations.view', 'reservations.cancel',
                    'users.view',
                    'user_reports.view', 'user_reports.create',
                ],
            ],
            'support_agent' => [
                'label' => 'کارشناس پشتیبانی',
                'description' => 'پاسخ‌گویی و بستن تیکت‌های دانشجویان.',
                'permissions' => [
                    'dashboard.view',
                    'tickets.view', 'tickets.create', 'tickets.update', 'tickets.reply', 'tickets.close', 'tickets.reopen',
                    'users.view',
                    'announcements.view',
                    'user_reports.view', 'user_reports.create',
                ],
            ],
            'complaint_officer' => [
                'label' => 'مسئول رسیدگی به تخلفات',
                'description' => 'ثبت و بررسی گزارش‌های تخلف کاربران.',
                'permissions' => [
                    'dashboard.view', 'activity_logs.view',
                    'user_reports.view', 'user_reports.create', 'user_reports.review',
                    'users.view',
                ],
            ],
            'viewer' => [
                'label' => 'بازبین',
                'description' => 'دسترسی فقط‌خواندنی به بخش‌های مجاز سامانه.',
                'permissions' => $viewOnly,
            ],
        ];
    }
}
