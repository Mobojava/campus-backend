<?php

namespace App\Filament\Resources\AppReleases\Pages;

use App\Filament\Resources\AppReleases\AppReleaseResource;
use App\Filament\Support\HelpActionPage;
use App\Models\AppRelease;
use App\Services\AppReleaseService;
use Filament\Actions\CreateAction;

class ManageAppReleases extends HelpActionPage
{
    protected static string $resource = AppReleaseResource::class;

    protected function pageActions(): array
    {
        return [
            CreateAction::make()
                ->label('بارگذاری نسخهٔ تازه')
                ->modalHeading('بارگذاری فایل APK تازه')
                ->modalSubmitActionLabel('بارگذاری و انتشار')
                ->using(function (array $data): AppRelease {
                    $service = app(AppReleaseService::class);
                    $path = $service->resolveStoredPath($data['apk'] ?? null);

                    unset($data['apk']);

                    return $service->create($data, $path, auth()->id());
                }),
        ];
    }

    protected function helpContent(): array
    {
        return ['title' => 'راهنمای نسخه‌های اپ', 'view' => 'filament.help.app-releases'];
    }
}
