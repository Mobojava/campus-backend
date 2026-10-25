<?php

namespace App\Filament\Resources\Sports\Pages;

use App\Filament\Resources\Sports\SportResource;
use App\Filament\Support\HelpActionPage;
use Filament\Actions\CreateAction;

class ManageSports extends HelpActionPage
{
    protected static string $resource = SportResource::class;

    protected function pageActions(): array
    {
        return [CreateAction::make()];
    }

    protected function helpContent(): array
    {
        return ['title' => 'راهنمای ورزش‌ها', 'view' => 'filament.help.sports'];
    }
}
