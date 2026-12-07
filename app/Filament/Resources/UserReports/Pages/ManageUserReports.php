<?php

namespace App\Filament\Resources\UserReports\Pages;

use App\Filament\Resources\UserReports\UserReportResource;
use App\Filament\Support\HelpActionPage;
use App\Models\UserReport;
use App\Services\ActivityLogger;
use Filament\Actions\CreateAction;

class ManageUserReports extends HelpActionPage
{
    protected static string $resource = UserReportResource::class;

    protected function pageActions(): array
    {
        return [
            CreateAction::make()
                ->label('ثبت گزارش تازه')
                ->modalHeading('ثبت گزارش تخلف کاربر')
                ->modalSubmitActionLabel('ثبت گزارش')
                ->using(function (array $data): UserReport {
                    $report = UserReport::create([
                        ...$data,
                        'reporter_id' => auth()->id(),
                        'status' => 'pending',
                    ]);

                    app(ActivityLogger::class)->log('user_report.created', $report, [
                        'category' => $report->category,
                        'location' => $report->location,
                    ]);

                    return $report;
                }),
        ];
    }

    protected function helpContent(): array
    {
        return ['title' => 'راهنمای گزارش‌های تخلف', 'view' => 'filament.help.user-reports'];
    }
}
