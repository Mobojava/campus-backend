<?php

namespace App\Filament\Resources\Dormitories;

use App\Filament\Resources\BaseResource;
use App\Filament\Resources\Dormitories\Pages\ManageDormitories;
use App\Filament\Support\HelpActions;
use App\Models\Dormitory;
use App\Support\JalaliDate;
use BackedEnum;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class DormitoryResource extends BaseResource
{
    protected static ?string $model = Dormitory::class;

    protected static string $modelLabelCode = '062E06480627062806AF06270647';

    protected static string $pluralModelLabelCode = '062E06480627062806AF06270647';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('name')
                    ->label('ظ†ط§ظ… ط®ظˆط§ط¨ع¯ط§ظ‡')
                    ->required(),
                Select::make('gender')
                    ->label('ط¬ظ†ط³غŒطھ')
                    ->options(['male' => 'ظ¾ط³ط±ط§ظ†ظ‡', 'female' => 'ط¯ط®طھط±ط§ظ†ظ‡'])
                    ->default('male')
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
                    ->label('ظ†ط§ظ… ط®ظˆط§ط¨ع¯ط§ظ‡')
                    ->searchable(),
                TextColumn::make('gender')
                    ->label('ط¬ظ†ط³غŒطھ')
                    ->formatStateUsing(fn (string $state): string => ['male' => 'ظ¾ط³ط±ط§ظ†ظ‡', 'female' => 'ط¯ط®طھط±ط§ظ†ظ‡'][$state] ?? $state)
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
                EditAction::make()->extraModalFooterActions([HelpActions::make('راهنمای خوابگاه‌ها', 'filament.help.dormitories', 'editHelp')]),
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
            'index' => ManageDormitories::route('/'),
        ];
    }
}
