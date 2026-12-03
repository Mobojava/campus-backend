<?php

namespace App\Filament\Support\Reports;

use App\Support\JalaliDate;
use Carbon\Carbon;
use Filament\Widgets\ChartWidget;

abstract class BaseReportChart extends ChartWidget
{
    protected static bool $isLazy = false;

    public string $dateFrom = '';

    public string $dateTo = '';

    public function mount(string $dateFrom = '', string $dateTo = ''): void
    {
        $this->dateFrom = $dateFrom;
        $this->dateTo = $dateTo;

        parent::mount();
    }

    /**
     * @return array{0: Carbon, 1: Carbon}
     */
    protected function reportRange(): array
    {
        $start = JalaliDate::parse($this->dateFrom)?->startOfDay() ?? now()->subDays(29)->startOfDay();
        $end = JalaliDate::parse($this->dateTo)?->endOfDay() ?? now()->endOfDay();

        if ($start->greaterThan($end)) {
            [$start, $end] = [$end->copy()->startOfDay(), $start->copy()->endOfDay()];
        }

        return [$start, $end];
    }

    /**
     * @return array<int, string>
     */
    protected function dayLabels(Carbon $start, Carbon $end): array
    {
        $labels = [];

        for ($day = $start->copy()->startOfDay(); $day->lessThanOrEqualTo($end); $day->addDay()) {
            $labels[$day->toDateString()] = JalaliDate::format($day, 'Y/m/d') ?? $day->toDateString();
        }

        return $labels;
    }
}
