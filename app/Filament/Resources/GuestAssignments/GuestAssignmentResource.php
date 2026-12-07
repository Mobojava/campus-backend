<?php

namespace App\Filament\Resources\GuestAssignments;

use App\Filament\Resources\BaseResource;
use App\Filament\Resources\GuestAssignments\Pages\ManageGuestAssignments;
use App\Models\GuestAssignment;
use App\Support\JalaliDate;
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

    protected static ?string $permissionPrefix = 'guest_assignments';

    protected static string $modelLabelCode = '062A062E063506CC06350020064506CC0647064506270646';

    protected static string $pluralModelLabelCode = '062A062E063506CC06350020064506CC0647064506270646';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;

    protected static string|\UnitEnum|null $navigationGroup = "\u{062E}\u{062F}\u{0645}\u{0627}\u{062A} \u{062F}\u{0627}\u{0646}\u{0634}\u{062C}\u{0648}\u{06CC}\u{06CC}";

    protected static ?string $navigationParentItem = "\u{062E}\u{0648}\u{0627}\u{0628}\u{06AF}\u{0627}\u{0647} \u{0648} \u{0645}\u{06CC}\u{0647}\u{0645}\u{0627}\u{0646}\u{06CC}";

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('guest_request_id')
                    ->label('درخواست مهمان')
                    ->relationship('guestRequest', 'id')
                    ->required(),
                Select::make('dormitory_id')
                    ->label('خوابگاه')
                    ->relationship('dormitory', 'name')
                    ->required(),
                TextInput::make('room_number')
                    ->label('شمارهٔ اتاق')
                    ->required(),
                TextInput::make('bed_number')->label('شمارهٔ تخت'),
                TextInput::make('assigned_by')
                    ->label('مسئول تخصیص')
                    ->required()
                    ->numeric(),
                TextInput::make('note')->label('یادداشت'),
                DateTimePicker::make('supervisor_approved_at')->label('زمان تأیید سرپرست'),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('guestRequest.id')
                    ->label('شناسهٔ درخواست مهمان')
                    ->searchable(),
                TextColumn::make('dormitory.name')
                    ->label('خوابگاه')
                    ->searchable(),
                TextColumn::make('room_number')
                    ->label('شمارهٔ اتاق')
                    ->searchable(),
                TextColumn::make('bed_number')
                    ->label('شمارهٔ تخت')
                    ->searchable(),
                TextColumn::make('assigned_by')
                    ->label('شناسهٔ مسئول تخصیص')
                    ->numeric()
                    ->sortable(),
                TextColumn::make('note')
                    ->label('یادداشت')
                    ->searchable(),
                TextColumn::make('supervisor_approved_at')
                    ->label('زمان تأیید سرپرست')
                    ->formatStateUsing(fn ($state): ?string => JalaliDate::format($state))
                    ->sortable(),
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
