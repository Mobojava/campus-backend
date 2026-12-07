<?php

namespace App\Filament\Resources\HallSlots;

use App\Filament\Resources\BaseResource;
use App\Filament\Resources\HallSlots\Pages\ManageHallSlots;
use App\Filament\Support\HelpActions;
use App\Models\Hall;
use App\Models\HallSlot;
use App\Support\JalaliDate;
use BackedEnum;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TimePicker;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class HallSlotResource extends BaseResource
{
    protected static ?string $model = HallSlot::class;

    protected static ?string $permissionPrefix = 'hall_slots';

    protected static string $modelLabelCode = '0633062706460633';

    protected static string $pluralModelLabelCode = '063306270646063306470627';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;

    protected static string|\UnitEnum|null $navigationGroup = "\u{062E}\u{062F}\u{0645}\u{0627}\u{062A} \u{062F}\u{0627}\u{0646}\u{0634}\u{062C}\u{0648}\u{06CC}\u{06CC}";

    protected static ?string $navigationParentItem = "\u{0648}\u{0631}\u{0632}\u{0634} \u{0648} \u{0631}\u{0632}\u{0631}\u{0648}";

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('hall_id')->label('سالن')->relationship('hall', 'name')->required(),
            Select::make('weekday')->label('روز هفته')->options(self::weekdayOptions())
                ->visible(fn (string $operation): bool => $operation === 'edit')
                ->required(fn (string $operation): bool => $operation === 'edit'),
            Repeater::make('schedules')->label('برنامه زمانی هفتگی')
                ->schema([
                    Select::make('weekday')->label('روز هفته')->options(self::weekdayOptions())
                        ->disableOptionsWhenSelectedInSiblingRepeaterItems()->required(),
                    TimePicker::make('start_time')->label('ساعت آغاز')->required(),
                    TimePicker::make('end_time')->label('ساعت پایان')->required()->after('start_time'),
                ])
                ->columns(3)->minItems(1)->maxItems(7)
                ->addActionLabel('افزودن روز جدید')
                ->visible(fn (string $operation): bool => $operation === 'create')
                ->required(fn (string $operation): bool => $operation === 'create'),
            TimePicker::make('start_time')->label('ساعت آغاز')->required(fn (string $operation): bool => $operation === 'edit'),
            TimePicker::make('end_time')->label('ساعت پایان')->required(fn (string $operation): bool => $operation === 'edit')->after('start_time'),
            Toggle::make('is_active')->label('فعال')->required(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table->columns([
            TextColumn::make('hall.name')->label('سالن')->searchable(),
            TextColumn::make('weekday')->label('روز هفته')
                ->formatStateUsing(fn (int $state): string => self::weekdayOptions()[$state] ?? 'نامشخص')->sortable(),
            TextColumn::make('start_time')->label('ساعت آغاز')->time()->sortable(),
            TextColumn::make('end_time')->label('ساعت پایان')->time()->sortable(),
            IconColumn::make('is_active')->label('وضعیت')->boolean(),
            TextColumn::make('created_at')->label('زمان ثبت')->formatStateUsing(fn ($state): ?string => JalaliDate::format($state))->sortable()->toggleable(isToggledHiddenByDefault: true),
            TextColumn::make('updated_at')->label('زمان ویرایش')->formatStateUsing(fn ($state): ?string => JalaliDate::format($state))->sortable()->toggleable(isToggledHiddenByDefault: true),
        ])->filters([
            SelectFilter::make('hall_id')->label('سالن')->relationship('hall', 'name'),
            SelectFilter::make('weekday')->label('روز هفته')->options(self::weekdayOptions()),
        ])->defaultSort(fn (Builder $query): Builder => $query
            ->orderBy(Hall::query()->select('name')->whereColumn('halls.id', 'hall_slots.hall_id'))
            ->orderBy('weekday')->orderBy('start_time'))
            ->recordActions([
                EditAction::make()->extraModalFooterActions([HelpActions::make('راهنمای سانس‌ها', 'filament.help.hallslots', 'editHelp')]),
                DeleteAction::make(),
            ])
            ->toolbarActions([BulkActionGroup::make([DeleteBulkAction::make()])]);
    }

    /** @return array<int, string> */
    public static function weekdayOptions(): array
    {
        return [0 => 'شنبه', 1 => 'یکشنبه', 2 => 'دوشنبه', 3 => 'سه‌شنبه', 4 => 'چهارشنبه', 5 => 'پنجشنبه', 6 => 'جمعه'];
    }

    public static function getPages(): array
    {
        return ['index' => ManageHallSlots::route('/')];
    }
}
