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
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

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
                    ->label('ط¹ظ†ظˆط§ظ† طھظ†ط¸غŒظ…')
                    ->formatStateUsing(fn (?string $state): ?string => $state ? self::settingLabel($state) : null)
                    ->dehydrateStateUsing(fn (?string $state): ?string => self::settingKey($state))
                    ->disabled(fn (string $operation): bool => $operation === 'edit')
                    ->required(),
                Textarea::make('value')
                    ->label('ظ…ظ‚ط¯ط§ط± طھظ†ط¸غŒظ…')
                    ->columnSpanFull(),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('key')
                    ->label('ط¹ظ†ظˆط§ظ† طھظ†ط¸غŒظ…')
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

    private static function settingLabel(string $key): string
    {
        return [
            'guest_default_nights' => 'ط´ظ…ط§ط± ط´ط¨â€Œظ‡ط§غŒ ظ¾غŒط´â€Œظپط±ط¶ ظ…ظ‡ظ…ط§ظ†',
            'app_min_version' => 'ع©ظ…طھط±غŒظ† ظ†ط³ط®ظ‡ظ” ط¨ط±ظ†ط§ظ…ظ‡',
            'app_download_url' => 'ظ†ط´ط§ظ†غŒ ط¯ط±غŒط§ظپطھ ط¨ط±ظ†ط§ظ…ظ‡',
        ][$key] ?? 'طھظ†ط¸غŒظ… ط³ظپط§ط±ط´غŒ';
    }

    private static function settingKey(?string $label): ?string
    {
        if ($label === null) {
            return null;
        }

        return array_flip([
            'guest_default_nights' => 'ط´ظ…ط§ط± ط´ط¨â€Œظ‡ط§غŒ ظ¾غŒط´â€Œظپط±ط¶ ظ…ظ‡ظ…ط§ظ†',
            'app_min_version' => 'ع©ظ…طھط±غŒظ† ظ†ط³ط®ظ‡ظ” ط¨ط±ظ†ط§ظ…ظ‡',
            'app_download_url' => 'ظ†ط´ط§ظ†غŒ ط¯ط±غŒط§ظپطھ ط¨ط±ظ†ط§ظ…ظ‡',
        ])[$label] ?? $label;
    }
}
