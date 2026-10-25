<?php

namespace App\Filament\Resources\Halls\Pages;

use App\Filament\Resources\Halls\HallResource;
use App\Filament\Support\HelpActionPage;
use Filament\Actions\CreateAction;

class ManageHalls extends HelpActionPage
{
    protected static string $resource = HallResource::class;

    protected function pageActions(): array
    {
        return [CreateAction::make()];
    }

    protected function helpContent(): array
    {
        return ['title' => 'راهنمای سالن‌ها', 'view' => 'filament.help.halls'];
    }
}
