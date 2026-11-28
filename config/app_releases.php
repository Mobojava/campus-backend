<?php

return [
    'disk' => env('APP_RELEASE_DISK', 'local'),
    'directory' => env('APP_RELEASE_DIRECTORY', 'apk'),
    'max_size_mb' => (int) env('APP_RELEASE_MAX_APK_MB', 150),
    'package_name' => env('APP_RELEASE_PACKAGE_NAME'),
    'aapt2_path' => env('APP_RELEASE_AAPT2_PATH', 'aapt2'),
    'apkanalyzer_path' => env('APP_RELEASE_APKANALYZER_PATH', 'apkanalyzer'),
];
