<?php

namespace App\Filament\Resources\Tournaments;

use App\Filament\Resources\BaseResource;
use App\Filament\Resources\Tournaments\Pages\ManageTournaments;
use App\Filament\Resources\Tournaments\Pages\TournamentMatches;
use App\Filament\Support\HelpActions;
use App\Filament\Support\JalaliFields;
use App\Models\Sport;
use App\Models\Tournament;
use App\Support\JalaliDate;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class TournamentResource extends BaseResource
{
    protected static ?string $model = Tournament::class;

    protected static ?string $permissionPrefix = 'tournaments';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedTrophy;

    protected static string|\UnitEnum|null $navigationGroup = 'خدمات دانشجویی';

    protected static ?string $navigationParentItem = 'ورزش و رزرو';

    public static function getModelLabel(): string
    {
        return 'مسابقه';
    }

    public static function getPluralModelLabel(): string
    {
        return 'مسابقات';
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('name')
                ->label('نام مسابقه')
                ->required()
                ->maxLength(120),
            Select::make('sport_id')
                ->label('رشتهٔ ورزشی')
                ->relationship('sport', 'name', fn ($query) => $query->where('is_active', true))
                ->searchable()
                ->preload()
                ->live()
                ->required(),
            Select::make('gender')
                ->label('جنسیت')
                ->options([Tournament::GENDER_MALE => 'آقایان', Tournament::GENDER_FEMALE => 'بانوان'])
                ->default(Tournament::GENDER_MALE)
                ->required(),
            Select::make('status')
                ->label('وضعیت مسابقه')
                ->options(Tournament::statusOptions())
                ->default(Tournament::STATUS_DRAFT)
                ->required()
                ->rule(fn (Get $get): \Closure => function (string $attribute, $value, \Closure $fail) use ($get): void {
                    if ($value !== Tournament::STATUS_REGISTRATION_OPEN) {
                        return;
                    }

                    $opens = JalaliFields::combine($get('registration_opens_at'), $get('registration_opens_at_time'));
                    $closes = JalaliFields::combine($get('registration_closes_at'), $get('registration_closes_at_time'));

                    if ($opens === null || $closes === null) {
                        return;
                    }

                    $now = now(Tournament::TIMEZONE);

                    if ($now->lt($opens) || $now->gt($closes)) {
                        $fail('وضعیت «ثبت‌نام باز» فقط وقتی معتبر است که زمان جاری داخل بازهٔ ثبت‌نام باشد.');
                    }
                }),
            Select::make('format')
                ->label('قالب مسابقه')
                ->options(Tournament::formatOptions())
                ->default(Tournament::FORMAT_LEAGUE)
                ->live()
                ->required()
                ->helperText('پس از ساخت برنامه از تب «بازی‌ها» قابل تغییر است.'),
            TextInput::make('points_win')
                ->label('امتیاز برد')
                ->numeric()
                ->minValue(0)
                ->default(3)
                ->required(fn (Get $get): bool => $get('format') !== Tournament::FORMAT_KNOCKOUT)
                ->visible(fn (Get $get): bool => $get('format') !== Tournament::FORMAT_KNOCKOUT)
                ->dehydrated(fn (Get $get): bool => $get('format') !== Tournament::FORMAT_KNOCKOUT),
            TextInput::make('points_draw')
                ->label('امتیاز مساوی')
                ->numeric()
                ->minValue(0)
                ->default(1)
                ->required(fn (Get $get): bool => $get('format') !== Tournament::FORMAT_KNOCKOUT)
                ->visible(fn (Get $get): bool => $get('format') !== Tournament::FORMAT_KNOCKOUT)
                ->dehydrated(fn (Get $get): bool => $get('format') !== Tournament::FORMAT_KNOCKOUT)
                ->disabled(fn (Get $get): bool => self::sportIsVolleyball($get('sport_id')))
                ->dehydrateStateUsing(fn ($state, Get $get): int => self::sportIsVolleyball($get('sport_id')) ? 0 : (int) $state)
                ->helperText(fn (Get $get): ?string => self::sportIsVolleyball($get('sport_id'))
                    ? 'این رشته نتیجهٔ مساوی ندارد؛ امتیاز مساوی همیشه ۰ ثبت می‌شود.'
                    : null),
            TextInput::make('points_loss')
                ->label('امتیاز باخت')
                ->numeric()
                ->minValue(0)
                ->default(0)
                ->required(fn (Get $get): bool => $get('format') !== Tournament::FORMAT_KNOCKOUT)
                ->visible(fn (Get $get): bool => $get('format') !== Tournament::FORMAT_KNOCKOUT)
                ->dehydrated(fn (Get $get): bool => $get('format') !== Tournament::FORMAT_KNOCKOUT),
            JalaliFields::dateTime('registration_opens_at', 'شروع ثبت‌نام (شمسی)', required: true),
            JalaliFields::dateTime(
                'registration_closes_at',
                'پایان ثبت‌نام (شمسی)',
                required: true,
                afterField: 'registration_opens_at',
                afterMessage: 'زمان پایان ثبت‌نام باید بعد از شروع آن باشد.',
            ),
            JalaliFields::dateTime(
                'starts_at',
                'شروع مسابقه (شمسی)',
                afterField: 'registration_closes_at',
                afterMessage: 'زمان شروع مسابقه باید بعد از پایان ثبت‌نام باشد.',
            ),
            JalaliFields::dateTime(
                'ends_at',
                'پایان مسابقه (شمسی)',
                afterField: 'starts_at',
                afterMessage: 'زمان پایان مسابقه باید بعد از شروع آن باشد.',
            ),
            TextInput::make('min_members')
                ->label('حداقل اعضای فعال')
                ->numeric()
                ->minValue(1)
                ->default(2)
                ->required(),
            TextInput::make('max_members')
                ->label('حداکثر اعضا')
                ->numeric()
                ->minValue(1)
                ->default(10)
                ->required()
                ->rule(fn (Get $get): \Closure => function (string $attribute, $value, \Closure $fail) use ($get): void {
                    if ((int) $value < (int) $get('min_members')) {
                        $fail('حداکثر اعضا نباید کمتر از حداقل اعضا باشد.');
                    }
                }),
            TextInput::make('max_teams')
                ->label('سقف تعداد تیم‌ها')
                ->numeric()
                ->minValue(1)
                ->helperText('خالی بگذارید تا محدودیتی نباشد.'),
            Textarea::make('description')
                ->label('توضیحات')
                ->rows(3),
            Textarea::make('rules')
                ->label('قوانین مسابقه')
                ->rows(4),
            Hidden::make('created_by')->default(fn (): ?int => auth()->id()),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')->label('نام مسابقه')->searchable()->sortable(),
                TextColumn::make('sport.name')->label('رشتهٔ ورزشی'),
                TextColumn::make('gender')
                    ->label('جنسیت')
                    ->formatStateUsing(fn (string $state): string => Tournament::genderLabel($state)),
                TextColumn::make('status')
                    ->label('وضعیت')
                    ->formatStateUsing(fn (string $state): string => Tournament::statusLabel($state))
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        Tournament::STATUS_REGISTRATION_OPEN => 'success',
                        Tournament::STATUS_DRAFT => 'gray',
                        Tournament::STATUS_CANCELLED => 'danger',
                        default => 'warning',
                    }),
                TextColumn::make('format')
                    ->label('قالب')
                    ->formatStateUsing(fn (string $state): string => Tournament::formatLabel($state))
                    ->badge()
                    ->toggleable(),
                TextColumn::make('registration_status')
                    ->label('وضعیت ثبت‌نام')
                    ->state(fn (Tournament $record): string => $record->registrationStatus())
                    ->formatStateUsing(fn (string $state): string => Tournament::registrationStatusLabel($state))
                    ->badge(),
                TextColumn::make('registration_closes_at')
                    ->label('پایان ثبت‌نام')
                    ->formatStateUsing(fn ($state): ?string => JalaliDate::formatInTimezone($state, Tournament::TIMEZONE))
                    ->sortable(),
                TextColumn::make('min_members')->label('حداقل اعضا')->toggleable(),
                TextColumn::make('max_members')->label('حداکثر اعضا')->toggleable(),
                TextColumn::make('max_teams')->label('سقف تیم')->toggleable(),
                TextColumn::make('teams_count')->label('تعداد تیم')->counts('teams'),
            ])
            ->recordActions([
                Action::make('matches')
                    ->label('بازی‌ها')
                    ->icon(Heroicon::OutlinedCalendarDays)
                    ->url(fn (Tournament $record): string => static::getUrl('matches', ['record' => $record])),
                EditAction::make()->extraModalFooterActions([
                    HelpActions::make('راهنمای مسابقات', 'filament.help.tournaments', 'editHelp'),
                ]),
                DeleteAction::make(),
            ])
            ->toolbarActions([]);
    }

    private static function sportIsVolleyball(mixed $sportId): bool
    {
        if ($sportId === null || $sportId === '') {
            return false;
        }

        return Sport::query()->whereKey($sportId)->first()?->isVolleyball() ?? false;
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageTournaments::route('/'),
            'matches' => TournamentMatches::route('/{record}/matches'),
        ];
    }
}
