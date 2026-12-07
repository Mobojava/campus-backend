<?php

namespace App\Filament\Support;

use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

abstract class HelpActionPage extends ManageRecords
{
    use HasHelpAction;

    /** @return array{title: string, view: string} */
    abstract protected function helpContent(): array;

    protected function getHeaderActions(): array
    {
        $help = $this->helpContent();
        $actions = $this->pageActions();

        foreach ($actions as $action) {
            if ($action instanceof CreateAction) {
                $resource = static::getResource();

                $action
                    ->authorize(fn (): bool => $resource::canCreate())
                    ->createAnother(false)
                    ->extraModalFooterActions([
                        HelpActions::make($help['title'], $help['view'], 'formHelp'),
                    ]);
            }
        }

        return [...$actions, $this->helpAction()];
    }

    /** @return array<Action> */
    protected function pageActions(): array
    {
        return [];
    }
}
