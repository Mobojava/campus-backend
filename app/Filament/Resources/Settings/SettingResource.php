<?php

namespace App\Filament\Resources\Settings;

use App\Filament\Resources\BaseResource;
use App\Filament\Resources\Settings\Pages\ManageSettings;
use App\Filament\Support\HelpActions;
use App\Models\Setting;
use App\Support\JalaliDate;
use BackedEnum;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class SettingResource extends BaseResource
{
    private const SPECIAL_KEYS = [
        'reservation_reserver_visibility',
        'initial_password_mode',
        'initial_password_ttl_days',
        'registration_open',
        'notification_retention_days',
        'guest_request_window_days',
        'guest_request_max_nights',
        'guest_requests_per_week_limit',
    ];

    protected static ?string $model = Setting::class;

    protected static ?string $permissionPrefix = 'settings';

    protected static string $modelLabelCode = '062A0646063806CC0645';

    protected static string $pluralModelLabelCode = '062A0646063806CC0645';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('key')
                    ->label('عنوان تنظیم')
                    ->formatStateUsing(fn (?string $state): ?string => $state ? self::settingLabel($state) : null)
                    ->dehydrateStateUsing(fn (?string $state): ?string => self::settingKey($state))
                    ->disabled(fn (string $operation): bool => $operation === 'edit')
                    ->rules(['not_in:app_latest_version,app_min_version,app_download_url'])
                    ->required(),
                Textarea::make('value')
                    ->label('مقدار تنظیم')
                    ->visible(fn (?Setting $record): bool => ! in_array($record?->key, self::SPECIAL_KEYS, true))
                    ->columnSpanFull(),
                Select::make('value')
                    ->label('مقدار نمایش نام رزروکننده')
                    ->options([
                        'masked' => 'نام کوتاه',
                        'full' => 'نام کامل',
                        'none' => 'پنهان',
                    ])
                    ->required()
                    ->visible(fn (?Setting $record): bool => $record?->key === 'reservation_reserver_visibility'),
                Select::make('value')
                    ->label('حالت رمز اولیه')
                    ->options([
                        'national_id' => 'کد ملی دانشجو (ناامن)',
                        'random' => 'رمز تصادفی هشت‌رقمی',
                    ])
                    ->required()
                    ->visible(fn (?Setting $record): bool => $record?->key === 'initial_password_mode')
                    ->helperText('حالت کد ملی فقط برای شروع سریع است؛ کد ملی اطلاعات محرمانه نیست و حدس‌زدنی است.'),
                TextInput::make('value')
                    ->label('مهلت رمز اولیه (روز)')
                    ->numeric()
                    ->minValue(0)
                    ->required()
                    ->visible(fn (?Setting $record): bool => $record?->key === 'initial_password_ttl_days')
                    ->helperText('عدد صفر یعنی رمز اولیه هرگز منقضی نمی‌شود.'),
                Select::make('value')
                    ->label('ثبت‌نام آزاد')
                    ->options(['0' => 'بسته (فقط ادمین حساب می‌سازد)', '1' => 'باز'])
                    ->required()
                    ->visible(fn (?Setting $record): bool => $record?->key === 'registration_open')
                    ->helperText('با بسته بودن، درخواست ثبت‌نام از برنامهٔ دانشجو رد می‌شود.'),
                TextInput::make('value')
                    ->label('نگهداری اعلان (روز)')
                    ->numeric()
                    ->minValue(0)
                    ->required()
                    ->visible(fn (?Setting $record): bool => $record?->key === 'notification_retention_days')
                    ->helperText('همهٔ اعلان‌ها (خوانده یا ناخوانده) پس از گذشت این مدت به‌صورت زمان‌بندی‌شده حذف می‌شوند. صفر یعنی حذف خودکار خاموش است.'),
                TextInput::make('value')
                    ->label('بازهٔ درخواست میهمان (روز)')
                    ->numeric()
                    ->minValue(1)
                    ->required()
                    ->visible(fn (?Setting $record): bool => $record?->key === 'guest_request_window_days')
                    ->helperText('تعداد روزهای قابل انتخاب برای تاریخ ورود میهمان؛ امروز هم جزو بازه است.'),
                TextInput::make('value')
                    ->label('حداکثر شب هر درخواست میهمان')
                    ->numeric()
                    ->minValue(1)
                    ->required()
                    ->visible(fn (?Setting $record): bool => $record?->key === 'guest_request_max_nights')
                    ->helperText('بیشترین تعداد شب مجاز در هر درخواست؛ مقدار پیش‌فرض ۱ است.'),
                TextInput::make('value')
                    ->label('سقف درخواست میهمان در ۷ روز')
                    ->numeric()
                    ->minValue(0)
                    ->visible(fn (?Setting $record): bool => $record?->key === 'guest_requests_per_week_limit')
                    ->helperText('حداکثر درخواست فعال هر میزبان در ۷ روز گذشته؛ خالی یعنی بدون محدودیت.'),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('key')
                    ->label('عنوان تنظیم')
                    ->formatStateUsing(fn (string $state): string => self::settingLabel($state))
                    ->searchable(),
                TextColumn::make('created_at')
                    ->label('زمان ثبت')
                    ->formatStateUsing(fn ($state): ?string => JalaliDate::format($state))
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('updated_at')
                    ->label('زمان ویرایش')
                    ->formatStateUsing(fn ($state): ?string => JalaliDate::format($state))
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([])
            ->recordActions([
                EditAction::make()->extraModalFooterActions([HelpActions::make('راهنمای تنظیمات', 'filament.help.settings', 'editHelp')]),
                DeleteAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageSettings::route('/'),
        ];
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->whereNotIn('key', [
            'app_latest_version',
            'app_min_version',
            'app_download_url',
            'student_import_patterns',
        ]);
    }

    private static function settingLabel(string $key): string
    {
        return [
            'guest_default_nights' => 'شمار شب‌های پیش‌فرض میهمان',
            'guest_request_window_days' => 'بازهٔ درخواست میهمان (روز)',
            'guest_request_max_nights' => 'حداکثر شب هر درخواست میهمان',
            'guest_requests_per_week_limit' => 'سقف درخواست میهمان در ۷ روز',
            'reservation_window_days' => 'بازهٔ رزرو سالن به روز',
            'reservation_max_active_per_user' => 'سقف رزرو فعال هر کاربر',
            'reservation_reserver_visibility' => 'نمایش اطلاعات رزروکننده',
            'reservation_game_duration_minutes' => 'مدت هر بازی (دقیقه)',
            'initial_password_mode' => 'حالت رمز اولیهٔ دانشجو',
            'initial_password_ttl_days' => 'مهلت اعتبار رمز اولیه (روز)',
            'registration_open' => 'ثبت‌نام آزاد دانشجو',
            'notification_retention_days' => 'نگهداری اعلان‌ها (روز)',
        ][$key] ?? 'تنظیم سفارشی';
    }

    private static function settingKey(?string $label): ?string
    {
        if ($label === null) {
            return null;
        }

        return array_flip([
            'guest_default_nights' => 'شمار شب‌های پیش‌فرض میهمان',
            'guest_request_window_days' => 'بازهٔ درخواست میهمان (روز)',
            'guest_request_max_nights' => 'حداکثر شب هر درخواست میهمان',
            'guest_requests_per_week_limit' => 'سقف درخواست میهمان در ۷ روز',
            'reservation_window_days' => 'بازهٔ رزرو سالن به روز',
            'reservation_max_active_per_user' => 'سقف رزرو فعال هر کاربر',
            'reservation_reserver_visibility' => 'نمایش اطلاعات رزروکننده',
            'reservation_game_duration_minutes' => 'مدت هر بازی (دقیقه)',
            'initial_password_mode' => 'حالت رمز اولیهٔ دانشجو',
            'initial_password_ttl_days' => 'مهلت اعتبار رمز اولیه (روز)',
            'registration_open' => 'ثبت‌نام آزاد دانشجو',
            'notification_retention_days' => 'نگهداری اعلان‌ها (روز)',
        ])[$label] ?? $label;
    }
}
