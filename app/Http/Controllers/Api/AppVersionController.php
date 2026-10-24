<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use Illuminate\Http\JsonResponse;

class AppVersionController extends Controller
{
    public function __invoke(): JsonResponse
    {
        $settings = Setting::whereIn('key', ['app_min_version', 'app_download_url'])->pluck('value', 'key');

        return response()->json([
            'data' => [
                'app_min_version' => $settings->get('app_min_version', '1.0.0'),
                'app_download_url' => $settings->get('app_download_url', ''),
            ],
        ]);
    }
}
