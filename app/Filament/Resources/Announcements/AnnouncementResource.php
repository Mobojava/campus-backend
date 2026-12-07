<?php

namespace App\Filament\Resources\Announcements;

use App\Filament\Resources\Announcements\Pages\ManageAnnouncements;
use App\Filament\Resources\BaseResource;
use App\Models\Announcement;
use App\Models\User;
use App\Support\JalaliDate;
use BackedEnum;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

class AnnouncementResource extends BaseResource
{
    protected static ?string $model = Announcement::class;

    protected static ?string $permissionPrefix = 'announcements';

    protected static string $modelLabelCode = '';

    protected static string $pluralModelLabelCode = '';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedMegaphone;

    protected static string|\UnitEnum|null $navigationGroup = "\u{0645}\u{062F}\u{06CC}\u{0631}\u{06CC}\u{062A} \u{0633}\u{0627}\u{0645}\u{0627}\u{0646}\u{0647}";

    protected static ?int $navigationSort = 2;

    public static function getModelLabel(): string
    {
        return 'ارسال اعلان';
    }

    public static function getPluralModelLabel(): string
    {
        return 'ارسال اعلان‌ها';
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('title')
                ->label('عنوان اعلان')
                ->required()
                ->maxLength(120)
                ->columnSpanFull(),
            Textarea::make('body')
                ->label('متن اعلان')
                ->required()
                ->rows(4)
                ->maxLength(255)
                ->columnSpanFull(),
            Select::make('audience')
                ->label('مخاطبان')
                ->options([
                    'all' => 'همهٔ دانشجویان فعال',
                    'selected' => 'کاربران انتخاب‌شده',
                ])
                ->default('all')
                ->required()
                ->live(),
            Select::make('user_ids')
                ->label('کاربران گیرنده')
                ->multiple()
                ->searchable()
                ->required(fn (Get $get): bool => $get('audience') === 'selected')
                ->visible(fn (Get $get): bool => $get('audience') === 'selected')
                ->getSearchResultsUsing(fn (string $search): array => User::query()
                    ->where('role', 'student')
                    ->where('status', 'active')
                    ->where(fn ($query) => $query
                        ->where('first_name', 'like', "%{$search}%")
                        ->orWhere('last_name', 'like', "%{$search}%")
                        ->orWhere('student_number', 'like', "%{$search}%"))
                    ->orderBy('last_name')
                    ->limit(50)
                    ->get()
                    ->mapWithKeys(fn (User $user): array => [$user->id => self::userLabel($user)])
                    ->all())
                ->getOptionLabelsUsing(fn (array $values): array => User::query()
                    ->whereIn('id', $values)
                    ->get()
                    ->mapWithKeys(fn (User $user): array => [$user->id => self::userLabel($user)])
                    ->all()),
            TextEntry::make('recipients_preview')
                ->label('پیش‌نمایش تعداد گیرندگان')
                ->state(function (Get $get): string {
                    $query = User::query()->where('role', 'student')->where('status', 'active');

                    if ($get('audience') === 'selected') {
                        $query->whereIn('id', array_map('intval', $get('user_ids') ?? []));
                    }

                    return $query->count().' دانشجوی فعال';
                })
                ->columnSpanFull(),
            Toggle::make('confirm_send')
                ->label('ارسال اعلان را تأیید می‌کنم')
                ->accepted()
                ->required()
                ->columnSpanFull(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('title')
                    ->label('عنوان')
                    ->searchable()
                    ->weight('bold'),
                TextColumn::make('body')
                    ->label('متن')
                    ->limit(60)
                    ->wrap(),
                TextColumn::make('audience')
                    ->label('مخاطبان')
                    ->formatStateUsing(fn (string $state): string => $state === 'selected' ? 'کاربران انتخاب‌شده' : 'همهٔ دانشجویان فعال')
                    ->badge(),
                TextColumn::make('recipients_count')
                    ->label('تعداد گیرندگان')
                    ->numeric(),
                TextColumn::make('creator.student_number')
                    ->label('فرستنده')
                    ->searchable(),
                TextColumn::make('created_at')
                    ->label('زمان ارسال')
                    ->formatStateUsing(fn ($state): ?string => JalaliDate::format($state, 'Y/m/d H:i'))
                    ->sortable(),
            ])
            ->defaultSort('id', 'desc')
            ->recordActions([])
            ->toolbarActions([]);
    }

    public static function getPages(): array
    {
        return ['index' => ManageAnnouncements::route('/')];
    }

    public static function canEdit(Model $record): bool
    {
        return false;
    }

    public static function canDelete(Model $record): bool
    {
        return false;
    }

    private static function userLabel(User $user): string
    {
        return trim($user->first_name.' '.$user->last_name).' — '.$user->student_number;
    }
}
