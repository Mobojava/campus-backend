<?php

namespace App\Filament\Resources\GuestAssignments;

use App\Filament\Resources\BaseResource;
use App\Filament\Resources\GuestAssignments\Pages\ManageGuestAssignments;
use App\Models\GuestAssignment;
use BackedEnum;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

class GuestAssignmentResource extends BaseResource
{
    protected static ?string $model = GuestAssignment::class;

    protected static string $modelLabelCode = '062A062E063506CC06350020064506CC0647064506270646';

    protected static string $pluralModelLabelCode = '062A062E063506CC06350020064506CC0647064506270646';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('guest_request_id')
                    ->relationship('guestRequest', 'id')
                    ->required(),
                Select::make('dormitory_id')
                    ->relationship('dormitory', 'name')
                    ->required(),
                TextInput::make('room_number')
                    ->required(),
                TextInput::make('bed_number'),
                TextInput::make('assigned_by')
                    ->required()
                    ->numeric(),
                TextInput::make('note'),
                DateTimePicker::make('supervisor_approved_at'),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('guestRequest.id')
                    ->searchable(),
                TextColumn::make('dormitory.name')
                    ->searchable(),
                TextColumn::make('room_number')
                    ->searchable(),
                TextColumn::make('bed_number')
                    ->searchable(),
                TextColumn::make('assigned_by')
                    ->numeric()
                    ->sortable(),
                TextColumn::make('note')
                    ->searchable(),
                TextColumn::make('supervisor_approved_at')
                    ->dateTime()
                    ->sortable(),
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
            ->recordActions([])
            ->toolbarActions([]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageGuestAssignments::route('/'),
        ];
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function canEdit(Model $record): bool
    {
        return false;
    }

    public static function canDelete(Model $record): bool
    {
        return false;
    }
}
