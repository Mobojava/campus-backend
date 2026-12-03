<?php

namespace App\Filament\Resources\Teams\Pages;

use App\Filament\Resources\Teams\TeamResource;
use App\Filament\Support\HelpActionPage;

class ManageTeams extends HelpActionPage
{
    protected static string $resource = TeamResource::class;

    protected function helpContent(): array
    {
        return ['title' => 'راهنمای تیم‌ها', 'view' => 'filament.help.teams'];
    }
}
