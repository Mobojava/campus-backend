<?php

namespace App\Filament\Resources\Halls;

use App\Filament\Resources\BaseResource;
use App\Filament\Resources\Halls\Pages\ManageHalls;
use App\Filament\Support\HelpActions;
use App\Models\Hall;
use App\Support\JalaliDate;
use BackedEnum;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class HallResource extends BaseResource
{
    protected static ?string $model = Hall::class;

    protected static string $modelLabelCode = '0633062706440646';

    protected static string $pluralModelLabelCode = '0633062706440646';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('name')
                    ->label('ظ†ط§ظ… ط³ط§ظ„ظ†')
                    ->required(),
                Select::make('type')
                    ->label('ظ†ظˆط¹ ط³ط§ظ„ظ†')
                    ->options(['multi_purpose' => 'ع†ظ†ط¯ظ…ظ†ط¸ظˆط±ظ‡', 'gym' => 'ظˆط±ط²ط´غŒ'])
                    ->required(),
                Select::make('sports')
                    ->label('ط±ط´طھظ‡â€Œظ‡ط§غŒ ظˆط±ط²ط´غŒ')
                    ->relationship('sports', 'name')
                    ->multiple()
                    ->preload(),
                Textarea::make('description')
                    ->label('ط´ط±ط­')
                    ->columnSpanFull(),
                Toggle::make('is_active')
                    ->label('ظپط¹ط§ظ„')
                    ->required(),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')
                    ->label('ظ†ط§ظ… ط³ط§ظ„ظ†')
                    ->searchable(),
                TextColumn::make('type')
                    ->label('ظ†ظˆط¹ ط³ط§ظ„ظ†')
                    ->formatStateUsing(fn (string $state): string => ['multi_purpose' => 'ع†ظ†ط¯ظ…ظ†ط¸ظˆط±ظ‡', 'gym' => 'ظˆط±ط²ط´غŒ'][$state] ?? $state)
                    ->badge(),
                IconColumn::make('is_active')
                    ->label('ظˆط¶ط¹غŒطھ')
                    ->boolean(),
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
                EditAction::make()->extraModalFooterActions([HelpActions::make('راهنمای سالن‌ها', 'filament.help.halls', 'editHelp')]),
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
            'index' => ManageHalls::route('/'),
        ];
    }
}
