<?php

namespace App\Filament\Pages\Reports;

use App\Filament\Reports\Exporters\UsersExporter;
use App\Filament\Support\Reports\BaseReportPage;
use App\Models\User;
use App\Support\JalaliDate;
use App\Support\Reports\Masker;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

class UsersReport extends BaseReportPage
{
    protected static ?string $slug = 'reports/users';

    protected static ?string $navigationLabel = 'کاربران';

    protected static ?string $title = 'گزارش کاربران';

    protected static string|\BackedEnum|null $navigationIcon = Heroicon::OutlinedUsers;

    protected string $view = 'filament.pages.reports.users';

    /**
     * @return array{title: string, view: string}
     */
    protected function helpContent(): array
    {
        return ['title' => 'راهنمای گزارش کاربران', 'view' => 'filament.help.reports.users'];
    }

    /**
     * @return array<string, mixed>
     */
    public function getViewData(): array
    {
        $query = $this->baseQuery();

        $statusCounts = (clone $query)
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        $averageHours = $this->averageApprovalHours();

        $statusLabels = $this->statusLabels();

        return [
            'rangeLabel' => $this->rangeLabel(),
            'totalSignups' => (int) (clone $query)->count(),
            'pendingUsers' => (int) ($statusCounts['pending'] ?? 0),
            'activeUsers' => (int) ($statusCounts['active'] ?? 0),
            'rejectedUsers' => (int) ($statusCounts['rejected'] ?? 0),
            'disabledUsers' => (int) ($statusCounts['disabled'] ?? 0),
            'averageApprovalHours' => $averageHours,
            'averageApprovalLabel' => $averageHours === null ? '—' : number_format($averageHours, 1).' ساعت',
            'statusBreakdown' => collect($statusLabels)
                ->map(fn (string $label, string $key): array => ['label' => $label, 'total' => (int) ($statusCounts[$key] ?? 0)])
                ->values()
                ->all(),
        ];
    }

    public function table(Table $table): Table
    {
        return $table
            ->query($this->getFilteredQuery())
            ->columns([
                TextColumn::make('student_number')->label('شمارهٔ دانشجویی'),
                TextColumn::make('first_name')
                    ->label('نام')
                    ->state(fn (User $record): string => trim($record->first_name.' '.$record->last_name)),
                TextColumn::make('national_id')
                    ->label('کد ملی')
                    ->formatStateUsing(fn (?string $state): string => Masker::nationalId($state)),
                TextColumn::make('phone')
                    ->label('شمارهٔ همراه')
                    ->formatStateUsing(fn (?string $state): string => Masker::phone($state)),
                TextColumn::make('status')
                    ->label('وضعیت')
                    ->formatStateUsing(fn (string $state): string => $this->statusLabels()[$state] ?? $state)
                    ->badge(),
                TextColumn::make('created_at')
                    ->label('زمان ثبت‌نام')
                    ->formatStateUsing(fn ($state): ?string => JalaliDate::format($state, 'Y/m/d H:i'))
                    ->sortable(),
                TextColumn::make('approved_at')
                    ->label('زمان تأیید')
                    ->formatStateUsing(fn ($state): ?string => JalaliDate::format($state, 'Y/m/d H:i'))
                    ->placeholder('—')
                    ->sortable(),
            ])
            ->defaultSort('created_at', 'desc')
            ->paginated([10, 25, 50])
            ->headerActions([
                $this->makeExportAction(UsersExporter::class, 'کاربران'),
            ])
            ->emptyStateHeading('کاربری در این بازه ثبت‌نام نکرده است')
            ->emptyStateDescription('بازهٔ تاریخ را تغییر دهید.');
    }

    protected function getFilteredQuery(): Builder
    {
        [$start, $end] = $this->reportRange();

        return User::query()
            ->where('users.role', 'student')
            ->whereBetween('users.created_at', [$start, $end]);
    }

    private function baseQuery(): \Illuminate\Database\Query\Builder
    {
        [$start, $end] = $this->reportRange();

        return DB::table('users')
            ->where('users.role', 'student')
            ->whereBetween('users.created_at', [$start, $end]);
    }

    private function averageApprovalHours(): ?float
    {
        $expression = DB::connection()->getDriverName() === 'sqlite'
            ? "AVG((strftime('%s', approved_at) - strftime('%s', created_at)) / 3600.0)"
            : 'AVG(TIMESTAMPDIFF(SECOND, created_at, approved_at) / 3600)';

        $hours = (clone $this->baseQuery())
            ->whereNotNull('users.approved_at')
            ->selectRaw($expression.' as hours')
            ->value('hours');

        return $hours === null ? null : round((float) $hours, 1);
    }

    /**
     * @return array<string, string>
     */
    private function statusLabels(): array
    {
        return [
            'pending' => 'در انتظار تأیید',
            'active' => 'فعال',
            'rejected' => 'ردشده',
            'disabled' => 'غیرفعال',
        ];
    }
}
