<?php

namespace App\Filament\Resources\Reservations;

use App\Filament\Resources\BaseResource;
use App\Filament\Resources\Reservations\Pages\ManageReservations;
use App\Models\Reservation;
use App\Services\ActivityLogger;
use App\Support\JalaliDate;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\DatePicker;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class ReservationResource extends BaseResource
{
    protected static ?string $model = Reservation::class;

    protected static string $modelLabelCode = '0631063206310648';

    protected static string $pluralModelLabelCode = '063106320631064806470627';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCalendarDays;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('slot.hall.name')->label('Hall')->searchable(),
                TextColumn::make('user.student_number')->label('Student')->searchable(),
                TextColumn::make('sport.name')->label('Sport')->searchable(),
                TextColumn::make('reserve_date')->formatStateUsing(fn ($state): ?string => JalaliDate::format($state))->sortable(),
                TextColumn::make('team_size')->numeric()->sortable(),
                TextColumn::make('is_active')->formatStateUsing(fn ($state): string => $state === null ? 'Cancelled' : 'Active')->badge(),
                TextColumn::make('cancelled_at')->dateTime()->sortable(),
            ])
            ->filters([
                SelectFilter::make('user_id')->relationship('user', 'student_number'),
                SelectFilter::make('slot.hall_id')->relationship('slot.hall', 'name'),
                Filter::make('reserve_date')->schema([
                    DatePicker::make('from'),
                    DatePicker::make('until'),
                ])->query(fn ($query, array $data) => $query
                    ->when($data['from'] ?? null, fn ($query, $date) => $query->whereDate('reserve_date', '>=', $date))
                    ->when($data['until'] ?? null, fn ($query, $date) => $query->whereDate('reserve_date', '<=', $date))),
            ])
            ->recordActions([
                Action::make('cancel')->label('Cancel reservation')->color('danger')->requiresConfirmation()
                    ->visible(fn (Reservation $record): bool => (bool) $record->is_active)
                    ->action(function (Reservation $record): void {
                        $record->update(['is_active' => null, 'cancelled_at' => now()]);
                        app(ActivityLogger::class)->log('reservation.cancelled', $record);
                    }),
            ])
            ->toolbarActions([]);
    }

    public static function getPages(): array
    {
        return ['index' => ManageReservations::route('/')];
    }
}
