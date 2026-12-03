<?php

namespace App\Filament\Reports\Widgets;

use App\Filament\Support\Reports\BaseReportChart;
use Illuminate\Support\Facades\DB;

class GuestRequestsDailyChart extends BaseReportChart
{
    protected ?string $heading = 'درخواست‌های میهمان ثبت‌شده در هر روز';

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

        $counts = DB::table('guest_requests')
            ->whereBetween('created_at', [$start, $end])
            ->selectRaw('DATE(created_at) as day, COUNT(*) as total')
            ->groupBy('day')
            ->pluck('total', 'day');

        if ($counts->isEmpty()) {
            return [];
        }

        $labels = $this->dayLabels($start, $end);

        return [
            'datasets' => [
                [
                    'label' => 'درخواست‌ها',
                    'data' => array_map(fn (string $date): int => (int) ($counts[$date] ?? 0), array_keys($labels)),
                    'borderColor' => 'rgb(79 70 229)',
                    'backgroundColor' => 'rgba(79, 70, 229, 0.15)',
                    'fill' => true,
                    'tension' => 0.35,
                ],
            ],
            'labels' => array_values($labels),
        ];
    }
}
