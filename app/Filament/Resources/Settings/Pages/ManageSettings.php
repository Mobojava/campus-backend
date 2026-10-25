<?php

namespace App\Filament\Resources\Settings\Pages;

use App\Filament\Resources\Settings\SettingResource;
use App\Filament\Support\HelpActionPage;
use Filament\Actions\CreateAction;

class ManageSettings extends HelpActionPage
{
    protected static string $resource = SettingResource::class;

    protected function pageActions(): array
    {
        return [CreateAction::make()];
    }

    protected function helpContent(): array
    {
        return ['title' => 'راهنمای تنظیمات', 'view' => 'filament.help.settings'];
    }
}
