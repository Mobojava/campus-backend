<?php

use App\Models\AppRelease;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

Route::get('/download/latest', function () {
    $release = AppRelease::latestActive();

    abort_if($release === null, 404, 'نسخهٔ فعالی برای دانلود وجود ندارد.');

    return redirect()->route('api.app.download', ['version_code' => $release->version_code]);
})->middleware('throttle:app-download')->name('app.download.latest');
