<?php

namespace App\Filament\Reports\Widgets;

use App\Filament\Support\Reports\BaseReportChart;
use Illuminate\Support\Facades\DB;

class UsersDailyChart extends BaseReportChart
{
    protected ?string $heading = 'ثبت‌نام‌های هر روز';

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

        $counts = DB::table('users')
            ->where('role', 'student')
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
                    'label' => 'ثبت‌نام دانشجویان',
                    'data' => array_map(fn (string $date): int => (int) ($counts[$date] ?? 0), array_keys($labels)),
                    'borderColor' => 'rgb(2 132 199)',
                    'backgroundColor' => 'rgba(2, 132, 199, 0.15)',
                    'fill' => true,
                    'tension' => 0.35,
                ],
            ],
            'labels' => array_values($labels),
        ];
    }
}
