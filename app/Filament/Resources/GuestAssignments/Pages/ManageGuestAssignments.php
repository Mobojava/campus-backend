<?php

namespace App\Filament\Resources\GuestAssignments\Pages;

use App\Filament\Resources\GuestAssignments\GuestAssignmentResource;
use App\Filament\Support\HelpActionPage;

class ManageGuestAssignments extends HelpActionPage
{
    protected static string $resource = GuestAssignmentResource::class;

    protected function helpContent(): array
    {
        return ['title' => 'راهنمای تخصیص خوابگاه', 'view' => 'filament.help.guestassignments'];
    }
}
