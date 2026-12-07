<?php

namespace App\Filament\Resources\UserReports;

use App\Filament\Resources\BaseResource;
use App\Filament\Resources\UserReports\Pages\ManageUserReports;
use App\Models\User;
use App\Models\UserReport;
use App\Services\ActivityLogger;
use App\Support\JalaliDate;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

class UserReportResource extends BaseResource
{
    protected static ?string $model = UserReport::class;

    protected static ?string $permissionPrefix = 'user_reports';

    protected static string $modelLabelCode = '';

    protected static string $pluralModelLabelCode = '';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedFlag;

    protected static string|\UnitEnum|null $navigationGroup = "\u{0645}\u{062F}\u{06CC}\u{0631}\u{06CC}\u{062A} \u{0633}\u{0627}\u{0645}\u{0627}\u{0646}\u{0647}";

    protected static ?int $navigationSort = 3;

    public static function getModelLabel(): string
    {
        return 'گزارش تخلف';
    }

    public static function getPluralModelLabel(): string
    {
        return 'گزارش‌های تخلف';
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('user_id')
                ->label('کاربر گزارش‌شده')
                ->searchable()
                ->required()
                ->getSearchResultsUsing(fn (string $search): array => User::query()
                    ->where('role', 'student')
                    ->where(fn ($query) => $query
                        ->where('first_name', 'like', "%{$search}%")
                        ->orWhere('last_name', 'like', "%{$search}%")
                        ->orWhere('student_number', 'like', "%{$search}%"))
                    ->orderBy('last_name')
                    ->limit(50)
                    ->get()
                    ->mapWithKeys(fn (User $user): array => [$user->id => self::userLabel($user)])
                    ->all())
                ->getOptionLabelUsing(fn (int $value): ?string => ($user = User::find($value)) ? self::userLabel($user) : null)
                ->getOptionLabelsUsing(fn (array $values): array => User::query()
                    ->whereIn('id', $values)
                    ->get()
                    ->mapWithKeys(fn (User $user): array => [$user->id => self::userLabel($user)])
                    ->all()),
            Select::make('location')
                ->label('محل وقوع')
                ->options(UserReport::LOCATIONS)
                ->required(),
            Select::make('category')
                ->label('نوع تخلف')
                ->options(UserReport::CATEGORIES)
                ->required(),
            Textarea::make('description')
                ->label('شرح گزارش')
                ->required()
                ->rows(4)
                ->maxLength(2000)
                ->columnSpanFull(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('user.student_number')
                    ->label('کاربر گزارش‌شده')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('user_name')
                    ->label('نام کاربر')
                    ->state(fn (UserReport $record): string => trim($record->user->first_name.' '.$record->user->last_name)),
                TextColumn::make('category')
                    ->label('نوع تخلف')
                    ->formatStateUsing(fn (string $state): string => UserReport::CATEGORIES[$state] ?? $state)
                    ->badge(),
                TextColumn::make('location')
                    ->label('محل وقوع')
                    ->formatStateUsing(fn (string $state): string => UserReport::LOCATIONS[$state] ?? $state)
                    ->badge(),
                TextColumn::make('description')
                    ->label('شرح گزارش')
                    ->limit(90)
                    ->wrap(),
                TextColumn::make('status')
                    ->label('وضعیت')
                    ->formatStateUsing(fn (string $state): string => UserReport::STATUSES[$state] ?? $state)
                    ->color(fn (string $state): string => match ($state) {
                        'pending' => 'warning',
                        'in_review' => 'info',
                        'resolved' => 'success',
                        default => 'gray',
                    })
                    ->badge(),
                TextColumn::make('reporter.student_number')
                    ->label('گزارش‌دهنده')
                    ->searchable(),
                TextColumn::make('created_at')
                    ->label('زمان ثبت')
                    ->formatStateUsing(fn ($state): ?string => JalaliDate::format($state, 'Y/m/d H:i'))
                    ->sortable(),
                TextColumn::make('reviewed_at')
                    ->label('زمان بررسی')
                    ->formatStateUsing(fn ($state): ?string => JalaliDate::format($state, 'Y/m/d H:i'))
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->defaultSort('created_at', 'desc')
            ->filters([
                SelectFilter::make('status')->label('وضعیت')->options(UserReport::STATUSES),
                SelectFilter::make('category')->label('نوع تخلف')->options(UserReport::CATEGORIES),
                SelectFilter::make('location')->label('محل وقوع')->options(UserReport::LOCATIONS),
            ])
            ->recordActions([
                Action::make('review')
                    ->label('ثبت بررسی')
                    ->icon(Heroicon::OutlinedCheckCircle)
                    ->authorize('user_reports.review')
                    ->visible(fn (UserReport $record): bool => in_array($record->status, ['pending', 'in_review'], true))
                    ->modalHeading('بررسی گزارش تخلف')
                    ->modalSubmitActionLabel('ثبت بررسی')
                    ->fillForm(fn (UserReport $record): array => [
                        'status' => $record->status === 'pending' ? 'in_review' : $record->status,
                        'resolution_note' => $record->resolution_note,
                    ])
                    ->form([
                        Select::make('status')
                            ->label('وضعیت بررسی')
                            ->options([
                                'in_review' => UserReport::STATUSES['in_review'],
                                'resolved' => UserReport::STATUSES['resolved'],
                                'dismissed' => UserReport::STATUSES['dismissed'],
                            ])
                            ->required()
                            ->live(),
                        Textarea::make('resolution_note')
                            ->label('نتیجهٔ بررسی')
                            ->required(fn (Get $get): bool => in_array($get('status'), ['resolved', 'dismissed'], true))
                            ->rows(4)
                            ->maxLength(500)
                            ->columnSpanFull(),
                    ])
                    ->action(function (UserReport $record, array $data): void {
                        $record->update([
                            'status' => $data['status'],
                            'resolution_note' => $data['resolution_note'] ?? null,
                            'reviewed_by' => auth()->id(),
                            'reviewed_at' => now(),
                        ]);

                        app(ActivityLogger::class)->log('user_report.reviewed', $record, ['status' => $record->status]);
                    }),
            ])
            ->toolbarActions([]);
    }

    public static function getPages(): array
    {
        return ['index' => ManageUserReports::route('/')];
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
