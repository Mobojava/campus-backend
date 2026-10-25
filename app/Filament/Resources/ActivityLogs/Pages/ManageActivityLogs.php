<?php

namespace App\Filament\Resources\ActivityLogs\Pages;

use App\Filament\Resources\ActivityLogs\ActivityLogResource;
use App\Filament\Support\HelpActionPage;

class ManageActivityLogs extends HelpActionPage
{
    protected static string $resource = ActivityLogResource::class;

    protected function helpContent(): array
    {
        return ['title' => 'راهنمای لاگ فعالیت', 'view' => 'filament.help.activitylogs'];
    }
}
