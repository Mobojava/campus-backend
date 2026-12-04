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

    protected static ?string $permissionPrefix = 'categories';

    protected static string $modelLabelCode = '062F0633062A06470020200C06280646062F06CC';

    protected static string $pluralModelLabelCode = '062F0633062A06470020200C06280646062F06CC';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('parent_id')
                    ->label('دستهٔ مادر')
                    ->relationship('parent', 'name'),
                TextInput::make('name')
                    ->label('نام دسته')
                    ->required(),
                TextInput::make('sort_order')
                    ->label('ترتیب نمایش')
                    ->required()
                    ->numeric()
                    ->default(0),
                Toggle::make('is_active')
                    ->label('فعال')
                    ->required(),
                Toggle::make('requires_samad')
                    ->label('فقط با ورود سماد')
                    ->helperText('دسته‌های فرزند این محدودیت را به ارث می‌برند؛ کاربران ورود مستقیم این دسته را نمی‌بینند و نمی‌توانند در آن تیکت ثبت کنند.'),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('parent.name')
                    ->label('دستهٔ مادر')
                    ->searchable(),
                TextColumn::make('name')
                    ->label('نام دسته')
                    ->searchable(),
                TextColumn::make('sort_order')
                    ->label('ترتیب نمایش')
                    ->numeric()
                    ->sortable(),
                IconColumn::make('is_active')
                    ->label('وضعیت')
                    ->boolean(),
                IconColumn::make('requires_samad')
                    ->label('فقط سماد')
                    ->boolean(),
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
