<?php

namespace App\Filament\Resources\Dormitories\Pages;

use App\Filament\Resources\Dormitories\DormitoryResource;
use App\Filament\Support\HelpActionPage;
use App\Filament\Widgets\DormitoryAvailabilityWidget;
use Filament\Actions\CreateAction;

class ManageDormitories extends HelpActionPage
{
    protected static string $resource = DormitoryResource::class;

    protected function pageActions(): array
    {
        return [CreateAction::make()];
    }

    /**
     * @return array<class-string>
     */
    protected function getFooterWidgets(): array
    {
        return [DormitoryAvailabilityWidget::class];
    }

    protected function helpContent(): array
    {
        return ['title' => 'راهنمای خوابگاه‌ها', 'view' => 'filament.help.dormitories'];
    }
}
