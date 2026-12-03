<?php

namespace App\Filament\Resources\Tournaments\Pages;

use App\Filament\Resources\Tournaments\TournamentResource;
use App\Filament\Support\HelpActionPage;
use Filament\Actions\CreateAction;

class ManageTournaments extends HelpActionPage
{
    protected static string $resource = TournamentResource::class;

    protected function pageActions(): array
    {
        return [CreateAction::make()];
    }

    protected function helpContent(): array
    {
        return ['title' => 'راهنمای مسابقات', 'view' => 'filament.help.tournaments'];
    }
}
