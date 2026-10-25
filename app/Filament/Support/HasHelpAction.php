<?php

namespace App\Filament\Support;

use Filament\Actions\Action;

trait HasHelpAction
{
    /** @return array{title: string, view: string} */
    abstract protected function helpContent(): array;

    protected function helpAction(): Action
    {
        $help = $this->helpContent();

        return HelpActions::make($help['title'], $help['view']);
    }
}
