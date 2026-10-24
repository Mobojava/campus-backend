<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\LoginRequest;
use App\Http\Requests\Api\RegisterRequest;
use App\Http\Resources\Api\UserResource;
use App\Models\User;
use App\Services\ActivityLogger;
use App\Support\PersianDigits;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;

class AuthController extends Controller
{
    public function register(RegisterRequest $request, ActivityLogger $activityLogger): JsonResponse
    {
        $user = User::create([
            ...$request->safe()->except(['captcha_key', 'captcha_answer']),
            'gender' => $request->input('gender', 'male'),
            'status' => 'pending',
            'role' => 'student',
        ]);

        $activityLogger->log('register', $user, [], $user->id);

        return response()->json([
            'message' => 'درخواست ثبت‌نام شما ارسال شد و پس از تأیید فعال می‌شود.',
            'data' => new UserResource($user),
        ], 201);
    }

    public function login(LoginRequest $request, ActivityLogger $activityLogger): JsonResponse
    {
        $nationalId = PersianDigits::toEnglish($request->string('national_id')->toString());
        $key = 'login:'.hash('sha256', $nationalId.'|'.$request->ip());

        if (RateLimiter::tooManyAttempts($key, 5)) {
            return response()->json(['message' => 'ورود موقتاً مسدود شده است. چند دقیقه بعد دوباره تلاش کنید.'], 429);
        }

        $user = User::where('national_id', $nationalId)->first();

        if (! $user || ! Hash::check($request->string('password')->toString(), $user->password)) {
            RateLimiter::hit($key, 300);
            $activityLogger->log('login.failed', null, ['national_id_hash' => hash('sha256', $nationalId)]);

            return response()->json(['message' => 'کد ملی یا رمز عبور نادرست است.'], 401);
        }

        if ($user->status !== 'active') {
            return response()->json([
                'status' => $user->status,
                'message' => match ($user->status) {
                    'pending' => 'حساب کاربری شما هنوز تأیید نشده است.',
                    'rejected' => 'درخواست حساب کاربری شما رد شده است.',
                    default => 'حساب کاربری شما غیرفعال است.',
                },
            ], 403);
        }

        RateLimiter::clear($key);
        $token = $user->createToken('android')->plainTextToken;
        $activityLogger->log('login', $user);

        return response()->json([
            'data' => new UserResource($user),
            'token' => $token,
            'token_type' => 'Bearer',
        ]);
    }

    public function me(Request $request): UserResource
    {
        return new UserResource($request->user());
    }

    public function logout(Request $request): JsonResponse
    {
        $request->user()->currentAccessToken()?->delete();

        return response()->json(['message' => 'با موفقیت خارج شدید.']);
    }
}
