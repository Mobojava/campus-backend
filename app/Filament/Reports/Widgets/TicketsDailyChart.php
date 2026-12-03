<?php

namespace App\Filament\Reports\Widgets;

use App\Filament\Support\Reports\BaseReportChart;
use Illuminate\Support\Facades\DB;

class TicketsDailyChart extends BaseReportChart
{
    protected ?string $heading = 'تیکت‌های ثبت‌شده در هر روز';

    public string $categoryId = '';

    public string $status = '';

    public function mount(string $dateFrom = '', string $dateTo = '', string $categoryId = '', string $status = ''): void
    {
        $this->categoryId = $categoryId;
        $this->status = $status;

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

        $counts = DB::table('tickets')
            ->whereBetween('created_at', [$start, $end])
            ->when($this->categoryId !== '', fn ($query) => $query->where('category_id', (int) $this->categoryId))
            ->when($this->status !== '', fn ($query) => $query->where('status', $this->status))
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
                    'label' => 'تیکت‌ها',
                    'data' => array_map(fn (string $date): int => (int) ($counts[$date] ?? 0), array_keys($labels)),
                    'borderColor' => 'rgb(217 119 6)',
                    'backgroundColor' => 'rgba(217, 119, 6, 0.15)',
                    'fill' => true,
                    'tension' => 0.35,
                ],
            ],
            'labels' => array_values($labels),
        ];
    }
}
