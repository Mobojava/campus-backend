<?php

namespace App\Filament\Resources\HallSlots;

use App\Filament\Resources\BaseResource;
use App\Filament\Resources\HallSlots\Pages\ManageHallSlots;
use App\Models\HallSlot;
use BackedEnum;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TimePicker;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class HallSlotResource extends BaseResource
{
    protected static ?string $model = HallSlot::class;

    protected static string $modelLabelCode = '0633062706460633';

    protected static string $pluralModelLabelCode = '063306270646063306470627';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('hall_id')
                    ->relationship('hall', 'name')
                    ->required(),
                Select::make('weekday')
                    ->options([
                        0 => 'شنبه',
                        1 => 'یکشنبه',
                        2 => 'دوشنبه',
                        3 => 'سه‌شنبه',
                        4 => 'چهارشنبه',
                        5 => 'پنجشنبه',
                        6 => 'جمعه',
                    ])
                    ->required(),
                TimePicker::make('start_time')
                    ->required(),
                TimePicker::make('end_time')
                    ->required(),
                Toggle::make('is_active')
                    ->required(),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('hall.name')
                    ->searchable(),
                TextColumn::make('weekday')
                    ->numeric()
                    ->sortable(),
                TextColumn::make('start_time')
                    ->time()
                    ->sortable(),
                TextColumn::make('end_time')
                    ->time()
                    ->sortable(),
                IconColumn::make('is_active')
                    ->boolean(),
                TextColumn::make('created_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('updated_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                //
            ])
            ->recordActions([
                EditAction::make(),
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
            'index' => ManageHallSlots::route('/'),
        ];
    }
}
