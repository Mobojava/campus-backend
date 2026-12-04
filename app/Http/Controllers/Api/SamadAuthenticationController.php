<?php

namespace App\Http\Controllers\Api;

use App\Contracts\SamadIdentityVerifier;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\SamadAuthenticationRequest;
use App\Http\Resources\Api\UserResource;
use App\Models\User;
use App\Services\ActivityLogger;
use Dedoc\Scramble\Attributes\Group;
use Illuminate\Http\JsonResponse;

#[Group(
    name: 'ورود با سماد',
    description: <<<'MARKDOWN'
## ورود با سماد

این مسیر فقط وقتی فعال است که `SAMAD_LOGIN_ENABLED=true` باشد و یک پیاده‌سازی رسمی برای
`SamadIdentityVerifier` پیکربندی شده باشد. اثبات هویت فقط در همان درخواست بررسی می‌شود و
هیچ‌جا ذخیره نمی‌شود.

سماد فقط به حساب از پیش ساخته‌شده وصل می‌شود؛ حساب جدید ساخته نمی‌شود و مشخصات هویتی از
بدنهٔ درخواست پذیرفته نمی‌شود.
MARKDOWN,
    weight: 1,
)]
class SamadAuthenticationController extends Controller
{
    /** ورود با اثبات هویت سماد به حساب موجود. */
    public function __invoke(
        SamadAuthenticationRequest $request,
        SamadIdentityVerifier $verifier,
        ActivityLogger $activityLogger,
    ): JsonResponse {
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
            ->where('student_number', $identity->studentNumber)
            ->first();

        if (! $user || $user->role !== 'student') {
            $activityLogger->log('samad.login.failed', null, ['reason' => 'account_not_found']);

            return response()->json([
                'message' => 'حسابی با این هویت یافت نشد؛ ابتدا باید حساب شما توسط دانشگاه ساخته شود.',
                'code' => 'samad_account_not_found',
            ], 403);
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

        return response()->json([
            'data' => new UserResource($user),
            'token' => $token,
            'token_type' => 'Bearer',
            'must_change_password' => (bool) $user->must_change_password,
        ]);
    }
}
