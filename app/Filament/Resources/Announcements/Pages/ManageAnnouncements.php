<?php

namespace App\Filament\Resources\Announcements\Pages;

use App\Filament\Resources\Announcements\AnnouncementResource;
use App\Filament\Support\HelpActionPage;
use App\Models\Announcement;
use App\Services\AnnouncementService;
use Filament\Actions\CreateAction;

class ManageAnnouncements extends HelpActionPage
{
    protected static string $resource = AnnouncementResource::class;

    protected function pageActions(): array
    {
        return [
            CreateAction::make()
                ->label('ارسال اعلان تازه')
                ->createAnother(false)
                ->modalHeading('ارسال اعلان به دانشجویان')
                ->modalDescription('پس از تأیید، برای هر گیرنده یک اعلان درون‌برنامه‌ای ساخته می‌شود و این رکورد دیگر قابل ویرایش یا حذف نیست.')
                ->modalSubmitActionLabel('ارسال اعلان')
                ->using(fn (array $data): Announcement => app(AnnouncementService::class)->send(
                    auth()->user(),
                    $data['title'],
                    $data['body'],
                    $data['audience'],
                    $data['audience'] === 'selected' ? ($data['user_ids'] ?? []) : [],
                )),
        ];
    }

    protected function helpContent(): array
    {
        return ['title' => 'راهنمای ارسال اعلان', 'view' => 'filament.help.announcements'];
    }
}
