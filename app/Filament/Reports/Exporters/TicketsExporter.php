<?php

namespace App\Filament\Reports\Exporters;

use App\Models\Ticket;
use App\Support\JalaliDate;
use Filament\Actions\Exports\ExportColumn;
use Filament\Actions\Exports\Exporter;
use Filament\Actions\Exports\Models\Export;

class TicketsExporter extends Exporter
{
    protected static ?string $model = Ticket::class;

    /**
     * @return array<int, ExportColumn>
     */
    public static function getColumns(): array
    {
        return [
            ExportColumn::make('user.student_number')->label('شمارهٔ دانشجویی'),
            ExportColumn::make('category.parent.name')->label('دستهٔ اصلی'),
            ExportColumn::make('category.name')->label('دسته‌بندی'),
            ExportColumn::make('type')
                ->label('گونه')
                ->formatStateUsing(fn (string $state): string => [
                    'problem' => 'گزارش مشکل',
                    'criticism' => 'انتقاد',
                    'suggestion' => 'پیشنهاد',
                    'comment' => 'نظر',
                ][$state] ?? $state),
            ExportColumn::make('status')
                ->label('وضعیت')
                ->formatStateUsing(fn (string $state): string => [
                    'open' => 'باز',
                    'answered' => 'پاسخ‌داده‌شده',
                    'closed' => 'بسته',
                ][$state] ?? $state),
            ExportColumn::make('created_at')
                ->label('زمان ثبت')
                ->formatStateUsing(fn ($state): ?string => $state === null ? null : JalaliDate::format($state)),
        ];
    }

    public static function getCompletedNotificationBody(Export $export): string
    {
        return 'خروجی تیکت‌ها آماده شد: '.number_format($export->successful_rows).' ردیف.';
    }
}
