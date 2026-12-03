<?php

namespace App\Filament\Widgets;

use App\Models\Team;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class TournamentTeamsStatusWidget extends StatsOverviewWidget
{
    protected static ?int $sort = 5;

    public static function canView(): bool
    {
        return auth()->user()?->can('teams.view') ?? false;
    }

    protected function getStats(): array
    {
        $counts = Team::query()
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        return [
            Stat::make('تیم‌های در انتظار بررسی', $counts[Team::STATUS_PENDING] ?? 0)
                ->description('صف بررسی مسابقات')
                ->color('warning'),
            Stat::make('تیم‌های تأییدشده', $counts[Team::STATUS_APPROVED] ?? 0)
                ->description('تأییدشده در همهٔ مسابقات')
                ->color('success'),
            Stat::make('نیاز به اصلاح', $counts[Team::STATUS_NEEDS_CHANGES] ?? 0)
                ->description('در انتظار ویرایش سرگروه')
                ->color('info'),
            Stat::make('پیش‌نویس', $counts[Team::STATUS_DRAFT] ?? 0)
                ->description('ثبت‌شده و ارسال‌نشده')
                ->color('gray'),
            Stat::make('ردشده یا انصراف', ($counts[Team::STATUS_REJECTED] ?? 0) + ($counts[Team::STATUS_WITHDRAWN] ?? 0))
                ->description('تیم‌های خارج از مسابقه')
                ->color('danger'),
        ];
    }
}
