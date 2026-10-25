<?php

namespace App\Filament\Resources\GuestRequests\Pages;

use App\Filament\Resources\GuestRequests\GuestRequestResource;
use App\Filament\Support\HelpActionPage;

class ManageGuestRequests extends HelpActionPage
{
    protected static string $resource = GuestRequestResource::class;

    protected function helpContent(): array
    {
        return ['title' => 'راهنمای درخواست‌های میهمانی', 'view' => 'filament.help.guestrequests'];
    }
}
