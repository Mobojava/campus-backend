<?php

namespace App\Filament\Widgets;

use App\Filament\Resources\GuestRequests\GuestRequestResource;
use App\Filament\Resources\Reservations\ReservationResource;
use App\Filament\Resources\Tickets\TicketResource;
use App\Filament\Resources\UserReports\UserReportResource;
use App\Models\GuestRequest;
use App\Models\Reservation;
use App\Models\Ticket;
use App\Models\UserReport;
use Filament\Widgets\Widget;

class SystemOverviewReport extends Widget
{
    protected string $view = 'filament.widgets.system-overview-report';

    protected int|string|array $columnSpan = 'full';

    protected static ?int $sort = -10;

    protected static bool $isLazy = false;

    public static function canView(): bool
    {
        $user = auth()->user();

        return $user?->can('dashboard.view')
            && (
                $user->can('tickets.view')
                || $user->can('reservations.view')
                || $user->can('guest_requests.view')
                || $user->can('user_reports.view')
            );
    }

    /**
     * @return array{groups: array<int, array{title: string, icon: string, accent: string, url: string, stats: array<int, array{label: string, value: int, tone: string}>}>}
     */
    protected function getViewData(): array
    {
        $user = auth()->user();

        if (! $user) {
            return ['groups' => []];
        }

        $groups = [];

        if ($user->can('tickets.view')) {
            $groups[] = $this->ticketsGroup();
        }

        if ($user->can('reservations.view')) {
            $groups[] = $this->reservationsGroup();
        }

        if ($user->can('guest_requests.view')) {
            $groups[] = $this->guestRequestsGroup();
        }

        if ($user->can('user_reports.view')) {
            $groups[] = $this->userReportsGroup();
        }

        return ['groups' => $groups];
    }

    /**
     * @return array{title: string, icon: string, accent: string, url: string, stats: array<int, array{label: string, value: int, tone: string}>}
     */
    private function ticketsGroup(): array
    {
        $counts = Ticket::query()
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        return [
            'title' => 'تیکت‌ها',
            'icon' => 'heroicon-o-chat-bubble-left-right',
            'accent' => 'warning',
            'url' => TicketResource::getUrl('index'),
            'stats' => [
                ['label' => 'تیکت‌های باز', 'value' => (int) ($counts['open'] ?? 0), 'tone' => 'warning'],
                ['label' => 'پاسخ‌داده‌شده', 'value' => (int) ($counts['answered'] ?? 0), 'tone' => 'primary'],
                ['label' => 'بسته', 'value' => (int) ($counts['closed'] ?? 0), 'tone' => 'success'],
                ['label' => 'کل تیکت‌ها', 'value' => (int) $counts->sum(), 'tone' => 'gray'],
            ],
        ];
    }

    /**
     * @return array{title: string, icon: string, accent: string, url: string, stats: array<int, array{label: string, value: int, tone: string}>}
     */
    private function reservationsGroup(): array
    {
        $today = today()->toDateString();

        $counts = Reservation::query()
            ->selectRaw(
                'SUM(CASE WHEN is_active = 1 AND reserve_date = ? THEN 1 ELSE 0 END) as today,
                 SUM(CASE WHEN is_active = 1 AND reserve_date > ? THEN 1 ELSE 0 END) as upcoming,
                 SUM(CASE WHEN is_active = 1 THEN 1 ELSE 0 END) as active,
                 SUM(CASE WHEN is_active IS NULL THEN 1 ELSE 0 END) as cancelled',
                [$today, $today],
            )
            ->first();

        return [
            'title' => 'رزروها',
            'icon' => 'heroicon-o-calendar-days',
            'accent' => 'primary',
            'url' => ReservationResource::getUrl('index'),
            'stats' => [
                ['label' => 'رزروهای امروز', 'value' => (int) ($counts?->today ?? 0), 'tone' => 'primary'],
                ['label' => 'آینده', 'value' => (int) ($counts?->upcoming ?? 0), 'tone' => 'success'],
                ['label' => 'کل فعال', 'value' => (int) ($counts?->active ?? 0), 'tone' => 'gray'],
                ['label' => 'لغوشده', 'value' => (int) ($counts?->cancelled ?? 0), 'tone' => 'danger'],
            ],
        ];
    }

    /**
     * @return array{title: string, icon: string, accent: string, url: string, stats: array<int, array{label: string, value: int, tone: string}>}
     */
    private function guestRequestsGroup(): array
    {
        $counts = GuestRequest::query()
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        return [
            'title' => 'درخواست‌های میهمانی',
            'icon' => 'heroicon-o-building-office-2',
            'accent' => 'success',
            'url' => GuestRequestResource::getUrl('index'),
            'stats' => [
                ['label' => 'در انتظار بررسی', 'value' => (int) ($counts['pending'] ?? 0), 'tone' => 'warning'],
                ['label' => 'تخصیص‌یافته', 'value' => (int) ($counts['assigned'] ?? 0), 'tone' => 'primary'],
                ['label' => 'تأییدشده', 'value' => (int) ($counts['approved'] ?? 0), 'tone' => 'success'],
                ['label' => 'ردشده', 'value' => (int) ($counts['rejected'] ?? 0), 'tone' => 'danger'],
            ],
        ];
    }

    /**
     * @return array{title: string, icon: string, accent: string, url: string, stats: array<int, array{label: string, value: int, tone: string}>}
     */
    private function userReportsGroup(): array
    {
        $counts = UserReport::query()
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        return [
            'title' => 'گزارش‌های تخلف',
            'icon' => 'heroicon-o-shield-exclamation',
            'accent' => 'danger',
            'url' => UserReportResource::getUrl('index'),
            'stats' => [
                ['label' => 'در انتظار بررسی', 'value' => (int) ($counts['pending'] ?? 0), 'tone' => 'warning'],
                ['label' => 'در حال بررسی', 'value' => (int) ($counts['in_review'] ?? 0), 'tone' => 'primary'],
                ['label' => 'رسیدگی‌شده', 'value' => (int) ($counts['resolved'] ?? 0), 'tone' => 'success'],
                ['label' => 'ردشده', 'value' => (int) ($counts['dismissed'] ?? 0), 'tone' => 'danger'],
            ],
        ];
    }
}
