<?php

namespace App\Filament\Pages\Reports;

use App\Filament\Reports\Exporters\GuestRequestsExporter;
use App\Filament\Support\Reports\BaseReportPage;
use App\Models\GuestRequest;
use App\Support\JalaliDate;
use App\Support\Reports\Masker;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

class GuestRequestsReport extends BaseReportPage
{
    protected static ?string $slug = 'reports/guest-requests';

    protected static ?string $navigationLabel = 'درخواست‌های میهمان';

    protected static ?string $title = 'گزارش درخواست‌های میهمان';

    protected static string|\BackedEnum|null $navigationIcon = Heroicon::OutlinedUserGroup;

    protected string $view = 'filament.pages.reports.guest-requests';

    /**
     * @return array{title: string, view: string}
     */
    protected function helpContent(): array
    {
        return ['title' => 'راهنمای گزارش درخواست‌های میهمان', 'view' => 'filament.help.reports.guest-requests'];
    }

    /**
     * @return array<string, mixed>
     */
    public function getViewData(): array
    {
        [$start, $end] = $this->reportRange();
        $query = $this->baseQuery();

        $statusCounts = (clone $query)
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        $dormitoryCounts = (clone $query)
            ->leftJoin('guest_assignments', 'guest_assignments.guest_request_id', '=', 'guest_requests.id')
            ->leftJoin('dormitories', 'dormitories.id', '=', 'guest_assignments.dormitory_id')
            ->selectRaw("COALESCE(dormitories.name, 'بدون تخصیص') as label, COUNT(*) as total")
            ->groupBy('dormitories.id', 'dormitories.name')
            ->orderByDesc('total')
            ->get()
            ->map(fn (object $row): array => ['label' => $row->label, 'total' => (int) $row->total])
            ->all();

        $statusLabels = $this->statusLabels();

        return [
            'rangeLabel' => $this->rangeLabel(),
            'totalRequests' => (int) (clone $query)->count(),
            'totalNights' => (int) (clone $query)->sum('nights'),
            'pendingRequests' => (int) ($statusCounts['pending'] ?? 0),
            'approvedRequests' => (int) ($statusCounts['approved'] ?? 0),
            'statusBreakdown' => collect($statusLabels)
                ->map(fn (string $label, string $key): array => ['label' => $label, 'total' => (int) ($statusCounts[$key] ?? 0)])
                ->values()
                ->all(),
            'dormitoryBreakdown' => $dormitoryCounts,
        ];
    }

    public function table(Table $table): Table
    {
        return $table
            ->query($this->getFilteredQuery())
            ->columns([
                TextColumn::make('guest_first_name')
                    ->label('میهمان')
                    ->state(fn (GuestRequest $record): string => $record->guest_first_name.' '.$record->guest_last_name),
                TextColumn::make('host_student_number')->label('شمارهٔ میزبان'),
                TextColumn::make('guest_university')->label('دانشگاه')->placeholder('—'),
                TextColumn::make('guest_national_id')
                    ->label('کد ملی')
                    ->formatStateUsing(fn (?string $state): string => Masker::nationalId($state)),
                TextColumn::make('guest_phone')
                    ->label('شمارهٔ همراه')
                    ->formatStateUsing(fn (?string $state): string => Masker::phone($state)),
                TextColumn::make('nights')->label('شب'),
                TextColumn::make('arrival_date')
                    ->label('تاریخ ورود')
                    ->formatStateUsing(fn ($state): ?string => JalaliDate::format($state))
                    ->sortable(),
                TextColumn::make('assignment.dormitory.name')->label('خوابگاه')->placeholder('—'),
                TextColumn::make('status')
                    ->label('وضعیت')
                    ->formatStateUsing(fn (string $state): string => $this->statusLabels()[$state] ?? $state)
                    ->badge(),
            ])
            ->defaultSort('created_at', 'desc')
            ->paginated([10, 25, 50])
            ->headerActions([
                $this->makeExportAction(GuestRequestsExporter::class, 'درخواست‌های میهمان'),
            ])
            ->emptyStateHeading('درخواست میهمانی در این بازه پیدا نشد')
            ->emptyStateDescription('بازهٔ تاریخ را تغییر دهید.');
    }

    protected function getFilteredQuery(): Builder
    {
        [$start, $end] = $this->reportRange();

        return GuestRequest::query()
            ->whereBetween('guest_requests.created_at', [$start, $end])
            ->with([
                'host:id,student_number',
                'assignment:id,guest_request_id,dormitory_id',
                'assignment.dormitory:id,name',
            ]);
    }

    private function baseQuery(): \Illuminate\Database\Query\Builder
    {
        [$start, $end] = $this->reportRange();

        return DB::table('guest_requests')
            ->whereBetween('guest_requests.created_at', [$start, $end]);
    }

    /**
     * @return array<string, string>
     */
    private function statusLabels(): array
    {
        return [
            'pending' => 'در انتظار بررسی',
            'assigned' => 'تخصیص‌یافته',
            'approved' => 'تأییدشده',
            'rejected' => 'ردشده',
        ];
    }
}
