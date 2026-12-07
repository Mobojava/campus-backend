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

    protected static ?string $permissionPrefix = 'sports';

    protected static string $modelLabelCode = '0648063106320634';

    protected static string $pluralModelLabelCode = '06480631063206340020200C06470627';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;

    protected static string|\UnitEnum|null $navigationGroup = "\u{062E}\u{062F}\u{0645}\u{0627}\u{062A} \u{062F}\u{0627}\u{0646}\u{0634}\u{062C}\u{0648}\u{06CC}\u{06CC}";

    protected static ?string $navigationParentItem = "\u{0648}\u{0631}\u{0632}\u{0634} \u{0648} \u{0631}\u{0632}\u{0631}\u{0648}";

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('name')
                    ->label('نام رشتهٔ ورزشی')
                    ->required(),
                Toggle::make('is_active')
                    ->label('فعال')
                    ->required(),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')
                    ->label('نام رشتهٔ ورزشی')
                    ->searchable(),
                IconColumn::make('is_active')
                    ->label('وضعیت')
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
