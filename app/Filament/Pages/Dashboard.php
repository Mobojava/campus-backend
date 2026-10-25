<?php

namespace App\Filament\Pages;

use App\Filament\Support\HasHelpAction;
use Filament\Pages\Dashboard as FilamentDashboard;

class Dashboard extends FilamentDashboard
{
    use HasHelpAction;

    /** @return array{title: string, view: string} */
    protected function helpContent(): array
    {
        return ['title' => 'راهنمای داشبورد', 'view' => 'filament.help.dashboard'];
    }

    protected function getHeaderActions(): array
    {
        return [$this->helpAction()];
    }
}
