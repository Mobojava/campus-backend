<?php

namespace App\Providers;

use App\Models\User;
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
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Gate::define('viewApiDocs', fn (?User $user): bool => app()->environment('local') || ($user?->role === 'admin' && $user->status === 'active'));

        Scramble::afterOpenApiGenerated(function (OpenApi $openApi): void {
            $requestExamples = [
                '/register|post' => ['first_name' => 'علی', 'last_name' => 'نمونه', 'national_id' => '0084575943', 'student_number' => '14030001', 'password' => 'secret123', 'captcha_key' => 'کلید کپچا', 'captcha_answer' => 'ABCDE'],
                '/login|post' => ['national_id' => '0084575943', 'password' => 'secret123', 'captcha_key' => 'کلید کپچا', 'captcha_answer' => 'ABCDE'],
                '/tickets|post' => ['category_id' => 1, 'type' => 'problem', 'title' => 'نمونه عنوان', 'body' => 'شرح درخواست'],
                '/tickets/{ticket}/replies|post' => ['body' => 'پاسخ نمونه'],
                '/reservations|post' => ['hall_slot_id' => 1, 'reserve_date' => '2030-01-15', 'team_size' => 2, 'note' => 'نمونه'],
                '/guest-requests|post' => ['host_student_number' => '14030001', 'guest_first_name' => 'رضا', 'guest_last_name' => 'نمونه', 'guest_national_id' => '0084575943', 'guest_phone' => '09120000000', 'nights' => 1, 'arrival_date' => '2030-01-15', 'captcha_key' => 'کلید کپچا', 'captcha_answer' => 'ABCDE'],
            ];
            $successExamples = [
                '/captcha|get' => ['key' => 'کلید کپچا', 'image' => 'data:image/png;base64,...', 'expires_in' => 180],
                '/register|post' => ['message' => 'درخواست ثبت‌نام شما ارسال شد و پس از تأیید فعال می‌شود.', 'data' => ['id' => 1, 'status' => 'pending']],
                '/login|post' => ['data' => ['id' => 1, 'first_name' => 'علی', 'last_name' => 'نمونه', 'role' => 'student', 'status' => 'active'], 'token' => '1|نمونه‌توکن', 'token_type' => 'Bearer'],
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
                '/reservations|get' => ['data' => [], 'meta' => ['current_page' => 1, 'per_page' => 15]],
                '/reservations|post' => ['data' => ['id' => 1, 'reserve_date' => '2030-01-15', 'is_active' => true]],
                '/reservations/{reservation}/cancel|post' => ['data' => ['id' => 1, 'is_active' => null]],
                '/guest-requests|get' => ['data' => [], 'meta' => ['current_page' => 1, 'per_page' => 15]],
                '/guest-requests|post' => ['data' => ['id' => 1, 'status' => 'pending', 'nights' => 1]],
                '/app/version|get' => ['data' => ['app_min_version' => '1.0.0', 'app_download_url' => 'https://example.test/app']],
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

                    $successStatus = in_array($operationKey, ['/register|post', '/tickets|post', '/tickets/{ticket}/replies|post', '/guest-requests|post'], true) ? '201' : '200';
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
                    $isPublic = in_array($route, ['/captcha', '/register', '/login', '/app/version'], true)
                        || ($route === '/guest-requests' && $method === 'post');

                    if (! $isPublic) {
                        $addResponse($operation, 401, 'توکن احراز هویت معتبر نیست یا ارسال نشده است.');
                        $addResponse($operation, 403, 'دسترسی کاربر رد شده یا حساب او فعال نیست.');
                    }

                    if (str_contains($route, '{')) {
                        $addResponse($operation, 404, 'منبع موردنظر پیدا نشد یا به کاربر جاری تعلق ندارد.');
                    }

                    $hasValidation = ($route === '/tickets' && $method === 'get')
                        || ($route === '/halls/{hall}/slots' && $method === 'get')
                        || ($method === 'post' && in_array($route, ['/register', '/login', '/tickets', '/tickets/{ticket}/replies', '/reservations', '/guest-requests'], true));

                    if ($hasValidation) {
                        $addResponse($operation, 422, 'ورودی‌ها نامعتبر هستند؛ پاسخ شامل message و errors است.');
                    }

                    if (($route === '/captcha' && $method === 'get')
                        || ($method === 'post' && in_array($route, ['/register', '/login', '/guest-requests'], true))) {
                        $addResponse($operation, 429, 'محدودیت تعداد درخواست‌ها رد شده است.');
                    }
                }
            }
        });

        RateLimiter::for('captcha', fn (Request $request): Limit => Limit::perMinute(12)->by($request->ip()));
        RateLimiter::for('register', fn (Request $request): Limit => Limit::perHour(5)->by($request->ip()));
        RateLimiter::for('login-ip', fn (Request $request): Limit => Limit::perMinute(30)->by($request->ip()));
        RateLimiter::for('guest-requests', fn (Request $request): array => [
            Limit::perHour(10)->by($request->ip()),
            Limit::perHour(3)->by($request->ip().'|'.hash('sha256', (string) $request->input('guest_national_id'))),
        ]);
    }
}
