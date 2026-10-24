<?php

namespace App\Filament\Resources\Dormitories\Pages;

use App\Filament\Resources\Dormitories\DormitoryResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

class ManageDormitories extends ManageRecords
{
    protected static string $resource = DormitoryResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
