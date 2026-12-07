<?php

use App\Services\StudentImport\StudentImportService;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::command('tournaments:remind-registration-closing')->hourly();
Schedule::command('model:prune')->hourly();
Schedule::call(fn () => app(StudentImportService::class)->cleanupExpiredFiles())->daily();
