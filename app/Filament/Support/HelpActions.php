<?php

namespace App\Filament\Support;

use Filament\Actions\Action;
use Filament\Support\Icons\Heroicon;

class HelpActions
{
    public static function make(string $title, string $view, string $name = 'help'): Action
    {
        return Action::make($name)
            ->label('راهنما')
            ->icon(Heroicon::OutlinedQuestionMarkCircle)
            ->color('gray')
            ->modalHeading($title)
            ->modalContent(fn () => view($view))
            ->modalSubmitAction(false)
            ->modalCancelActionLabel('بستن')
            ->modalWidth('lg');
    }
}
