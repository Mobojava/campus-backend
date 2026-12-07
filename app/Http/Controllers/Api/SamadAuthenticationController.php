<?php

namespace App\Http\Controllers\Api;

use App\Contracts\SamadIdentityVerifier;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\SamadAuthenticationRequest;
use App\Http\Resources\Api\UserResource;
use App\Models\User;
use App\Services\ActivityLogger;
use App\Services\NotificationService;
use Dedoc\Scramble\Attributes\Group;
use Illuminate\Http\JsonResponse;

#[Group(
    name: 'ورود با سماد',
    description: <<<'MARKDOWN'
## ورود با سماد

این مسیر فقط وقتی فعال است که `SAMAD_LOGIN_ENABLED=true` باشد؛ در غیر این صورت پاسخ 404
می‌دهد. اثبات هویت فقط در همان درخواست بررسی می‌شود و هیچ‌جا ذخیره نمی‌شود.

اگر حسابی با کد ملی و شمارهٔ دانشجویی تأییدشده وجود نداشته باشد، یک حساب دانشجویی فعال
ساخته می‌شود و ورود ادامه پیدا می‌کند. مشخصات هویتی از بدنهٔ درخواست خوانده نمی‌شود و فقط
از نتیجهٔ تأیید توکن سماد می‌آید.
MARKDOWN,
    weight: 1,
)]
class SamadAuthenticationController extends Controller
{
    /** ورود با اثبات هویت سماد؛ در صورت نبود حساب، حساب دانشجویی ساخته می‌شود. */
    public function __invoke(
        SamadAuthenticationRequest $request,
        SamadIdentityVerifier $verifier,
        ActivityLogger $activityLogger,
        NotificationService $notifications,
    ): JsonResponse {
        if (! config('services.samad.enabled')) {
            abort(404);
        }

        $identity = $verifier->verify($request->string('samad_token')->toString());

        if ($identity === null) {
            $activityLogger->log('samad.login.failed', null, ['reason' => 'verification_failed']);

            return response()->json([
                'message' => 'ورود از طریق سماد تأیید نشد.',
                'code' => 'samad_verification_failed',
            ], 401);
        }

        $user = User::query()
            ->where('national_id', $identity->nationalId)
            ->first();

        if ($user === null && User::query()->where('student_number', $identity->studentNumber)->exists()) {
            $activityLogger->log('samad.login.failed', null, ['reason' => 'identity_conflict']);

            return response()->json([
                'message' => 'شمارهٔ دانشجویی این توکن به حساب دیگری تعلق دارد.',
                'code' => 'samad_identity_conflict',
            ], 409);
        }

        if ($user !== null && $user->student_number !== $identity->studentNumber) {
            $activityLogger->log('samad.login.failed', $user, ['reason' => 'identity_conflict']);

            return response()->json([
                'message' => 'کد ملی این توکن به حساب دیگری تعلق دارد.',
                'code' => 'samad_identity_conflict',
            ], 409);
        }

        if ($user !== null && $user->role !== 'student') {
            $activityLogger->log('samad.login.failed', $user, ['reason' => 'account_not_found']);

            return response()->json([
                'message' => 'حساب دانشجویی با این هویت یافت نشد.',
                'code' => 'samad_account_not_found',
            ], 403);
        }

        $accountCreated = false;

        if ($user === null) {
            $user = User::query()->create([
                'first_name' => $identity->firstName ?? 'دانشجو',
                'last_name' => $identity->lastName ?? '',
                'national_id' => $identity->nationalId,
                'student_number' => $identity->studentNumber,
                'role' => 'student',
                'status' => 'active',
                'approved_at' => now(),
                'auth_source' => 'samad',
            ]);
            $accountCreated = true;
            $activityLogger->log('samad.account.created', $user);
        }

        if ($user->status !== 'active') {
            $activityLogger->log('samad.login.failed', $user, ['reason' => 'inactive_account']);

            return response()->json([
                'message' => 'حساب کاربری دانشجو فعال نیست.',
                'code' => 'account_inactive',
            ], 403);
        }

        $user->forceFill([
            'samad_verified_at' => now(),
            'auth_source' => 'samad',
        ])->save();

        $token = $user->createToken(
            'android',
            $user->must_change_password ? ['password-change'] : ['*'],
        )->plainTextToken;

        $activityLogger->log('samad.login', $user);
        $notifications->notifyLogin($user);

        return response()->json([
            'message' => $accountCreated ? 'حساب دانشجویی ساخته شد و ورود با موفقیت انجام شد.' : 'ورود با موفقیت انجام شد.',
            'account_created' => $accountCreated,
            'data' => new UserResource($user),
            'token' => $token,
            'token_type' => 'Bearer',
            'must_change_password' => (bool) $user->must_change_password,
        ]);
    }
}