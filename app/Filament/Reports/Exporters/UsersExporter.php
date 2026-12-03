<?php

namespace App\Filament\Reports\Exporters;

use App\Models\User;
use App\Support\JalaliDate;
use App\Support\Reports\Masker;
use Filament\Actions\Exports\ExportColumn;
use Filament\Actions\Exports\Exporter;
use Filament\Actions\Exports\Models\Export;

class UsersExporter extends Exporter
{
    protected static ?string $model = User::class;

    /**
     * @return array<int, ExportColumn>
     */
    public static function getColumns(): array
    {
        return [
            ExportColumn::make('student_number')->label('شمارهٔ دانشجویی'),
            ExportColumn::make('first_name')->label('نام'),
            ExportColumn::make('last_name')->label('نام خانوادگی'),
            ExportColumn::make('national_id')
                ->label('کد ملی (پوشانده‌شده)')
                ->formatStateUsing(fn (?string $state): string => Masker::nationalId($state)),
            ExportColumn::make('phone')
                ->label('شمارهٔ همراه (پوشانده‌شده)')
                ->formatStateUsing(fn (?string $state): string => Masker::phone($state)),
            ExportColumn::make('status')
                ->label('وضعیت')
                ->formatStateUsing(fn (string $state): string => [
                    'pending' => 'در انتظار تأیید',
                    'active' => 'فعال',
                    'rejected' => 'ردشده',
                    'disabled' => 'غیرفعال',
                ][$state] ?? $state),
            ExportColumn::make('created_at')
                ->label('زمان ثبت‌نام')
                ->formatStateUsing(fn ($state): ?string => $state === null ? null : JalaliDate::format($state, 'Y/m/d H:i')),
            ExportColumn::make('approved_at')
                ->label('زمان تأیید')
                ->formatStateUsing(fn ($state): ?string => $state === null ? null : JalaliDate::format($state, 'Y/m/d H:i')),
        ];
    }

    public static function getCompletedNotificationBody(Export $export): string
    {
        return 'خروجی کاربران آماده شد: '.number_format($export->successful_rows).' ردیف.';
    }
}
