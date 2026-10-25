<?php

namespace App\Filament\Resources\Users\Pages;

use App\Filament\Resources\Users\UserResource;
use App\Filament\Support\HelpActionPage;
use Filament\Actions\CreateAction;

class ManageUsers extends HelpActionPage
{
    protected static string $resource = UserResource::class;

    protected function pageActions(): array
    {
        return [CreateAction::make()];
    }

    protected function helpContent(): array
    {
        return ['title' => 'راهنمای کاربران', 'view' => 'filament.help.users'];
    }
}
