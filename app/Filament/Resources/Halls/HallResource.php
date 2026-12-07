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

    protected static ?string $permissionPrefix = 'halls';

    protected static string $modelLabelCode = '0633062706440646';

    protected static string $pluralModelLabelCode = '0633062706440646';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;

    protected static string|\UnitEnum|null $navigationGroup = "\u{062E}\u{062F}\u{0645}\u{0627}\u{062A} \u{062F}\u{0627}\u{0646}\u{0634}\u{062C}\u{0648}\u{06CC}\u{06CC}";

    protected static ?string $navigationParentItem = "\u{0648}\u{0631}\u{0632}\u{0634} \u{0648} \u{0631}\u{0632}\u{0631}\u{0648}";

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('name')
                    ->label('نام سالن')
                    ->required(),
                Select::make('type')
                    ->label('نوع سالن')
                    ->options(['multi_purpose' => 'چندمنظوره', 'gym' => 'ورزشی'])
                    ->required(),
                Select::make('sports')
                    ->label('رشته‌های ورزشی')
                    ->relationship('sports', 'name')
                    ->multiple()
                    ->preload(),
                Textarea::make('description')
                    ->label('شرح')
                    ->columnSpanFull(),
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
                    ->label('نام سالن')
                    ->searchable(),
                TextColumn::make('type')
                    ->label('نوع سالن')
                    ->formatStateUsing(fn (string $state): string => ['multi_purpose' => 'چندمنظوره', 'gym' => 'ورزشی'][$state] ?? $state)
                    ->badge(),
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
