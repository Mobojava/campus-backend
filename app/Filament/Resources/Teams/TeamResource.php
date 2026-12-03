<?php

namespace App\Filament\Resources\Teams;

use App\Filament\Resources\BaseResource;
use App\Filament\Resources\Teams\Pages\ManageTeams;
use App\Filament\Support\HelpActions;
use App\Models\Team;
use App\Models\TeamMember;
use App\Services\TeamService;
use App\Support\JalaliDate;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\BulkAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Validation\ValidationException;

class TeamResource extends BaseResource
{
    protected static ?string $model = Team::class;

    protected static ?string $permissionPrefix = 'teams';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUsers;

    protected static string|\UnitEnum|null $navigationGroup = 'خدمات دانشجویی';

    protected static ?string $navigationParentItem = 'ورزش و رزرو';

    public static function getModelLabel(): string
    {
        return 'تیم';
    }

    public static function getPluralModelLabel(): string
    {
        return 'تیم‌های مسابقات';
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('name')
                ->label('نام تیم')
                ->required()
                ->maxLength(60),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('id')->label('#')->sortable(),
                TextColumn::make('tournament.name')->label('مسابقه')->searchable()->sortable(),
                TextColumn::make('name')->label('نام تیم')->searchable(),
                TextColumn::make('captain')
                    ->label('سرگروه')
                    ->getStateUsing(fn (Team $record): string => trim($record->captain?->first_name.' '.$record->captain?->last_name))
                    ->searchable(['captain.first_name', 'captain.last_name']),
                TextColumn::make('status')
                    ->label('وضعیت')
                    ->formatStateUsing(fn (string $state): string => Team::statusLabel($state))
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        Team::STATUS_APPROVED => 'success',
                        Team::STATUS_PENDING => 'warning',
                        Team::STATUS_NEEDS_CHANGES => 'info',
                        Team::STATUS_REJECTED, Team::STATUS_WITHDRAWN => 'danger',
                        default => 'gray',
                    }),
                TextColumn::make('active_members')
                    ->label('اعضای فعال')
                    ->state(fn (Team $record): string => $record->activeMembersCount().' / '.$record->tournament->max_members),
                TextColumn::make('submitted_at')
                    ->label('زمان ارسال')
                    ->formatStateUsing(fn ($state): ?string => JalaliDate::formatInTimezone($state, 'Asia/Tehran'))
                    ->sortable()
                    ->placeholder('—'),
            ])
            ->filters([
                SelectFilter::make('tournament_id')
                    ->label('مسابقه')
                    ->relationship('tournament', 'name')
                    ->searchable()
                    ->preload(),
                SelectFilter::make('status')
                    ->label('وضعیت')
                    ->options(Team::statusOptions())
                    ->default(Team::STATUS_PENDING),
            ])
            ->recordActions([
                Action::make('view')
                    ->label('جزئیات')
                    ->modalContent(fn (Team $record) => view('filament.teams.details', [
                        'team' => $record->load(['tournament', 'captain', 'members.user', 'events.actor']),
                    ]))
                    ->modalWidth('4xl')
                    ->modalSubmitAction(false)
                    ->modalCancelActionLabel('بستن'),
                Action::make('approve')
                    ->label('تأیید')
                    ->icon(Heroicon::OutlinedCheckCircle)
                    ->color('success')
                    ->authorize('teams.review')
                    ->visible(fn (Team $record): bool => in_array($record->status, [Team::STATUS_PENDING, Team::STATUS_NEEDS_CHANGES], true))
                    ->requiresConfirmation()
                    ->action(function (Team $record): void {
                        self::run(fn () => app(TeamService::class)->approve($record, auth()->user()), 'تیم تأیید شد.');
                    }),
                Action::make('requestChanges')
                    ->label('درخواست اصلاح')
                    ->icon(Heroicon::OutlinedExclamationTriangle)
                    ->color('warning')
                    ->authorize('teams.review')
                    ->visible(fn (Team $record): bool => in_array($record->status, [Team::STATUS_PENDING, Team::STATUS_NEEDS_CHANGES], true))
                    ->form([Textarea::make('reason')->label('دلیل اصلاح (برای سرگروه نمایش داده می‌شود)')->required()->rows(3)])
                    ->action(function (Team $record, array $data): void {
                        self::run(fn () => app(TeamService::class)->requestChanges($record, auth()->user(), $data['reason']), 'درخواست اصلاح ثبت شد.');
                    }),
                Action::make('reject')
                    ->label('رد تیم')
                    ->icon(Heroicon::OutlinedXCircle)
                    ->color('danger')
                    ->authorize('teams.review')
                    ->visible(fn (Team $record): bool => in_array($record->status, [Team::STATUS_PENDING, Team::STATUS_NEEDS_CHANGES], true))
                    ->form([Textarea::make('reason')->label('دلیل رد (برای سرگروه نمایش داده می‌شود)')->required()->rows(3)])
                    ->action(function (Team $record, array $data): void {
                        self::run(fn () => app(TeamService::class)->reject($record, auth()->user(), $data['reason']), 'تیم رد شد.');
                    }),
                EditAction::make()
                    ->authorize('teams.update')
                    ->action(function (Team $record, array $data): void {
                        self::run(fn () => app(TeamService::class)->adminRename($record, auth()->user(), $data['name']), 'نام تیم ویرایش شد.');
                    })
                    ->extraModalFooterActions([
                        HelpActions::make('راهنمای تیم‌ها', 'filament.help.teams', 'editHelp'),
                    ]),
                Action::make('addMember')
                    ->label('افزودن عضو')
                    ->icon(Heroicon::OutlinedUserPlus)
                    ->authorize('teams.update')
                    ->visible(fn (Team $record): bool => $record->status !== Team::STATUS_WITHDRAWN)
                    ->form([TextInput::make('student_number')->label('شمارهٔ دانشجویی')->required()])
                    ->action(function (Team $record, array $data): void {
                        self::run(fn () => app(TeamService::class)->adminAddMember($record, auth()->user(), $data['student_number']), 'عضو به تیم افزوده شد.');
                    }),
                Action::make('removeMember')
                    ->label('حذف عضو')
                    ->icon(Heroicon::OutlinedUserMinus)
                    ->color('danger')
                    ->authorize('teams.update')
                    ->visible(fn (Team $record): bool => $record->members()->whereIn('status', [TeamMember::STATUS_ACTIVE, TeamMember::STATUS_INVITED])->where('role', '!=', TeamMember::ROLE_CAPTAIN)->exists())
                    ->form([
                        Select::make('member_id')
                            ->label('عضو')
                            ->options(fn (Team $record): array => $record->members()
                                ->whereIn('status', [TeamMember::STATUS_ACTIVE, TeamMember::STATUS_INVITED])
                                ->where('role', '!=', TeamMember::ROLE_CAPTAIN)
                                ->with('user')
                                ->get()
                                ->mapWithKeys(fn (TeamMember $member): array => [
                                    $member->id => trim($member->user?->first_name.' '.$member->user?->last_name).' — '.$member->user?->student_number,
                                ])
                                ->all())
                            ->required()
                            ->searchable(),
                        Textarea::make('reason')->label('دلیل حذف')->required()->rows(3),
                    ])
                    ->action(function (Team $record, array $data): void {
                        $member = TeamMember::query()->where('team_id', $record->id)->findOrFail($data['member_id']);
                        self::run(fn () => app(TeamService::class)->removeMember($record, $member, auth()->user(), $data['reason'], true), 'عضو حذف شد.');
                    }),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    BulkAction::make('approveBulk')
                        ->label('تأیید گروهی')
                        ->icon(Heroicon::OutlinedCheckCircle)
                        ->color('success')
                        ->authorize('teams.review')
                        ->requiresConfirmation()
                        ->action(function (Collection $records): void {
                            $approved = 0;
                            $failed = 0;

                            foreach ($records as $record) {
                                try {
                                    app(TeamService::class)->approve($record, auth()->user());
                                    $approved++;
                                } catch (ValidationException) {
                                    $failed++;
                                }
                            }

                            Notification::make()
                                ->title($approved.' تیم تأیید شد'.($failed > 0 ? '؛ '.$failed.' تیم قابل تأیید نبود.' : '.'))
                                ->color($failed > 0 ? 'warning' : 'success')
                                ->send();
                        }),
                ]),
            ]);
    }

    public static function getPages(): array
    {
        return ['index' => ManageTeams::route('/')];
    }

    public static function canCreate(): bool
    {
        return false;
    }

    private static function run(\Closure $callback, string $successMessage): void
    {
        try {
            $callback();

            Notification::make()->title($successMessage)->success()->send();
        } catch (ValidationException $exception) {
            Notification::make()
                ->title(collect($exception->errors())->flatten()->first() ?? 'عملیات انجام نشد.')
                ->danger()
                ->send();
        }
    }
}
