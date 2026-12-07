<?php

namespace App\Providers;

use App\Contracts\SamadIdentityVerifier;
use App\Models\User;
use App\Services\Samad\NotConfiguredVerifier;
use App\Support\PermissionCatalog;
use Dedoc\Scramble\Scramble;
use Dedoc\Scramble\Support\Generator\MediaType;
use Dedoc\Scramble\Support\Generator\OpenApi;
use Dedoc\Scramble\Support\Generator\Operation;
use Dedoc\Scramble\Support\Generator\RequestBodyObject;
use Dedoc\Scramble\Support\Generator\Response;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->bind(
            SamadIdentityVerifier::class,
            fn ($app): SamadIdentityVerifier => $app->make(
                $app['config']->get('services.samad.verifier', NotConfiguredVerifier::class),
            ),
        );
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Gate::define('viewApiDocs', fn (?User $user): bool => app()->environment('local') || ($user?->role === 'admin' && $user->status === 'active'));

        Gate::before(fn (User $user, string $ability): ?bool => $user->hasRole(PermissionCatalog::SUPER_ADMIN) ? true : null);

        Scramble::afterOpenApiGenerated(function (OpenApi $openApi): void {
            $requestExamples = [
                '/login|post' => ['student_number' => '14030001', 'national_id' => '0084575943', 'password' => 'secret123', 'captcha_key' => 'کلید کپچا', 'captcha_answer' => 'ABCDE'],
                '/auth/samad|post' => ['samad_token' => '<رشتهٔ اثبات هویت سماد>'],
                '/tickets|post' => ['national_id' => '0084575943', 'student_number' => '14030001', 'category_id' => 1, 'type' => 'problem', 'title' => 'نمونه عنوان', 'body' => 'شرح درخواست'],
                '/tickets/{ticket}/replies|post' => ['national_id' => '0084575943', 'student_number' => '14030001', 'body' => 'پاسخ نمونه'],
                '/tickets/{ticket}/close|post' => ['national_id' => '0084575943', 'student_number' => '14030001'],
                '/reservations|post' => ['national_id' => '0084575943', 'student_number' => '14030001', 'hall_slot_id' => 1, 'reserve_date' => '2030-01-15', 'team_size' => 2, 'note' => 'نمونه'],
                '/reservations/{reservation}/cancel|post' => ['national_id' => '0084575943', 'student_number' => '14030001'],
                '/guest-requests/status|post' => ['national_id' => '0084575943'],
                '/guest-requests|post' => ['host_student_number' => '14030001', 'guest_first_name' => 'رضا', 'guest_last_name' => 'نمونه', 'guest_national_id' => '0084575943', 'guest_phone' => '09120000000', 'dormitory_id' => 1, 'nights' => 1, 'arrival_date' => '2030-01-15'],
            ];
            $successExamples = [
                '/captcha|get' => ['key' => 'کلید کپچا', 'image' => 'data:image/png;base64,...', 'expires_in' => 180],
                '/login|post' => ['data' => ['id' => 1, 'first_name' => 'علی', 'last_name' => 'نمونه', 'must_change_password' => false, 'capabilities' => ['can_use_self' => false, 'can_use_dorm' => false, 'samad_linked' => false, 'must_change_password' => false]], 'token' => '1|نمونه‌توکن', 'token_type' => 'Bearer', 'must_change_password' => false],
                '/auth/samad|post' => ['message' => 'ورود با موفقیت انجام شد.', 'account_created' => false, 'data' => ['id' => 1, 'first_name' => 'علی', 'last_name' => 'نمونه', 'must_change_password' => false, 'capabilities' => ['can_use_self' => true, 'can_use_dorm' => true, 'samad_linked' => true, 'must_change_password' => false]], 'token' => '1|sample-token', 'token_type' => 'Bearer', 'must_change_password' => false],
                '/logout|post' => ['message' => 'با موفقیت خارج شدید.'],
                '/me|get' => ['data' => ['id' => 1, 'first_name' => 'علی', 'last_name' => 'نمونه', 'status' => 'active']],
                '/categories|get' => ['data' => [['id' => 1, 'name' => 'آموزشی', 'children' => []]]],
                '/tickets|get' => ['data' => [], 'links' => ['first' => '...', 'last' => '...', 'prev' => null, 'next' => null], 'meta' => ['current_page' => 1, 'per_page' => 15]],
                '/tickets|post' => ['data' => ['id' => 1, 'title' => 'نمونه عنوان', 'type' => 'problem', 'status' => 'open']],
                '/tickets/{ticket}|get' => ['data' => ['id' => 1, 'title' => 'نمونه عنوان', 'status' => 'open', 'replies' => [], 'attachments' => []]],
                '/tickets/{ticket}/replies|post' => ['data' => ['id' => 1, 'body' => 'پاسخ نمونه']],
                '/tickets/{ticket}/close|post' => ['data' => ['id' => 1, 'status' => 'closed']],
                '/halls|get' => ['data' => [['id' => 1, 'name' => 'سالن نمونه', 'type' => 'multi_purpose', 'sports' => []]], 'meta' => ['current_page' => 1, 'per_page' => 15]],
                '/halls/{hall}/slots|get' => ['date' => '2030-01-15', 'weekday' => 3, 'data' => [['id' => 1, 'start_time' => '09:00', 'end_time' => '10:00', 'is_available' => true]]],
                '/halls/{hall}/availability|get' => ['generated_at' => '2026-11-22T09:00:00+03:30', 'server_time' => '2026-11-22T09:00:00+03:30', 'timezone' => 'Asia/Tehran', 'window' => ['from' => '2026-11-22', 'to' => '2026-11-28', 'days' => 7], 'limits' => ['max_active_per_user' => 2, 'active_count' => 1, 'remaining' => 1], 'hall' => ['id' => 1, 'name' => 'سالن نمونه', 'type' => 'gym'], 'sports' => [['id' => 1, 'name' => 'والیبال']], 'days' => [['date' => '2026-11-22', 'weekday' => 1, 'weekday_label' => 'یکشنبه', 'slots' => [['slot_id' => 1, 'start_time' => '09:00', 'end_time' => '10:00', 'status' => 'available', 'reservation' => null]]]]],
                '/reservations|get' => ['data' => [['id' => 1, 'hall' => ['id' => 1, 'name' => 'سالن نمونه'], 'reserve_date' => '2026-11-23', 'weekday_label' => 'دوشنبه', 'start_time' => '09:00', 'end_time' => '10:00', 'sport' => ['id' => 1, 'name' => 'والیبال'], 'team_size' => 4, 'note' => null, 'status' => 'active', 'can_cancel' => true, 'created_at' => '2026-11-22T09:00:00+03:30']], 'meta' => ['current_page' => 1, 'per_page' => 15]],
                '/reservations|post' => ['data' => ['id' => 1, 'hall' => ['id' => 1, 'name' => 'سالن نمونه'], 'reserve_date' => '2026-11-23', 'weekday_label' => 'دوشنبه', 'start_time' => '09:00', 'end_time' => '10:00', 'sport' => ['id' => 1, 'name' => 'والیبال'], 'team_size' => 4, 'note' => null, 'status' => 'active', 'can_cancel' => true, 'created_at' => '2026-11-22T09:00:00+03:30']],
                '/reservations/{reservation}/cancel|post' => ['data' => ['id' => 1, 'is_active' => null]],
                '/guest-requests|get' => ['data' => [], 'meta' => ['current_page' => 1, 'per_page' => 15]],
                '/guest-requests|post' => ['data' => ['id' => 1, 'status' => 'pending', 'nights' => 1]],
                '/dormitories|get' => ['generated_at' => '2026-12-06T09:00:00+03:30', 'timezone' => 'Asia/Tehran', 'window' => ['from' => '2026-12-06', 'to' => '2026-12-12', 'days' => 7], 'data' => [['id' => 1, 'name' => 'خوابگاه پسرانه ۱', 'capacity' => 10, 'availability' => [['date' => '2026-12-06', 'weekday_label' => 'شنبه', 'occupied' => 2, 'remaining' => 8, 'is_full' => false]]]]],
                '/dormitories/{dormitory}/availability|get' => ['dormitory' => ['id' => 1, 'name' => 'خوابگاه پسرانه ۱', 'capacity' => 10], 'window' => ['from' => '2026-12-06', 'to' => '2026-12-12', 'days' => 7], 'date' => '2026-12-06', 'weekday_label' => 'شنبه', 'occupied' => 2, 'remaining' => 8, 'is_full' => false],
                '/guest-requests/status|post' => ['data' => [['id' => 42, 'arrival_date' => '2030-01-15', 'nights' => 2, 'status' => 'rejected', 'admin_note' => 'علت رد: اطلاعات درخواست نیاز به اصلاح دارد.', 'assignment' => ['note' => 'یادداشت مسئول تخصیص', 'images' => [['id' => 7, 'url' => 'https://example.test/storage/attachments/guest-request.jpg', 'mime_type' => 'image/jpeg', 'size' => 245760]]]]], 'links' => ['first' => '...', 'last' => '...', 'prev' => null, 'next' => null], 'meta' => ['current_page' => 1, 'per_page' => 15, 'total' => 1]],
                '/notifications|get' => ['items' => [['id' => 12, 'type' => 'ticket_replied', 'title' => 'پاسخ جدید برای تیکت شما', 'body' => 'برای تیکت شما پاسخ تازه‌ای ثبت شد. برای مشاهده به برنامه مراجعه کنید.', 'data' => ['ticket_id' => 5], 'is_read' => false, 'created_at' => '2026-11-26T10:30:00+03:30']], 'unread_count' => 1, 'latest_id' => 12],
                '/notifications/unread-count|get' => ['unread_count' => 1],
                '/notifications/{notification}/read|post' => ['message' => 'اعلان خوانده‌شده علامت‌گذاری شد.', 'data' => ['id' => 12, 'type' => 'ticket_replied', 'title' => 'پاسخ جدید برای تیکت شما', 'body' => 'برای تیکت شما پاسخ تازه‌ای ثبت شد. برای مشاهده به برنامه مراجعه کنید.', 'data' => ['ticket_id' => 5], 'is_read' => true, 'created_at' => '2026-11-26T10:30:00+03:30'], 'unread_count' => 0],
                '/notifications/read-all|post' => ['message' => 'همهٔ اعلان‌ها خوانده‌شده علامت‌گذاری شدند.', 'updated_count' => 3],
                '/app/version|get' => ['data' => ['current_version' => '2.3.0', 'app_latest_version' => '2.4.0', 'app_min_version' => null, 'update_available' => true, 'update_required' => false, 'description' => 'بهبودها و اصلاحات این نسخه', 'published_at' => '2030-01-01T09:00:00+00:00', 'mandatory_at' => '2030-01-04T09:00:00+00:00', 'app_download_url' => 'https://example.test/app', 'latest_version_code' => 24, 'latest_version_name' => '2.4.0', 'min_required_version_code' => 20, 'release_notes' => 'بهبودها و اصلاحات این نسخه', 'apk_size' => 24576000, 'apk_sha256' => '0123456789abcdef0123456789abcdef0123456789abcdef0123456789abcdef', 'download_url' => 'https://example.test/api/app/download/24', 'external_download_url' => 'https://example.test/app', 'is_mandatory' => false]],
            ];

            $addResponse = static function (Operation $operation, int $status, string $description): void {
                foreach ($operation->responses ?? [] as $response) {
                    if ($response instanceof Response && (int) $response->code === $status) {
                        $response->setDescription($description);

                        return;
                    }
                }

                $operation->addResponse(Response::make($status)->setDescription($description));
            };

            foreach ($openApi->paths as $path) {
                foreach ($path->operations as $operation) {
                    $method = strtolower($operation->method);
                    $route = '/'.$path->path;
                    $operationKey = $route.'|'.$method;

                    if (isset($requestExamples[$operationKey]) && $operation->requestBodyObject instanceof RequestBodyObject) {
                        foreach ($operation->requestBodyObject->content as $contentType => $content) {
                            if ($content instanceof MediaType) {
                                $content->setExample($requestExamples[$operationKey]);
                            } else {
                                $operation->requestBodyObject->content[$contentType] = new MediaType(schema: $content, example: $requestExamples[$operationKey]);
                            }
                        }
                    }

                    $successStatus = in_array($operationKey, ['/tickets|post', '/tickets/{ticket}/replies|post', '/guest-requests|post'], true) ? '201' : '200';
                    foreach ($operation->responses ?? [] as $response) {
                        if (! $response instanceof Response || (string) $response->code !== $successStatus || ! isset($successExamples[$operationKey])) {
                            continue;
                        }

                        foreach ($response->content as $contentType => $content) {
                            if ($content instanceof MediaType) {
                                $content->setExample($successExamples[$operationKey]);
                            } else {
                                $response->content[$contentType] = new MediaType(schema: $content, example: $successExamples[$operationKey]);
                            }
                        }
                    }
                    $isPublic = in_array($route, ['/captcha', '/login', '/app/version', '/auth/samad'], true)
                        || str_starts_with($route, '/app/download')
                        || str_starts_with($route, '/dormitories')
                        || in_array($route, ['/halls', '/halls/{hall}/slots', '/reservations', '/reservations/{reservation}/cancel'], true)
                        || str_starts_with($route, '/tickets')
                        || (in_array($route, ['/guest-requests', '/guest-requests/status'], true) && $method === 'post');

                    if (! $isPublic) {
                        $addResponse($operation, 401, 'توکن دسترسی معتبر نیست یا ارسال نشده است.');
                        $addResponse($operation, 403, 'دسترسی کاربر رد شده یا حساب او فعال نیست.');
                    }

                    if ($operationKey === '/reservations|post') {
                        $addResponse($operation, 409, "\u{0633}\u{0627}\u{0646}\u{0633} \u{0642}\u{0628}\u{0644}\u{0627}\u{064B} \u{0631}\u{0632}\u{0631}\u{0648} \u{0634}\u{062F}\u{0647} \u{0627}\u{0633}\u{062A}.");
                    }

                    if (in_array($operationKey, ['/reservations|get', '/reservations|post', '/reservations/{reservation}/cancel|post'], true)) {
                        $addResponse($operation, 403, 'دسترسی به این عملیات رد شده است.');
                        $addResponse($operation, 404, 'حساب، سانس یا رزرو موردنظر پیدا نشد.');
                        $addResponse($operation, 429, 'درخواست از محدودکنندهٔ شبکه یا میزبانی عبور نکرده است.');
                    }

                    if ($operationKey === '/reservations/{reservation}/cancel|post') {
                        $addResponse($operation, 409, 'این رزرو قبلاً لغو شده است.');
                    }

                    if ($route === '/halls/{hall}/availability' && $method === 'get') {
                        $addResponse($operation, 429, 'درخواست از محدودکنندهٔ شبکه یا میزبانی عبور نکرده است.');
                    }

                    if (str_contains($route, '{')) {
                        $addResponse($operation, 404, 'منبع موردنظر پیدا نشد یا به کاربر جاری تعلق ندارد.');
                    }

                    $hasValidation = str_starts_with($route, '/tickets')
                        || (in_array($route, ['/halls/{hall}/slots', '/halls/{hall}/availability'], true) && $method === 'get')
                        || ($route === '/dormitories/{dormitory}/availability' && $method === 'get')
                        || ($route === '/reservations' && $method === 'get')
                        || ($route === '/notifications' && $method === 'get')
                        || ($route === '/auth/samad' && $method === 'post')
                        || ($method === 'post' && in_array($route, ['/login', '/tickets', '/tickets/{ticket}/replies', '/reservations'], true));

                    if ($hasValidation) {
                        $addResponse($operation, 422, 'ورودی‌ها نامعتبر هستند؛ پاسخ شامل message و errors است.');
                    }

                    if ($route === '/auth/samad' && $method === 'post') {
                        $addResponse($operation, 404, 'ورود با ساماد در این سرور غیرفعال است.');
                        $addResponse($operation, 401, 'اثبات هویت سماد تأیید نشد.');
                        $addResponse($operation, 403, 'حساب کاربری فعال نیست.');
                        $addResponse($operation, 409, 'کد ملی یا شمارهٔ دانشجویی با حساب دیگری تداخل دارد.');
                    }

                    if (($route === '/captcha' && $method === 'get')
                        || ($route === '/auth/samad' && $method === 'post')
                        || $route === '/app/version'
                        || str_starts_with($route, '/app/download')
                        || str_starts_with($route, '/tickets')
                        || str_starts_with($route, '/dormitories')
                        || str_starts_with($route, '/notifications')
                        || ($method === 'post' && $route === '/login')) {
                        $addResponse($operation, 429, 'محدودیت تعداد درخواست‌ها رد شده است.');
                    }
                }
            }
        });

        RateLimiter::for('captcha', fn (Request $request): Limit => Limit::perMinute(12)->by($request->ip()));
        RateLimiter::for('register', fn (Request $request): Limit => Limit::perHour(5)->by($request->ip()));
        RateLimiter::for('login-ip', fn (Request $request): Limit => Limit::perMinute(30)->by($request->ip()));
        RateLimiter::for('samad-auth', fn (Request $request): Limit => Limit::perMinute(30)->by($request->ip()));
        RateLimiter::for('ticket-public', fn (Request $request): array => [
            Limit::perMinute(5)->by($request->ip()),
            Limit::perHour(20)->by($request->ip()),
        ]);
        RateLimiter::for('guest-request', fn (Request $request): array => [
            Limit::perMinute(5)->by($request->ip()),
            Limit::perHour(20)->by($request->ip()),
        ]);
        RateLimiter::for('guest-availability', fn (Request $request): Limit => Limit::perMinute(120)->by($request->ip()));
        RateLimiter::for('ticket-access', fn (Request $request): array => [
            Limit::perMinute(30)->by($request->ip()),
            Limit::perHour(300)->by($request->ip()),
        ]);
        RateLimiter::for('notifications-poll', fn (Request $request): Limit => Limit::perMinute(120)->by($request->user()?->getAuthIdentifier() ?? $request->ip()));
        RateLimiter::for('staff-user-reports', fn (Request $request): Limit => Limit::perMinute(120)->by($request->user()?->getAuthIdentifier() ?? $request->ip()));
        RateLimiter::for('app-release-info', fn (Request $request): Limit => Limit::perMinute(120)->by($request->ip()));
        RateLimiter::for('app-download', fn (Request $request): Limit => Limit::perMinute(60)->by($request->ip()));
        RateLimiter::for('tournaments', fn (Request $request): Limit => Limit::perMinute(60)->by($request->user()?->getAuthIdentifier() ?? $request->ip()));
        RateLimiter::for('team-actions', fn (Request $request): Limit => Limit::perMinute(30)->by($request->user()?->getAuthIdentifier() ?? $request->ip()));
    }
}
