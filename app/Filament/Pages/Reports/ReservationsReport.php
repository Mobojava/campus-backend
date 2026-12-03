<?php

namespace App\Filament\Pages\Reports;

use App\Filament\Reports\Exporters\ReservationsExporter;
use App\Filament\Support\Reports\BaseReportPage;
use App\Models\Hall;
use App\Models\HallSlot;
use App\Models\Reservation;
use App\Models\Sport;
use App\Support\JalaliDate;
use Carbon\Carbon;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Support\Facades\DB;

class ReservationsReport extends BaseReportPage
{
    protected static ?string $slug = 'reports/reservations';

    protected static ?string $navigationLabel = 'رزرو سالن';

    protected static ?string $title = 'گزارش رزرو سالن';

    protected static string|\BackedEnum|null $navigationIcon = Heroicon::OutlinedCalendarDays;

    protected string $view = 'filament.pages.reports.reservations';

    public string $hallId = '';

    public string $sportId = '';

    /**
     * @var array<int, string>
     */
    protected array $reportFilterProperties = ['hallId', 'sportId'];

    /**
     * @return array{title: string, view: string}
     */
    protected function helpContent(): array
    {
        return ['title' => 'راهنمای گزارش رزرو سالن', 'view' => 'filament.help.reports.reservations'];
    }

    /**
     * @return array<string, mixed>
     */
    public function getViewData(): array
    {
        [$start, $end] = $this->reportRange();
        $query = $this->baseQuery();

        $activeCount = (int) (clone $query)->where('reservations.is_active', true)->count();
        $cancelledCount = (int) (clone $query)->whereNull('reservations.is_active')->count();

        $weekdayOccurrences = $this->weekdayOccurrences($start, $end);
        $availableSlots = $this->availableSlotCount($weekdayOccurrences);
        $occupancy = $availableSlots > 0 ? round($activeCount / $availableSlots * 100, 1) : null;

        $usage = (clone $query)
            ->join('hall_slots', 'hall_slots.id', '=', 'reservations.hall_slot_id')
            ->join('halls', 'halls.id', '=', 'hall_slots.hall_id')
            ->leftJoin('sports', 'sports.id', '=', 'reservations.sport_id')
            ->where('reservations.is_active', true)
            ->selectRaw("halls.name as hall_name, COALESCE(sports.name, '—') as sport_name, COUNT(*) as total")
            ->groupBy('halls.id', 'halls.name', 'sports.id', 'sports.name')
            ->orderByDesc('total')
            ->get()
            ->map(fn (object $row): array => [
                'label' => $row->hall_name.' / '.$row->sport_name,
                'total' => (int) $row->total,
            ])
            ->all();

        $weekdayCounts = (clone $query)
            ->where('reservations.is_active', true)
            ->selectRaw($this->weekdayExpression().' as weekday, COUNT(*) as total')
            ->groupBy('weekday')
            ->pluck('total', 'weekday');

        $topWeekday = $weekdayCounts->sortDesc()->keys()->first();
        $topWeekdayCount = $topWeekday === null ? 0 : (int) $weekdayCounts[$topWeekday];

        $hourExpression = $this->hourExpression();

        $hourCounts = (clone $query)
            ->join('hall_slots', 'hall_slots.id', '=', 'reservations.hall_slot_id')
            ->where('reservations.is_active', true)
            ->selectRaw($hourExpression.' as game_hour, COUNT(*) as total')
            ->groupBy('game_hour')
            ->pluck('total', 'game_hour')
            ->filter(fn ($total, $hour): bool => $hour !== null && $hour !== '');

        $topHour = $hourCounts->sortDesc()->keys()->first();

        $emptyQuery = $this->emptySlotsQuery($weekdayOccurrences);

        $emptyTotal = (int) DB::query()->fromSub(clone $emptyQuery, 'empty_slots')->count();

        $emptySlots = (clone $emptyQuery)
            ->orderBy('halls.name')
            ->orderBy('hall_slots.weekday')
            ->orderBy('hall_slots.start_time')
            ->limit(10)
            ->get()
            ->map(fn (object $row): array => [
                'hall' => $row->hall_name,
                'weekday' => $this->weekdayLabels()[(int) $row->weekday] ?? (string) $row->weekday,
                'time' => substr((string) $row->start_time, 0, 5).' تا '.substr((string) $row->end_time, 0, 5),
            ])
            ->all();

        return [
            'halls' => Hall::query()->orderBy('name')->pluck('name', 'id')->all(),
            'sports' => Sport::query()->orderBy('name')->pluck('name', 'id')->all(),
            'rangeLabel' => $this->rangeLabel(),
            'activeReservations' => $activeCount,
            'cancelledReservations' => $cancelledCount,
            'occupancyPercent' => $occupancy,
            'occupancyLabel' => $occupancy === null ? '—' : number_format($occupancy, 1).'٪',
            'availableSlots' => $availableSlots,
            'emptySlotCount' => $emptyTotal,
            'usageByHallSport' => $usage,
            'topWeekday' => $topWeekday === null ? '—' : ($this->weekdayLabels()[(int) $topWeekday] ?? '—'),
            'topWeekdayCount' => $topWeekdayCount,
            'topHour' => $topHour === null ? '—' : sprintf('%02d:00', (int) $topHour),
            'topHourCount' => $topHour === null ? 0 : (int) $hourCounts[$topHour],
            'emptySlots' => $emptySlots,
        ];
    }

    public function table(Table $table): Table
    {
        return $table
            ->query($this->getFilteredQuery())
            ->columns([
                TextColumn::make('user.student_number')->label('شمارهٔ دانشجویی'),
                TextColumn::make('slot.hall.name')->label('سالن'),
                TextColumn::make('sport.name')->label('ورزش')->placeholder('—'),
                TextColumn::make('reserve_date')
                    ->label('تاریخ')
                    ->formatStateUsing(fn ($state): ?string => JalaliDate::format($state))
                    ->sortable(),
                TextColumn::make('start_time')
                    ->label('زمان بازی')
                    ->state(fn (Reservation $record): string => $this->gameTimeLabel($record)),
                TextColumn::make('team_size')->label('اندازهٔ تیم')->placeholder('—'),
                TextColumn::make('is_active')
                    ->label('وضعیت')
                    ->formatStateUsing(fn ($state): string => $state ? 'فعال' : 'لغوشده')
                    ->badge()
                    ->color(fn ($state): string => $state ? 'success' : 'danger'),
            ])
            ->defaultSort('reserve_date', 'desc')
            ->paginated([10, 25, 50])
            ->headerActions([
                $this->makeExportAction(ReservationsExporter::class, 'رزرو سالن'),
            ])
            ->emptyStateHeading('رزروی در این بازه پیدا نشد')
            ->emptyStateDescription('بازهٔ تاریخ یا فیلترها را تغییر دهید.');
    }

    protected function getFilteredQuery(): Builder
    {
        [$start, $end] = $this->reportRange();

        return Reservation::query()
            ->whereDate('reservations.reserve_date', '>=', $start->toDateString())
            ->whereDate('reservations.reserve_date', '<=', $end->toDateString())
            ->when($this->hallId !== '', fn (Builder $query) => $query->whereHas('slot', fn (Builder $slot) => $slot->where('hall_id', (int) $this->hallId)))
            ->when($this->sportId !== '', fn (Builder $query) => $query->where('reservations.sport_id', (int) $this->sportId))
            ->with(['user:id,student_number', 'slot:id,hall_id,start_time,end_time', 'slot.hall:id,name', 'sport:id,name']);
    }

    private function baseQuery(): QueryBuilder
    {
        [$start, $end] = $this->reportRange();

        return DB::table('reservations')
            ->whereDate('reservations.reserve_date', '>=', $start->toDateString())
            ->whereDate('reservations.reserve_date', '<=', $end->toDateString())
            ->when($this->hallId !== '', fn (QueryBuilder $query) => $query->whereIn('reservations.hall_slot_id', function ($subquery): void {
                $subquery->select('id')->from('hall_slots')->where('hall_id', (int) $this->hallId);
            }))
            ->when($this->sportId !== '', fn (QueryBuilder $query) => $query->where('reservations.sport_id', (int) $this->sportId));
    }

    /**
     * @param  array<int, int>  $weekdayOccurrences
     */
    private function availableSlotCount(array $weekdayOccurrences): int
    {
        $slotsPerWeekday = HallSlot::query()
            ->where('is_active', true)
            ->when($this->hallId !== '', fn (Builder $query) => $query->where('hall_id', (int) $this->hallId))
            ->when($this->sportId !== '', fn (Builder $query) => $query->whereIn('hall_id', DB::table('hall_sport')->select('hall_id')->where('sport_id', (int) $this->sportId)))
            ->selectRaw('weekday, COUNT(*) as total')
            ->groupBy('weekday')
            ->pluck('total', 'weekday');

        $total = 0;

        foreach ($slotsPerWeekday as $weekday => $count) {
            $total += (int) $count * ($weekdayOccurrences[(int) $weekday] ?? 0);
        }

        return $total;
    }

    /**
     * @param  array<int, int>  $weekdayOccurrences
     */
    private function emptySlotsQuery(array $weekdayOccurrences): QueryBuilder
    {
        [$start, $end] = $this->reportRange();

        $activeWeekdays = array_keys(array_filter($weekdayOccurrences));

        return DB::table('hall_slots')
            ->join('halls', 'halls.id', '=', 'hall_slots.hall_id')
            ->leftJoin('reservations', function ($join) use ($start, $end): void {
                $join->on('reservations.hall_slot_id', '=', 'hall_slots.id')
                    ->where('reservations.is_active', true)
                    ->whereDate('reservations.reserve_date', '>=', $start->toDateString())
                    ->whereDate('reservations.reserve_date', '<=', $end->toDateString());
            })
            ->where('hall_slots.is_active', true)
            ->whereIn('hall_slots.weekday', $activeWeekdays)
            ->when($this->hallId !== '', fn (QueryBuilder $query) => $query->where('hall_slots.hall_id', (int) $this->hallId))
            ->when($this->sportId !== '', fn (QueryBuilder $query) => $query->whereIn('hall_slots.hall_id', DB::table('hall_sport')->select('hall_id')->where('sport_id', (int) $this->sportId)))
            ->selectRaw('hall_slots.id, halls.name as hall_name, hall_slots.weekday, hall_slots.start_time, hall_slots.end_time, COUNT(reservations.id) as total')
            ->groupBy('hall_slots.id', 'halls.name', 'hall_slots.weekday', 'hall_slots.start_time', 'hall_slots.end_time')
            ->havingRaw('COUNT(reservations.id) = 0');
    }

    /**
     * @return array<int, int>
     */
    private function weekdayOccurrences(Carbon $start, Carbon $end): array
    {
        $occurrences = array_fill(0, 7, 0);

        for ($day = $start->copy()->startOfDay(); $day->lessThanOrEqualTo($end); $day->addDay()) {
            $occurrences[($day->isoWeekday() + 1) % 7]++;
        }

        return $occurrences;
    }

    private function weekdayExpression(): string
    {
        return DB::connection()->getDriverName() === 'sqlite'
            ? "((CAST(strftime('%w', reservations.reserve_date) AS INTEGER) + 1) % 7)"
            : 'MOD(DAYOFWEEK(reservations.reserve_date), 7)';
    }

    private function hourExpression(): string
    {
        return DB::connection()->getDriverName() === 'sqlite'
            ? "CAST(strftime('%H', COALESCE(reservations.start_time, hall_slots.start_time)) AS INTEGER)"
            : 'HOUR(COALESCE(reservations.start_time, hall_slots.start_time))';
    }

    private function gameTimeLabel(Reservation $reservation): string
    {
        $start = $reservation->start_time ?? $reservation->slot?->start_time;
        $end = $reservation->end_time ?? $reservation->slot?->end_time;

        if ($start === null) {
            return '—';
        }

        return substr((string) $start, 0, 5).($end === null ? '' : ' تا '.substr((string) $end, 0, 5));
    }

    /**
     * @return array<int, string>
     */
    private function weekdayLabels(): array
    {
        return [0 => 'شنبه', 1 => 'یکشنبه', 2 => 'دوشنبه', 3 => 'سه‌شنبه', 4 => 'چهارشنبه', 5 => 'پنجشنبه', 6 => 'جمعه'];
    }

    /**
     * @return array<string, string>
     */
    protected function exportFilters(): array
    {
        return [
            ...parent::exportFilters(),
            'سالن' => $this->hallId !== '' ? (string) (Hall::query()->whereKey((int) $this->hallId)->value('name') ?? '') : 'همه',
            'ورزش' => $this->sportId !== '' ? (string) (Sport::query()->whereKey((int) $this->sportId)->value('name') ?? '') : 'همه',
        ];
    }
}
