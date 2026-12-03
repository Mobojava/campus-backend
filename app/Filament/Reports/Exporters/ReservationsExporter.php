<?php

namespace App\Filament\Reports\Exporters;

use App\Models\Reservation;
use App\Support\JalaliDate;
use Filament\Actions\Exports\ExportColumn;
use Filament\Actions\Exports\Exporter;
use Filament\Actions\Exports\Models\Export;

class ReservationsExporter extends Exporter
{
    protected static ?string $model = Reservation::class;

    /**
     * @return array<int, ExportColumn>
     */
    public static function getColumns(): array
    {
        return [
            ExportColumn::make('user.student_number')->label('شمارهٔ دانشجویی'),
            ExportColumn::make('slot.hall.name')->label('سالن'),
            ExportColumn::make('sport.name')->label('ورزش'),
            ExportColumn::make('reserve_date')
                ->label('تاریخ')
                ->formatStateUsing(fn ($state): ?string => $state === null ? null : JalaliDate::format($state)),
            ExportColumn::make('start_time')->label('شروع بازی'),
            ExportColumn::make('end_time')->label('پایان بازی'),
            ExportColumn::make('team_size')->label('اندازهٔ تیم'),
            ExportColumn::make('is_active')
                ->label('وضعیت')
                ->formatStateUsing(fn ($state): string => $state ? 'فعال' : 'لغوشده'),
        ];
    }

    public static function getCompletedNotificationBody(Export $export): string
    {
        return 'خروجی رزرو سالن آماده شد: '.number_format($export->successful_rows).' ردیف.';
    }
}
