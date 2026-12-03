<?php

namespace App\Filament\Reports\Widgets;

use App\Filament\Support\Reports\BaseReportChart;
use Illuminate\Support\Facades\DB;

class ReservationsDailyChart extends BaseReportChart
{
    protected ?string $heading = 'رزروهای فعال در هر روز';

    public string $hallId = '';

    public string $sportId = '';

    public function mount(string $dateFrom = '', string $dateTo = '', string $hallId = '', string $sportId = ''): void
    {
        $this->hallId = $hallId;
        $this->sportId = $sportId;

        parent::mount($dateFrom, $dateTo);
    }

    protected function getType(): string
    {
        return 'line';
    }

    /**
     * @return array<string, mixed>
     */
    protected function getData(): array
    {
        [$start, $end] = $this->reportRange();

        $counts = DB::table('reservations')
            ->whereDate('reservations.reserve_date', '>=', $start->toDateString())
            ->whereDate('reservations.reserve_date', '<=', $end->toDateString())
            ->where('reservations.is_active', true)
            ->when($this->hallId !== '', fn ($query) => $query->whereIn('reservations.hall_slot_id', function ($subquery): void {
                $subquery->select('id')->from('hall_slots')->where('hall_id', (int) $this->hallId);
            }))
            ->when($this->sportId !== '', fn ($query) => $query->where('reservations.sport_id', (int) $this->sportId))
            ->selectRaw('DATE(reservations.reserve_date) as day, COUNT(*) as total')
            ->groupBy('day')
            ->pluck('total', 'day');

        if ($counts->isEmpty()) {
            return [];
        }

        $labels = $this->dayLabels($start, $end);

        return [
            'datasets' => [
                [
                    'label' => 'رزروهای فعال',
                    'data' => array_map(fn (string $date): int => (int) ($counts[$date] ?? 0), array_keys($labels)),
                    'borderColor' => 'rgb(13 148 136)',
                    'backgroundColor' => 'rgba(13, 148, 136, 0.15)',
                    'fill' => true,
                    'tension' => 0.35,
                ],
            ],
            'labels' => array_values($labels),
        ];
    }
}
