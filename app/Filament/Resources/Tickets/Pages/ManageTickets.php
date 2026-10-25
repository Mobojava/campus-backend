<?php

namespace App\Filament\Resources\Tickets\Pages;

use App\Filament\Resources\Tickets\TicketResource;
use App\Filament\Support\HelpActionPage;
use Filament\Actions\CreateAction;

class ManageTickets extends HelpActionPage
{
    protected static string $resource = TicketResource::class;

    protected function pageActions(): array
    {
        return [CreateAction::make()];
    }

    protected function helpContent(): array
    {
        return ['title' => 'راهنمای تیکت‌ها', 'view' => 'filament.help.tickets'];
    }
}
