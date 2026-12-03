<?php

namespace App\Filament\Pages\Reports;

use App\Filament\Reports\Exporters\TicketsExporter;
use App\Filament\Support\Reports\BaseReportPage;
use App\Models\Category;
use App\Models\Ticket;
use App\Support\JalaliDate;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

class TicketsReport extends BaseReportPage
{
    protected static ?string $slug = 'reports/tickets';

    protected static ?string $navigationLabel = 'تیکت‌ها';

    protected static ?string $title = 'گزارش تیکت‌ها';

    protected static string|\BackedEnum|null $navigationIcon = Heroicon::OutlinedTicket;

    protected string $view = 'filament.pages.reports.tickets';

    public string $categoryId = '';

    public string $status = '';

    /**
     * @var array<int, string>
     */
    protected array $reportFilterProperties = ['categoryId', 'status'];

    /**
     * @return array{title: string, view: string}
     */
    protected function helpContent(): array
    {
        return ['title' => 'راهنمای گزارش تیکت‌ها', 'view' => 'filament.help.reports.tickets'];
    }

    /**
     * @return array<string, mixed>
     */
    public function getViewData(): array
    {
        $query = $this->baseQuery();
        $typeCounts = (clone $query)->selectRaw('type, COUNT(*) as total')->groupBy('type')->pluck('total', 'type');
        $statusCounts = (clone $query)->selectRaw('status, COUNT(*) as total')->groupBy('status')->pluck('total', 'status');

        $categoryCounts = (clone $query)
            ->join('categories', 'categories.id', '=', 'tickets.category_id')
            ->leftJoin('categories as parent_categories', 'parent_categories.id', '=', 'categories.parent_id')
            ->selectRaw('categories.name as child_name, parent_categories.name as parent_name, COUNT(*) as total')
            ->groupBy('categories.id', 'categories.name', 'parent_categories.name')
            ->orderByDesc('total')
            ->limit(12)
            ->get();

        $typeLabels = $this->typeLabels();
        $statusLabels = $this->statusLabels();

        $averageHours = $this->averageFirstReplyHours();

        return [
            'categories' => $this->categoryOptions(),
            'rangeLabel' => $this->rangeLabel(),
            'totalTickets' => (int) (clone $query)->count(),
            'openTickets' => (int) ($statusCounts['open'] ?? 0),
            'answeredTickets' => (int) ($statusCounts['answered'] ?? 0),
            'closedTickets' => (int) ($statusCounts['closed'] ?? 0),
            'staleOpenTickets' => (int) (clone $query)
                ->where('tickets.status', 'open')
                ->where('tickets.created_at', '<=', now()->subDays(7))
                ->count(),
            'averageFirstReplyHours' => $averageHours,
            'averageFirstReplyLabel' => $averageHours === null ? '—' : number_format($averageHours, 1).' ساعت',
            'typeBreakdown' => collect($typeLabels)
                ->map(fn (string $label, string $key): array => ['label' => $label, 'total' => (int) ($typeCounts[$key] ?? 0)])
                ->values()
                ->all(),
            'statusBreakdown' => collect($statusLabels)
                ->map(fn (string $label, string $key): array => ['label' => $label, 'total' => (int) ($statusCounts[$key] ?? 0)])
                ->values()
                ->all(),
            'categoryBreakdown' => $categoryCounts
                ->map(fn (object $row): array => [
                    'label' => filled($row->parent_name) ? $row->parent_name.' / '.$row->child_name : $row->child_name,
                    'total' => (int) $row->total,
                ])
                ->all(),
        ];
    }

    public function table(Table $table): Table
    {
        return $table
            ->query($this->getFilteredQuery())
            ->columns([
                TextColumn::make('user.student_number')->label('شمارهٔ دانشجویی'),
                TextColumn::make('category_id')
                    ->label('دسته‌بندی')
                    ->formatStateUsing(fn (Ticket $record): string => $record->category?->parent
                        ? $record->category->parent->name.' / '.$record->category->name
                        : (string) $record->category?->name),
                TextColumn::make('type')
                    ->label('گونه')
                    ->formatStateUsing(fn (string $state): string => $this->typeLabels()[$state] ?? $state)
                    ->badge(),
                TextColumn::make('title')->label('عنوان')->limit(40),
                TextColumn::make('status')
                    ->label('وضعیت')
                    ->formatStateUsing(fn (string $state): string => $this->statusLabels()[$state] ?? $state)
                    ->badge(),
                TextColumn::make('created_at')
                    ->label('زمان ثبت')
                    ->formatStateUsing(fn ($state): ?string => JalaliDate::format($state))
                    ->sortable(),
            ])
            ->defaultSort('created_at', 'desc')
            ->paginated([10, 25, 50])
            ->headerActions([
                $this->makeExportAction(TicketsExporter::class, 'تیکت‌ها'),
            ])
            ->emptyStateHeading('تیکتی در این بازه پیدا نشد')
            ->emptyStateDescription('بازهٔ تاریخ یا فیلترها را تغییر دهید.');
    }

    protected function getFilteredQuery(): Builder
    {
        [$start, $end] = $this->reportRange();

        return Ticket::query()
            ->whereBetween('tickets.created_at', [$start, $end])
            ->when($this->categoryId !== '', fn (Builder $query) => $query->where('tickets.category_id', (int) $this->categoryId))
            ->when($this->status !== '', fn (Builder $query) => $query->where('tickets.status', $this->status))
            ->with(['user:id,student_number', 'category:id,name,parent_id', 'category.parent:id,name']);
    }

    private function baseQuery(): \Illuminate\Database\Query\Builder
    {
        [$start, $end] = $this->reportRange();

        return DB::table('tickets')
            ->whereBetween('tickets.created_at', [$start, $end])
            ->when($this->categoryId !== '', fn ($query) => $query->where('tickets.category_id', (int) $this->categoryId))
            ->when($this->status !== '', fn ($query) => $query->where('tickets.status', $this->status));
    }

    private function averageFirstReplyHours(): ?float
    {
        $firstReplies = DB::table('ticket_replies')
            ->join('users', 'users.id', '=', 'ticket_replies.user_id')
            ->where('users.role', 'admin')
            ->selectRaw('ticket_replies.ticket_id, MIN(ticket_replies.created_at) as first_reply_at')
            ->groupBy('ticket_replies.ticket_id');

        $expression = DB::connection()->getDriverName() === 'sqlite'
            ? "AVG((strftime('%s', first_replies.first_reply_at) - strftime('%s', tickets.created_at)) / 3600.0)"
            : 'AVG(TIMESTAMPDIFF(SECOND, tickets.created_at, first_replies.first_reply_at) / 3600)';

        $hours = (clone $this->baseQuery())
            ->joinSub($firstReplies, 'first_replies', fn ($join) => $join->on('first_replies.ticket_id', '=', 'tickets.id'))
            ->selectRaw($expression.' as hours')
            ->first()?->hours;

        return $hours === null ? null : round((float) $hours, 1);
    }

    /**
     * @return array<string, string>
     */
    private function categoryOptions(): array
    {
        return Category::query()
            ->with('parent:id,name')
            ->orderBy('name')
            ->get()
            ->mapWithKeys(fn (Category $category): array => [
                $category->id => $category->parent ? $category->parent->name.' / '.$category->name : $category->name,
            ])
            ->all();
    }

    /**
     * @return array<string, string>
     */
    private function typeLabels(): array
    {
        return [
            'problem' => 'گزارش مشکل',
            'criticism' => 'انتقاد',
            'suggestion' => 'پیشنهاد',
            'comment' => 'نظر',
        ];
    }

    /**
     * @return array<string, string>
     */
    private function statusLabels(): array
    {
        return [
            'open' => 'باز',
            'answered' => 'پاسخ‌داده‌شده',
            'closed' => 'بسته',
        ];
    }

    /**
     * @return array<string, string>
     */
    protected function exportFilters(): array
    {
        return [
            ...parent::exportFilters(),
            'دسته‌بندی' => $this->categoryId !== '' ? (string) ($this->categoryOptions()[(int) $this->categoryId] ?? '') : 'همه',
            'وضعیت' => $this->status !== '' ? ($this->statusLabels()[$this->status] ?? $this->status) : 'همه',
        ];
    }
}
