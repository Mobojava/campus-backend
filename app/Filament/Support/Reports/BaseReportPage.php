<?php

namespace App\Filament\Support\Reports;

use App\Filament\Support\HasHelpAction;
use App\Services\ActivityLogger;
use App\Support\JalaliDate;
use Carbon\Carbon;
use Filament\Actions\Action;
use Filament\Actions\ExportAction;
use Filament\Actions\Exports\Enums\ExportFormat;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Illuminate\Database\Eloquent\Builder;

abstract class BaseReportPage extends Page implements HasTable
{
    use HasHelpAction;
    use InteractsWithTable;

    protected static string|\UnitEnum|null $navigationGroup = 'گزارش‌ها';

    protected static ?int $navigationSort = 60;

    protected static string|\BackedEnum|null $navigationIcon = Heroicon::OutlinedChartBarSquare;

    public string $dateFrom = '';

    public string $dateTo = '';

    public ?string $dateError = null;

    /**
     * @var array<int, string>
     */
    protected array $reportFilterProperties = [];

    public static function canAccess(): bool
    {
        return auth()->user()?->can('reports.view') ?? false;
    }

    public function mount(): void
    {
        $this->dateFrom = JalaliDate::format(now()->subDays(29), 'Y/m/d') ?? '';
        $this->dateTo = JalaliDate::format(now(), 'Y/m/d') ?? '';
    }

    public function updated(string $property): void
    {
        if (in_array($property, $this->reportFilterProperties, true)) {
            $this->resetTable();
        }
    }

    public function applyFilters(): void
    {
        $start = JalaliDate::parse($this->dateFrom);
        $end = JalaliDate::parse($this->dateTo);

        if ($start === null || $end === null) {
            $this->dateError = 'تاریخ را به شکل ۱۴۰۴/۰۱/۰۱ وارد کنید.';

            return;
        }

        if ($start->greaterThan($end)) {
            $this->dateError = 'تاریخ شروع نباید بعد از تاریخ پایان باشد.';

            return;
        }

        $this->dateError = null;
        $this->resetTable();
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

    protected function rangeLabel(): string
    {
        [$start, $end] = $this->reportRange();

        return JalaliDate::format($start, 'Y/m/d').' تا '.JalaliDate::format($end, 'Y/m/d');
    }

    protected function makeExportAction(string $exporter, string $reportLabel): ExportAction
    {
        return ExportAction::make()
            ->exporter($exporter)
            ->label('خروجی اکسل')
            ->icon(Heroicon::OutlinedArrowDownTray)
            ->formats([ExportFormat::Xlsx])
            ->columnMapping(false)
            ->chunkSize(500)
            ->after(function () use ($reportLabel): void {
                $this->logReportExport($reportLabel);
            });
    }

    protected function logReportExport(string $reportLabel): void
    {
        app(ActivityLogger::class)->log('report.exported', null, [
            'report' => $reportLabel,
            'filters' => $this->exportFilters(),
            'rows' => $this->getTableQueryForExport()->toBase()->getCountForPagination(),
        ]);
    }

    /**
     * @return array<string, string>
     */
    protected function exportFilters(): array
    {
        return [
            'از تاریخ' => $this->dateFrom,
            'تا تاریخ' => $this->dateTo,
        ];
    }

    abstract protected function getFilteredQuery(): Builder;

    /**
     * @return array{title: string, view: string}
     */
    abstract protected function helpContent(): array;

    /**
     * @return array<Action>
     */
    protected function getHeaderActions(): array
    {
        return [$this->helpAction()];
    }
}
