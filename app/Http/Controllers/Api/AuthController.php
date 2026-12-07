<?php

namespace App\Http\Controllers\Api;

use App\Enums\NotificationType;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\ChangePasswordRequest;
use App\Http\Requests\Api\LoginRequest;
use App\Http\Resources\Api\UserResource;
use App\Models\User;
use App\Services\ActivityLogger;
use App\Services\Auth\LoginThrottleService;
use App\Services\NotificationService;
use App\Support\PersianDigits;
use Dedoc\Scramble\Attributes\ExcludeRouteFromDocs;
use Dedoc\Scramble\Attributes\Group;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

#[Group(
    name: 'ورود مستقیم و مدیریت توکن برنامه',
    description: <<<'MARKDOWN'
## ورود مستقیم دانشجو

ثبت‌نام آزاد بسته است؛ حساب دانشجو را ادمین در پنل می‌سازد و رمز اولیه (کد ملی یا رمز تصادفی) فقط یک‌بار به او اعلام می‌شود.

### مراحل ورود

۱. `GET /api/auth/methods` را برای اطلاع از روش‌های فعال ورود بخوانید.
۲. `GET /api/captcha` را بگیرید و `key` و پاسخ تصویر را نگه دارید.
۳. `POST /api/login` را با `student_number`، `national_id`، `password` و اطلاعات کپچا بفرستید. هر سه مقدار هویتی باید با یک حساب فعال مطابق باشد؛ در غیر این صورت پاسخ یکسان «اطلاعات واردشده درست نیست» برمی‌گردد.
۴. اگر `must_change_password` برابر `true` باشد، توکن صادرشده فقط برای `GET /api/me`، `POST /api/auth/change-password`، `POST /api/logout` و `POST /api/auth/logout-all` کار می‌کند و سایر مسیرها با کد `password_change_required` پاسخ ۴۰۳ می‌دهند.
۵. پس از تغییر گذرواژه، توکن تازه و عادی در پاسخ همان درخواست صادر می‌شود و همهٔ توکن‌های قبلی باطل می‌شوند.

رمز اولیهٔ منقضی با کد `initial_password_expired` رد می‌شود و باید توسط دفتر دانشگاه بازنشانی شود.
MARKDOWN,
    weight: 2,
)]
class AuthController extends Controller
{
    #[ExcludeRouteFromDocs]
    public function register(): JsonResponse
    {
        return response()->json([
            'message' => 'ثبت‌نام آزاد نیست؛ ادمین حساب را می‌سازد.',
            'code' => 'registration_closed',
        ], 403);
    }

    /** فهرست روش‌های ورود فعال. */
    public function methods(): JsonResponse
    {
        return response()->json([
            'direct' => true,
            'samad' => (bool) config('services.samad.enabled'),
        ]);
    }

    /** ورود مستقیم با شمارهٔ دانشجویی، کد ملی، گذرواژه و کپچا. */
    public function login(
        LoginRequest $request,
        LoginThrottleService $throttle,
        ActivityLogger $activityLogger,
        NotificationService $notifications,
    ): JsonResponse {
        $studentNumber = PersianDigits::toEnglish($request->string('student_number')->toString());
        $nationalId = PersianDigits::toEnglish($request->string('national_id')->toString());
        $accountKey = $throttle->accountKey($studentNumber, $nationalId);
        $ipKey = $throttle->ipKey((string) $request->ip());

        if (($seconds = $throttle->lockedSeconds($accountKey, $ipKey)) !== null) {
            return $this->lockedResponse($seconds);
        }

        $user = User::query()
            ->where('student_number', $studentNumber)
            ->where('national_id', $nationalId)
            ->first();

        if (! $user || ! filled($user->password) || ! Hash::check($request->string('password')->toString(), $user->password) || $user->status !== 'active') {
            $throttle->fail($accountKey, $ipKey);
            $activityLogger->log('login.failed', null, [
                'student_number_hash' => $this->fingerprint($studentNumber),
                'national_id_hash' => $this->fingerprint($nationalId),
            ]);

            return $this->invalidCredentialsResponse();
        }

        if ($user->initialPasswordExpired()) {
            $throttle->clear($accountKey, $ipKey);

            return response()->json([
                'message' => 'رمز اولیه منقضی شده؛ به دفتر دانشگاه مراجعه کنید.',
                'code' => 'initial_password_expired',
            ], 403);
        }

        $throttle->clear($accountKey, $ipKey);
        $token = $user->createToken(
            'android',
            $user->must_change_password ? ['password-change'] : ['*'],
        )->plainTextToken;

        $activityLogger->log('login', $user);
        $notifications->notifyLogin($user);

        return response()->json([
            'data' => new UserResource($user),
            'token' => $token,
            'token_type' => 'Bearer',
            'must_change_password' => (bool) $user->must_change_password,
        ]);
    }

    /** دریافت اطلاعات کاربر واردشده. */
    public function me(Request $request): UserResource
    {
        return new UserResource($request->user());
    }

    /** تغییر گذرواژهٔ اجباری یا اختیاری و صدور توکن تازه. */
    public function changePassword(
        ChangePasswordRequest $request,
        ActivityLogger $activityLogger,
        NotificationService $notifications,
    ): JsonResponse {
        $user = $request->user();

        if (! filled($user->password) || ! Hash::check($request->string('current_password')->toString(), $user->password)) {
            throw ValidationException::withMessages([
                'current_password' => ['گذرواژهٔ فعلی نادرست است.'],
            ]);
        }

        $user->password = $request->string('password')->toString();
        $user->must_change_password = false;
        $user->initial_password_expires_at = null;
        $user->save();

        $user->tokens()->delete();
        $token = $user->createToken('android')->plainTextToken;

        $activityLogger->log('auth.password_changed', $user);
        $notifications->send(
            $user,
            NotificationType::PasswordChanged,
            'رمز شما تغییر کرد',
            'گذرواژهٔ حساب شما تغییر کرد. اگر این تغییر را انجام نداده‌اید با پشتیبانی تماس بگیرید.',
            ['event' => 'password_changed'],
        );

        return response()->json([
            'message' => 'گذرواژهٔ شما با موفقیت تغییر کرد.',
            'data' => new UserResource($user),
            'token' => $token,
            'token_type' => 'Bearer',
            'must_change_password' => false,
        ]);
    }

    /** باطل‌کردن توکن دسترسی جاری. */
    public function logout(Request $request, NotificationService $notifications): JsonResponse
    {
        $user = $request->user();
        $notifications->notifyLogout($user);
        $user->currentAccessToken()?->delete();

        return response()->json(['message' => 'با موفقیت خارج شدید.']);
    }

    /** باطل‌کردن همهٔ توکن‌های حساب جاری. */
    public function logoutAll(Request $request): JsonResponse
    {
        $request->user()->tokens()->delete();

        return response()->json(['message' => 'همهٔ نشست‌های شما بسته شد.']);
    }

    private function lockedResponse(int $seconds): JsonResponse
    {
        return response()->json([
            'message' => 'به دلیل تلاش‌های ناموفق، ورود موقتاً قفل شده است. لطفاً بعداً دوباره تلاش کنید.',
            'code' => 'too_many_attempts',
            'retry_after' => $seconds,
        ], 429)->header('Retry-After', (string) $seconds);
    }

    private function invalidCredentialsResponse(): JsonResponse
    {
        return response()->json([
            'message' => 'اطلاعات واردشده درست نیست.',
            'code' => 'invalid_credentials',
        ], 401);
    }

    private function fingerprint(string $value): string
    {
        return hash_hmac('sha256', $value, (string) config('app.key'));
    }
}
