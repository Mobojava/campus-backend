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
    protected static ?string $model = Setting::class;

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
                    ->visible(fn (?Setting $record): bool => $record?->key !== 'reservation_reserver_visibility')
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
                    ->label('ط²ظ…ط§ظ† ط«ط¨طھ')
                    ->formatStateUsing(fn ($state): ?string => JalaliDate::format($state))
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('updated_at')
                    ->label('ط²ظ…ط§ظ† ظˆغŒط±ط§غŒط´')
                    ->formatStateUsing(fn ($state): ?string => JalaliDate::format($state))
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                //
            ])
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
        ]);
    }

    private static function settingLabel(string $key): string
    {
        return [
            'guest_default_nights' => 'شمار شب‌های پیش‌فرض میهمان',
            'reservation_window_days' => 'بازهٔ رزرو سالن به روز',
            'reservation_max_active_per_user' => 'سقف رزرو فعال هر کاربر',
            'reservation_reserver_visibility' => 'نمایش اطلاعات رزروکننده',
        ][$key] ?? 'تنظیم سفارشی';
    }

    private static function settingKey(?string $label): ?string
    {
        if ($label === null) {
            return null;
        }

        return array_flip([
            'guest_default_nights' => 'شمار شب‌های پیش‌فرض میهمان',
            'reservation_window_days' => 'بازهٔ رزرو سالن به روز',
            'reservation_max_active_per_user' => 'سقف رزرو فعال هر کاربر',
            'reservation_reserver_visibility' => 'نمایش اطلاعات رزروکننده',
        ])[$label] ?? $label;
    }
}
