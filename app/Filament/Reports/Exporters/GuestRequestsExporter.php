<?php

namespace App\Filament\Reports\Exporters;

use App\Models\GuestRequest;
use App\Support\JalaliDate;
use App\Support\Reports\Masker;
use Filament\Actions\Exports\ExportColumn;
use Filament\Actions\Exports\Exporter;
use Filament\Actions\Exports\Models\Export;

class GuestRequestsExporter extends Exporter
{
    protected static ?string $model = GuestRequest::class;

    /**
     * @return array<int, ExportColumn>
     */
    public static function getColumns(): array
    {
        return [
            ExportColumn::make('guest_first_name')->label('نام میهمان'),
            ExportColumn::make('guest_last_name')->label('نام خانوادگی میهمان'),
            ExportColumn::make('host_student_number')->label('شمارهٔ میزبان'),
            ExportColumn::make('guest_university')->label('دانشگاه'),
            ExportColumn::make('guest_national_id')
                ->label('کد ملی (پوشانده‌شده)')
                ->formatStateUsing(fn (?string $state): string => Masker::nationalId($state)),
            ExportColumn::make('guest_phone')
                ->label('شمارهٔ همراه (پوشانده‌شده)')
                ->formatStateUsing(fn (?string $state): string => Masker::phone($state)),
            ExportColumn::make('nights')->label('شب'),
            ExportColumn::make('arrival_date')
                ->label('تاریخ ورود')
                ->formatStateUsing(fn ($state): ?string => $state === null ? null : JalaliDate::format($state)),
            ExportColumn::make('assignment.dormitory.name')->label('خوابگاه'),
            ExportColumn::make('status')
                ->label('وضعیت')
                ->formatStateUsing(fn (string $state): string => [
                    'pending' => 'در انتظار بررسی',
                    'assigned' => 'تخصیص‌یافته',
                    'approved' => 'تأییدشده',
                    'rejected' => 'ردشده',
                ][$state] ?? $state),
        ];
    }

    public static function getCompletedNotificationBody(Export $export): string
    {
        return 'خروجی درخواست‌های میهمان آماده شد: '.number_format($export->successful_rows).' ردیف.';
    }
}
