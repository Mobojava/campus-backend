<?php

namespace App\Filament\Resources\HallSlots\Pages;

use App\Filament\Resources\HallSlots\HallSlotResource;
use App\Filament\Support\HelpActionPage;
use App\Filament\Support\HelpActions;
use App\Models\HallSlot;
use App\Services\CreateHallSlots;
use Filament\Actions\CreateAction;
use Filament\Notifications\Notification;

class ManageHallSlots extends HelpActionPage
{
    protected static string $resource = HallSlotResource::class;

    protected function pageActions(): array
    {
        return [CreateAction::make()
            ->createAnother(false)
            ->extraModalFooterActions([HelpActions::make('راهنمای سانس‌ها', 'filament.help.hallslots', 'formHelp')])
            ->using(function (array $data): HallSlot {
                $result = app(CreateHallSlots::class)->handle($data);
                $created = CreateHallSlots::weekdayNames($result['created']);
                $duplicates = CreateHallSlots::weekdayNames($result['duplicates']);

                Notification::make()
                    ->title('ثبت سانس‌ها انجام شد')
                    ->body('روزهای ساخته‌شده: '.$created.($duplicates ? '؛ روزهای تکراری یا هم‌پوشان: '.$duplicates : ''))
                    ->success()
                    ->send();

                return HallSlot::query()->where('hall_id', $data['hall_id'])->whereIn('weekday', $result['created'])->latest('id')->firstOrFail();
            })
            ->successNotification(null)];
    }

    protected function helpContent(): array
    {
        return ['title' => 'راهنمای سانس‌ها', 'view' => 'filament.help.hallslots'];
    }
}
