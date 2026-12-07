<?php

namespace App\Filament\Resources\Dormitories;

use App\Filament\Resources\BaseResource;
use App\Filament\Resources\Dormitories\Pages\ManageDormitories;
use App\Filament\Support\HelpActions;
use App\Models\Dormitory;
use App\Services\GuestAvailabilityService;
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

class DormitoryResource extends BaseResource
{
    protected static ?string $model = Dormitory::class;

    protected static ?string $permissionPrefix = 'dormitories';

    protected static string $modelLabelCode = '062E06480627062806AF06270647';

    protected static string $pluralModelLabelCode = '062E06480627062806AF06270647';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;

    protected static string|\UnitEnum|null $navigationGroup = "\u{062E}\u{062F}\u{0645}\u{0627}\u{062A} \u{062F}\u{0627}\u{0646}\u{0634}\u{062C}\u{0648}\u{06CC}\u{06CC}";

    protected static ?string $navigationParentItem = "\u{062E}\u{0648}\u{0627}\u{0628}\u{06AF}\u{0627}\u{0647} \u{0648} \u{0645}\u{06CC}\u{0647}\u{0645}\u{0627}\u{0646}\u{06CC}";

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('name')
                    ->label('نام خوابگاه')
                    ->required(),
                Select::make('gender')
                    ->label('جنسیت')
                    ->options(['male' => 'پسرانه', 'female' => 'دخترانه'])
                    ->default('male')
                    ->required(),
                TextInput::make('capacity')
                    ->label('ظرفیت (تعداد نفر)')
                    ->numeric()
                    ->integer()
                    ->minValue(0)
                    ->default(0)
                    ->required()
                    ->helperText('ظرفیت هر شب خوابگاه؛ صفر یعنی ظرفیت تکمیل و امکان ثبت درخواست جدید برای این خوابگاه وجود ندارد.'),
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
                    ->label('نام خوابگاه')
                    ->searchable(),
                TextColumn::make('gender')
                    ->label('جنسیت')
                    ->formatStateUsing(fn (string $state): string => ['male' => 'پسرانه', 'female' => 'دخترانه'][$state] ?? $state)
                    ->badge(),
                TextColumn::make('capacity')
                    ->label('ظرفیت')
                    ->numeric()
                    ->sortable(),
                TextColumn::make('today_usage')
                    ->label('اشغال امروز / ظرفیت')
                    ->state(function (Dormitory $record): string {
                        $availability = app(GuestAvailabilityService::class);

                        return $availability->occupiedOn($record, $availability->today()).' / '.$record->capacity;
                    }),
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
                EditAction::make()->extraModalFooterActions([HelpActions::make('راهنمای خوابگاه‌ها', 'filament.help.dormitories', 'editHelp')]),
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
            'index' => ManageDormitories::route('/'),
        ];
    }
}
