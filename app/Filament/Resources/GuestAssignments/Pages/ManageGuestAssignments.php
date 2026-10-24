<?php

namespace App\Filament\Resources\GuestAssignments\Pages;

use App\Filament\Resources\GuestAssignments\GuestAssignmentResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

class ManageGuestAssignments extends ManageRecords
{
    protected static string $resource = GuestAssignmentResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
