<?php

namespace App\Filament\Resources\Categories\Pages;

use App\Filament\Resources\Categories\CategoryResource;
use App\Filament\Support\HelpActionPage;
use Filament\Actions\CreateAction;

class ManageCategories extends HelpActionPage
{
    protected static string $resource = CategoryResource::class;

    protected function pageActions(): array
    {
        return [CreateAction::make()];
    }

    protected function helpContent(): array
    {
        return ['title' => 'راهنمای دسته‌بندی‌ها', 'view' => 'filament.help.categories'];
    }
}
