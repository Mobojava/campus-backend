<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Dedoc\Scramble\Attributes\Group;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

#[Group(
    name: 'کپچای ثبت‌نام و ورود محلی',
    description: 'این endpoint فقط برای ثبت‌نام و ورود محلی مستند شده است. در ورود با WebView ساماد از کپچا یا گذرواژهٔ محلی استفاده نمی‌شود.',
    weight: 3,
)]
class CaptchaController extends Controller
{
    /** دریافت تصویر کپچا و کلید لازم برای ثبت‌نام و ورود. */
    public function __invoke(): JsonResponse
    {
        $answer = strtoupper(Str::random(5));
        $key = Str::random(48);
        Cache::put('captcha:'.$key, $answer, now()->addMinutes(3));

        $image = imagecreatetruecolor(180, 60);
        $background = imagecolorallocate($image, 245, 248, 252);
        $ink = imagecolorallocate($image, 20, 50, 90);
        imagefilledrectangle($image, 0, 0, 180, 60, $background);

        for ($line = 0; $line < 7; $line++) {
            $noise = imagecolorallocate($image, random_int(100, 210), random_int(100, 210), random_int(100, 210));
            imageline($image, random_int(0, 180), random_int(0, 60), random_int(0, 180), random_int(0, 60), $noise);
        }

        imagestring($image, 5, 48, 21, $answer, $ink);
        $scaled = imagescale($image, 540, 180, IMG_BICUBIC);
        if ($scaled !== false) {
            imagedestroy($image);
            $image = $scaled;
        }
        ob_start();
        imagepng($image);
        $png = ob_get_clean();
        imagedestroy($image);

        return response()->json([
            'key' => $key,
            'image' => 'data:image/png;base64,'.base64_encode($png),
            'expires_in' => 180,
        ]);
    }
}
