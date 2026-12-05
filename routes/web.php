<?php

use App\Http\Controllers\StudentImportDownloadController;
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

Route::middleware(['auth', 'can:users.create'])->prefix('student-import')->name('student.import.')->group(function (): void {
    Route::get('/sample', [StudentImportDownloadController::class, 'sample'])->name('sample');
    Route::get('/download/{type}/{file}', [StudentImportDownloadController::class, 'download'])
        ->middleware('signed')
        ->name('download');
});
