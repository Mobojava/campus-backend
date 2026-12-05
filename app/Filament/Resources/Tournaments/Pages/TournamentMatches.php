<?php

namespace App\Filament\Resources\Tournaments\Pages;

use App\Filament\Resources\Tournaments\TournamentResource;
use App\Filament\Support\HelpActions;
use App\Filament\Support\JalaliFields;
use App\Models\Hall;
use App\Models\Team;
use App\Models\Tournament;
use App\Models\TournamentMatch;
use App\Models\User;
use App\Services\TournamentMatchService;
use App\Support\JalaliDate;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ViewRecord;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Support\Enums\Width;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Table;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Validation\ValidationException;

class TournamentMatches extends ViewRecord implements HasTable
{
    use InteractsWithTable;

    protected static string $resource = TournamentResource::class;

    protected string $view = 'filament.resources.tournaments.pages.tournament-matches';

    /** @var array<string, mixed>|null */
    public ?array $schedulePreview = null;

    /** @var array<string, mixed> */
    public array $pendingSchedule = [];

    protected function hasInfolist(): bool
    {
        return false;
    }

    public function getTitle(): string|Htmlable
    {
        return 'بازی‌های «'.$this->getRecord()->name.'»';
    }

    public function getHeading(): ?string
    {
        return null;
    }

    public function getBreadcrumb(): string
    {
        return 'بازی‌ها';
    }

    public function getMaxContentWidth(): Width|string|null
    {
        return Width::Full;
    }

    public function table(Table $table): Table
    {
        return $table
            ->query(
                TournamentMatch::query()
                    ->where('tournament_id', $this->getRecord()->getKey())
                    ->with(['teamA:id,name', 'teamB:id,name', 'hall:id,name', 'tournament.sport']),
            )
            ->defaultSort('round')
            ->columns([
                TextColumn::make('round_label')
                    ->label('دور')
                    ->sortable(),
                TextColumn::make('teams')
                    ->label('بازی')
                    ->state(fn (TournamentMatch $record): string => ($record->teamA?->name ?? 'نامشخص').' × '.($record->teamB?->name ?? 'نامشخص')),
                TextColumn::make('scheduled_at')
                    ->label('زمان')
                    ->formatStateUsing(fn ($state): ?string => JalaliDate::formatInTimezone($state, Tournament::TIMEZONE))
                    ->placeholder('تعیین نشده')
                    ->sortable(),
                TextColumn::make('location')
                    ->label('مکان')
                    ->state(fn (TournamentMatch $record): string => $record->hall?->name ?? $record->venue ?? '—'),
                TextColumn::make('status')
                    ->label('وضعیت')
                    ->formatStateUsing(fn (string $state): string => TournamentMatch::statusLabel($state))
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        TournamentMatch::STATUS_FINISHED => 'success',
                        TournamentMatch::STATUS_IN_PROGRESS => 'warning',
                        TournamentMatch::STATUS_CANCELLED => 'danger',
                        TournamentMatch::STATUS_POSTPONED => 'gray',
                        default => 'info',
                    }),
                TextColumn::make('score')
                    ->label('نتیجه')
                    ->state(fn (TournamentMatch $record): string => $record->score_a !== null && $record->score_b !== null
                        ? $record->score_a.' - '.$record->score_b
                        : '—'),
            ])
            ->recordActions([
                $this->editMatchAction(),
                $this->recordResultAction(),
            ])
            ->toolbarActions([])
            ->paginated(false)
            ->emptyStateHeading('برنامهٔ بازی‌ها هنوز ساخته نشده است')
            ->emptyStateDescription('با دکمهٔ «ساخت برنامه» در بالای صفحه، بازی‌ها را خودکار بسازید.');
    }

    public function standingsRows(): array
    {
        return app(TournamentMatchService::class)->standings($this->getRecord());
    }

    public function bracketRounds(): array
    {
        return app(TournamentMatchService::class)->bracket($this->getRecord());
    }

    public function prepareSchedulePreview(array $data): void
    {
        $admin = auth()->user();
        abort_unless($admin instanceof User && $admin->can('tournaments.update'), 403);

        /** @var Tournament $tournament */
        $tournament = $this->getRecord();

        try {
            $preview = app(TournamentMatchService::class)->preview(
                $tournament,
                (string) $data['format'],
                (bool) ($data['double_round'] ?? false),
                (string) ($data['draw_mode'] ?? 'random'),
            );
        } catch (ValidationException $exception) {
            Notification::make()
                ->title('ساخت برنامه ممکن نیست')
                ->body((string) collect($exception->errors())->flatten()->first())
                ->danger()
                ->send();

            $this->schedulePreview = null;

            return;
        }

        $this->schedulePreview = $preview;
        $this->pendingSchedule = [
            'format' => (string) $data['format'],
            'double_round' => (bool) ($data['double_round'] ?? false),
            'draw_mode' => (string) ($data['draw_mode'] ?? 'random'),
        ];

        Notification::make()
            ->title('پیش‌نمایش برنامه آماده است')
            ->body('پایین صفحه بررسی کنید و برای ساخت نهایی، دکمهٔ تأیید را بزنید.')
            ->info()
            ->send();
    }

    public function confirmSchedule(): void
    {
        $admin = auth()->user();
        abort_unless($admin instanceof User && $admin->can('tournaments.update'), 403);

        if ($this->schedulePreview === null) {
            return;
        }

        /** @var Tournament $tournament */
        $tournament = $this->getRecord();

        try {
            app(TournamentMatchService::class)->buildSchedule(
                $tournament,
                $this->pendingSchedule['format'],
                (bool) $this->pendingSchedule['double_round'],
                $this->pendingSchedule['draw_mode'],
                $admin,
                (bool) $this->schedulePreview['has_existing'],
                (int) $this->schedulePreview['seed'],
            );
        } catch (ValidationException $exception) {
            Notification::make()
                ->title('ساخت برنامه انجام نشد')
                ->body((string) collect($exception->errors())->flatten()->first())
                ->danger()
                ->send();

            return;
        }

        $this->schedulePreview = null;
        $this->pendingSchedule = [];
        $this->resetTable();

        Notification::make()
            ->title('برنامهٔ بازی‌ها ساخته شد')
            ->body('اعلان انتشار برنامه برای اعضای تیم‌های تأییدشده ارسال شد.')
            ->success()
            ->send();
    }

    public function cancelSchedulePreview(): void
    {
        $this->schedulePreview = null;
        $this->pendingSchedule = [];
    }

    /**
     * @return array<int, Action>
     */
    protected function getHeaderActions(): array
    {
        return [
            Action::make('buildSchedule')
                ->label('ساخت برنامهٔ بازی‌ها')
                ->icon(Heroicon::OutlinedCalendarDays)
                ->authorize('tournaments.update')
                ->form([
                    Select::make('format')
                        ->label('قالب مسابقه')
                        ->options(Tournament::formatOptions())
                        ->default(fn (): string => $this->getRecord()->format)
                        ->required(),
                    Toggle::make('double_round')
                        ->label('دور برگشت (فقط لیگ)'),
                    Select::make('draw_mode')
                        ->label('نحوهٔ قرعه‌کشی (فقط حذفی)')
                        ->options(['random' => 'تصادفی', 'manual' => 'دستی (به ترتیب ثبت تیم‌ها)'])
                        ->default('random'),
                ])
                ->modalSubmitActionLabel('پیش‌نمایش')
                ->action(fn (array $data) => $this->prepareSchedulePreview($data)),
            Action::make('standingsPreview')
                ->label('پیش‌نمایش رده‌بندی')
                ->icon(Heroicon::OutlinedTableCells)
                ->visible(fn (): bool => $this->getRecord()->format === Tournament::FORMAT_LEAGUE)
                ->modalContent(fn () => view('filament.tournaments.standings-table', [
                    'rows' => $this->standingsRows(),
                ]))
                ->modalSubmitAction(false)
                ->modalCancelActionLabel('بستن')
                ->modalWidth('4xl'),
            Action::make('back')
                ->label('بازگشت به مسابقات')
                ->color('gray')
                ->url(TournamentResource::getUrl('index')),
            HelpActions::make('راهنمای بازی‌ها و رده‌بندی', 'filament.help.tournament-matches', 'matchesHelp'),
        ];
    }

    private function editMatchAction(): Action
    {
        return Action::make('editMatch')
            ->label('ویرایش زمان و مکان')
            ->icon(Heroicon::OutlinedClock)
            ->authorize('tournaments.update')
            ->visible(fn (TournamentMatch $record): bool => ! $record->isFinished()
                && $record->status !== TournamentMatch::STATUS_CANCELLED)
            ->form([
                JalaliFields::dateTime('scheduled_at', 'زمان بازی (شمسی)'),
                Select::make('hall_id')
                    ->label('سالن')
                    ->options(fn (): array => Hall::query()->orderBy('name')->pluck('name', 'id')->all())
                    ->searchable()
                    ->placeholder('بدون سالن'),
                TextInput::make('venue')
                    ->label('مکان (متن آزاد)')
                    ->maxLength(150),
                Select::make('team_a_id')
                    ->label('تیم الف')
                    ->options(fn (): array => $this->teamOptions())
                    ->searchable()
                    ->placeholder('تعیین نشده'),
                Select::make('team_b_id')
                    ->label('تیم ب')
                    ->options(fn (): array => $this->teamOptions())
                    ->searchable()
                    ->placeholder('تعیین نشده'),
                Textarea::make('notes')
                    ->label('یادداشت')
                    ->rows(2),
            ])
            ->fillForm(fn (TournamentMatch $record): array => [
                'scheduled_at' => JalaliDate::formatInTimezone($record->scheduled_at, Tournament::TIMEZONE, 'Y/m/d'),
                'scheduled_at_time' => JalaliDate::formatInTimezone($record->scheduled_at, Tournament::TIMEZONE, 'H:i'),
                'hall_id' => $record->hall_id,
                'venue' => $record->venue,
                'team_a_id' => $record->team_a_id,
                'team_b_id' => $record->team_b_id,
                'notes' => $record->notes,
            ])
            ->action(function (TournamentMatch $record, array $data): void {
                $admin = auth()->user();
                abort_unless($admin instanceof User, 403);

                try {
                    $warnings = app(TournamentMatchService::class)->updateMatch($record, $data, $admin);
                } catch (ValidationException $exception) {
                    Notification::make()
                        ->title('ذخیرهٔ تغییرات انجام نشد')
                        ->body((string) collect($exception->errors())->flatten()->first())
                        ->danger()
                        ->send();

                    return;
                }

                $this->resetTable();

                Notification::make()
                    ->title('زمان و مکان بازی ذخیره شد')
                    ->success()
                    ->send();

                if ($warnings !== []) {
                    Notification::make()
                        ->title('هشدار تعارض با رزرو دانشجویی')
                        ->body($this->warningSummary($warnings).' برای جلوگیری از هم‌زمانی، سانس سالن را به‌صورت دستی مسدود کنید؛ مسدودسازی خودکار فعلاً فعال نیست.')
                        ->warning()
                        ->persistent()
                        ->send();
                }
            });
    }

    private function recordResultAction(): Action
    {
        return Action::make('recordResult')
            ->label(fn (TournamentMatch $record): string => $record->isFinished() ? 'اصلاح نتیجه' : 'ثبت نتیجه')
            ->icon(Heroicon::OutlinedPencilSquare)
            ->authorize('tournaments.update')
            ->visible(fn (TournamentMatch $record): bool => $record->team_a_id !== null
                && $record->team_b_id !== null
                && $record->status !== TournamentMatch::STATUS_CANCELLED)
            ->form([
                TextInput::make('score_a')
                    ->label('امتیاز تیم الف')
                    ->numeric()
                    ->minValue(0)
                    ->live()
                    ->required(),
                TextInput::make('score_b')
                    ->label('امتیاز تیم ب')
                    ->numeric()
                    ->minValue(0)
                    ->live()
                    ->required(),
                Select::make('winner_team_id')
                    ->label('برنده (پس از ضربات پنالتی)')
                    ->options(fn (TournamentMatch $record): array => [
                        $record->team_a_id => $record->teamA?->name ?? 'تیم الف',
                        $record->team_b_id => $record->teamB?->name ?? 'تیم ب',
                    ])
                    ->placeholder('انتخاب برنده')
                    ->required(fn (Get $get, TournamentMatch $record): bool => $this->isKnockoutDraw($record, $get))
                    ->visible(fn (Get $get, TournamentMatch $record): bool => $this->isKnockoutDraw($record, $get))
                    ->helperText('برای نتیجهٔ مساوی در بازی حذفی، برندهٔ نهایی را انتخاب کنید.'),
                Textarea::make('notes')
                    ->label('یادداشت')
                    ->rows(2)
                    ->required(fn (Get $get, TournamentMatch $record): bool => $this->isKnockoutDraw($record, $get))
                    ->helperText(fn (Get $get, TournamentMatch $record): ?string => $this->isKnockoutDraw($record, $get)
                        ? 'دلیل تعیین برنده (مثلاً ضربات پنالتی) را بنویسید.'
                        : null),
            ])
            ->fillForm(fn (TournamentMatch $record): array => [
                'score_a' => $record->score_a,
                'score_b' => $record->score_b,
                'winner_team_id' => $record->winner_team_id,
                'notes' => $record->notes,
            ])
            ->action(function (TournamentMatch $record, array $data): void {
                $admin = auth()->user();
                abort_unless($admin instanceof User, 403);

                try {
                    app(TournamentMatchService::class)->recordResult(
                        $record,
                        (int) $data['score_a'],
                        (int) $data['score_b'],
                        $data['notes'] ?? null,
                        $admin,
                        isset($data['winner_team_id']) ? (int) $data['winner_team_id'] : null,
                    );
                } catch (ValidationException $exception) {
                    Notification::make()
                        ->title('ثبت نتیجه انجام نشد')
                        ->body((string) collect($exception->errors())->flatten()->first())
                        ->danger()
                        ->send();

                    return;
                }

                $this->resetTable();

                Notification::make()
                    ->title('نتیجهٔ بازی ثبت شد')
                    ->body('نتیجهٔ ثبت‌شده در تاریخچهٔ فعالیت‌ها و اعلان‌های اعضای تیم ثبت شد.')
                    ->success()
                    ->send();
            });
    }

    private function isKnockoutDraw(TournamentMatch $record, Get $get): bool
    {
        $sport = $record->tournament->sport;

        if ($record->tournament->format !== Tournament::FORMAT_KNOCKOUT || ($sport?->isVolleyball() ?? false)) {
            return false;
        }

        $scoreA = $get('score_a');
        $scoreB = $get('score_b');

        if ($scoreA === null || $scoreA === '' || $scoreB === null || $scoreB === '') {
            return false;
        }

        return (int) $scoreA === (int) $scoreB;
    }

    /**
     * @return array<int, string>
     */
    private function teamOptions(): array
    {
        return $this->getRecord()->teams()
            ->where('status', Team::STATUS_APPROVED)
            ->orderBy('name')
            ->pluck('name', 'id')
            ->all();
    }

    /**
     * @param  array<int, array<string, mixed>>  $warnings
     */
    private function warningSummary(array $warnings): string
    {
        return collect($warnings)
            ->take(3)
            ->map(fn (array $warning): string => $warning['hall_name'].' '.$warning['start_time'].' تا '.$warning['end_time'])
            ->implode('، ').'.';
    }
}
