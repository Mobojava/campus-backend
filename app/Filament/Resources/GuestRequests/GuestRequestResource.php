<?php

namespace App\Filament\Resources\GuestRequests;

use App\Filament\Resources\GuestRequests\Pages\ManageGuestRequests;
use App\Models\GuestRequest;
use BackedEnum;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class GuestRequestResource extends Resource
{
    protected static ?string $model = GuestRequest::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('host_user_id')
                    ->numeric(),
                TextInput::make('host_student_number')
                    ->required(),
                TextInput::make('guest_first_name')
                    ->required(),
                TextInput::make('guest_last_name')
                    ->required(),
                TextInput::make('guest_national_id')
                    ->required(),
                TextInput::make('guest_phone')
                    ->tel()
                    ->required(),
                TextInput::make('guest_university'),
                TextInput::make('nights')
                    ->required()
                    ->numeric()
                    ->default(1),
                DatePicker::make('arrival_date')
                    ->required(),
                Select::make('status')
                    ->options([
                        'pending' => 'Pending',
                        'assigned' => 'Assigned',
                        'approved' => 'Approved',
                        'rejected' => 'Rejected',
                    ])
                    ->default('pending')
                    ->required(),
                Textarea::make('admin_note')
                    ->columnSpanFull(),
                TextInput::make('ip_address'),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('host_user_id')
                    ->numeric()
                    ->sortable(),
                TextColumn::make('host_student_number')
                    ->searchable(),
                TextColumn::make('guest_first_name')
                    ->searchable(),
                TextColumn::make('guest_last_name')
                    ->searchable(),
                TextColumn::make('guest_national_id')
                    ->searchable(),
                TextColumn::make('guest_phone')
                    ->searchable(),
                TextColumn::make('guest_university')
                    ->searchable(),
                TextColumn::make('nights')
                    ->numeric()
                    ->sortable(),
                TextColumn::make('arrival_date')
                    ->date()
                    ->sortable(),
                TextColumn::make('status')
                    ->badge(),
                TextColumn::make('ip_address')
                    ->searchable(),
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
            'index' => ManageGuestRequests::route('/'),
        ];
    }
}
