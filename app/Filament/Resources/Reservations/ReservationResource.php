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
    protected static string|\UnitEnum|null $navigationGroup = "\u{062E}\u{062F}\u{0645}\u{0627}\u{062A} \u{062F}\u{0627}\u{0646}\u{0634}\u{062C}\u{0648}\u{06CC}\u{06CC}";

    protected static ?string $navigationParentItem = "\u{0648}\u{0631}\u{0632}\u{0634} \u{0648} \u{0631}\u{0632}\u{0631}\u{0648}";

    protected static ?string $model = Reservation::class;

    protected static ?string $permissionPrefix = 'reservations';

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
                TextColumn::make('slot.hall.name')->label('سالن')->searchable(),
                TextColumn::make('user.student_number')->label('شمارهٔ دانشجویی')->searchable(),
                TextColumn::make('sport.name')->label('رشتهٔ ورزشی')->searchable(),
                TextColumn::make('reserve_date')->label('تاریخ رزرو')->formatStateUsing(fn ($state): ?string => JalaliDate::format($state, 'Y/m/d'))->sortable(),
                TextColumn::make('start_time')->label('زمان بازی')->state(fn (Reservation $record): string => $record->start_time
                    ? substr((string) $record->start_time, 0, 5).' تا '.substr((string) $record->end_time, 0, 5)
                    : 'کل سانس')->badge(),
                TextColumn::make('team_size')->label('تعداد اعضای گروه')->numeric()->sortable(),
                TextColumn::make('is_active')->label('وضعیت')->formatStateUsing(fn ($state): string => $state === null ? 'لغوشده' : 'فعال')->badge(),
                TextColumn::make('cancelled_at')->label('زمان لغو')->formatStateUsing(fn ($state): ?string => JalaliDate::format($state))->sortable(),
            ])
            ->filters([
                SelectFilter::make('user_id')->label('دانشجو')->relationship('user', 'student_number'),
                SelectFilter::make('slot.hall_id')->label('سالن')->relationship('slot.hall', 'name'),
                Filter::make('reserve_date')->label('بازهٔ تاریخ رزرو')->schema([
                    DatePicker::make('from')->label('از تاریخ'),
                    DatePicker::make('until')->label('تا تاریخ'),
                ])->query(fn ($query, array $data) => $query
                    ->when($data['from'] ?? null, fn ($query, $date) => $query->whereDate('reserve_date', '>=', $date))
                    ->when($data['until'] ?? null, fn ($query, $date) => $query->whereDate('reserve_date', '<=', $date))),
            ])
            ->recordActions([
                Action::make('cancel')->label('لغو رزرو')->authorize('reservations.cancel')->color('danger')->requiresConfirmation()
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
