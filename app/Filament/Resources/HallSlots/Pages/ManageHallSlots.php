<?php

namespace App\Filament\Resources\HallSlots\Pages;

use App\Filament\Resources\HallSlots\HallSlotResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

class ManageHallSlots extends ManageRecords
{
    protected static string $resource = HallSlotResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
