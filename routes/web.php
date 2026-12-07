<?php

use App\Http\Controllers\StudentImportDownloadController;
use App\Models\AppRelease;
use App\Models\Dormitory;
use App\Models\Hall;
use App\Models\Sport;
use App\Support\JalaliDate;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    $latestRelease = AppRelease::latestActive();

    return view('welcome', [
        'latestRelease' => $latestRelease,
        'releaseDate' => JalaliDate::format($latestRelease?->created_at, 'Y/m/d'),
        'hallCount' => Hall::query()->where('is_active', true)->count(),
        'sportCount' => Sport::query()->where('is_active', true)->count(),
        'dormitoryCount' => Dormitory::query()->count(),
        'jalaliYear' => JalaliDate::format(now(), 'Y'),
    ]);
})->name('landing');

Route::get('/download/latest', function () {
    $release = AppRelease::latestActive();

    abort_if($release === null, 404, 'نسخهٔ فعالی برای دانلود وجود ندارد.');

    return redirect()->route('api.app.download', ['version_code' => $release->version_code]);
})->middleware('throttle:app-download')->name('app.download.latest');

Route::middleware(['auth', 'can:users.create'])->prefix('student-import')->name('student.import.')->group(function (): void {
    Route::get('/sample', [StudentImportDownloadController::class, 'sample'])->name('sample');
    Route::get('/download/{type}/{file}', [StudentImportDownloadController::class, 'download'])
        ->middleware('signed')
        ->name('download');
});
