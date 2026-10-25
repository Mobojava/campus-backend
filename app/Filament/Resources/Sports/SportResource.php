<?php

namespace App\Filament\Resources\Sports;

use App\Filament\Resources\BaseResource;
use App\Filament\Resources\Sports\Pages\ManageSports;
use App\Filament\Support\HelpActions;
use App\Models\Sport;
use App\Support\JalaliDate;
use BackedEnum;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class SportResource extends BaseResource
{
    protected static ?string $model = Sport::class;

    protected static string $modelLabelCode = '0648063106320634';

    protected static string $pluralModelLabelCode = '06480631063206340020200C06470627';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('name')
                    ->label('ظ†ط§ظ… ط±ط´طھظ‡ظ” ظˆط±ط²ط´غŒ')
                    ->required(),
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
                    ->label('ظ†ط§ظ… ط±ط´طھظ‡ظ” ظˆط±ط²ط´غŒ')
                    ->searchable(),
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
                EditAction::make()->extraModalFooterActions([HelpActions::make('راهنمای ورزش‌ها', 'filament.help.sports', 'editHelp')]),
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
            'index' => ManageSports::route('/'),
        ];
    }
}
