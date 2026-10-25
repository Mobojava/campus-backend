<?php

namespace App\Filament\Resources\Categories;

use App\Filament\Resources\BaseResource;
use App\Filament\Resources\Categories\Pages\ManageCategories;
use App\Filament\Support\HelpActions;
use App\Models\Category;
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

class CategoryResource extends BaseResource
{
    protected static ?string $model = Category::class;

    protected static string $modelLabelCode = '062F0633062A06470020200C06280646062F06CC';

    protected static string $pluralModelLabelCode = '062F0633062A06470020200C06280646062F06CC';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('parent_id')
                    ->label('ط¯ط³طھظ‡ظ” ظ…ط§ط¯ط±')
                    ->relationship('parent', 'name'),
                TextInput::make('name')
                    ->label('ظ†ط§ظ… ط¯ط³طھظ‡')
                    ->required(),
                TextInput::make('sort_order')
                    ->label('طھط±طھغŒط¨ ظ†ظ…ط§غŒط´')
                    ->required()
                    ->numeric()
                    ->default(0),
                Toggle::make('is_active')
                    ->label('ظپط¹ط§ظ„')
                    ->required(),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('parent.name')
                    ->label('ط¯ط³طھظ‡ظ” ظ…ط§ط¯ط±')
                    ->searchable(),
                TextColumn::make('name')
                    ->label('ظ†ط§ظ… ط¯ط³طھظ‡')
                    ->searchable(),
                TextColumn::make('sort_order')
                    ->label('طھط±طھغŒط¨ ظ†ظ…ط§غŒط´')
                    ->numeric()
                    ->sortable(),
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
                EditAction::make()->extraModalFooterActions([HelpActions::make('راهنمای دسته‌بندی‌ها', 'filament.help.categories', 'editHelp')]),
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
            'index' => ManageCategories::route('/'),
        ];
    }
}
