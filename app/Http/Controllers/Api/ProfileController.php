<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\UpdatePasswordRequest;
use App\Http\Requests\Api\UpdateProfileRequest;
use App\Http\Resources\Api\ProfileResource;
use App\Services\ActivityLogger;
use Dedoc\Scramble\Attributes\Group;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

#[Group(
    name: 'پروفایل کاربر',
    description: 'نمایش کامل اطلاعات کاربر واردشده و ویرایش فیلدهای مجاز پروفایل. این مسیرها با توکن Bearer و حساب فعال در دسترس‌اند.',
    weight: 3,
)]
class ProfileController extends Controller
{
    /** نمایش کامل اطلاعات کاربر واردشده. */
    public function show(Request $request): ProfileResource
    {
        return new ProfileResource($request->user());
    }

    /** ویرایش نام، نام خانوادگی، شمارهٔ تلفن و جنسیت کاربر واردشده. */
    public function update(UpdateProfileRequest $request, ActivityLogger $activityLogger): JsonResponse
    {
        $user = $request->user();
        $attributes = $request->safe()->only(['first_name', 'last_name', 'phone', 'gender']);

        if ($attributes !== []) {
            $user->fill($attributes)->save();
            $activityLogger->log('profile.updated', $user, ['fields' => array_keys($attributes)]);
        }

        return response()->json([
            'message' => 'اطلاعات پروفایل با موفقیت به‌روزرسانی شد.',
            'data' => new ProfileResource($user->refresh()),
        ]);
    }

    /** تغییر گذرواژهٔ ورود محلی؛ برای کاربر سامادی که گذرواژه ندارد، گذرواژه تعیین می‌شود. */
    public function updatePassword(UpdatePasswordRequest $request, ActivityLogger $activityLogger): JsonResponse
    {
        $user = $request->user();

        if ($user->password !== null && ! Hash::check($request->string('current_password')->toString(), $user->password)) {
            throw ValidationException::withMessages([
                'current_password' => ['رمز عبور فعلی نادرست است.'],
            ]);
        }

        $user->password = $request->string('password')->toString();
        $user->save();

        $activityLogger->log('profile.password_changed', $user);

        return response()->json(['message' => 'گذرواژه با موفقیت تغییر کرد.']);
    }
}
