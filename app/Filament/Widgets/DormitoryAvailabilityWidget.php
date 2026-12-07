<?php

namespace App\Filament\Widgets;

use App\Models\Dormitory;
use App\Services\GuestAvailabilityService;
use App\Support\JalaliDate;
use Filament\Widgets\Widget;
use Illuminate\Support\Carbon;

class DormitoryAvailabilityWidget extends Widget
{
    protected string $view = 'filament.widgets.dormitory-availability';

    protected int|string|array $columnSpan = 'full';

    protected static bool $isLazy = false;

    public static function canView(): bool
    {
        return auth()->user()?->can('dormitories.view') ?? false;
    }

    /**
     * @return array{days: int, dormitories: array<int, array{name: string, capacity: int, days: array<int, array{date: string, weekday_label: string, occupied: int, remaining: int, is_full: bool}>}>}
     */
    protected function getViewData(): array
    {
        $availability = app(GuestAvailabilityService::class);
        $from = $availability->today();
        $days = $availability->windowDays();

        $dormitories = Dormitory::query()
            ->where('is_active', true)
            ->orderBy('name')
            ->get()
            ->map(fn (Dormitory $dormitory): array => [
                'name' => $dormitory->name,
                'capacity' => $dormitory->capacity,
                'days' => collect($availability->availability($dormitory, $from, $days))
                    ->map(fn (array $day): array => [
                        ...$day,
                        'date' => JalaliDate::format(Carbon::parse($day['date']), 'Y/m/d'),
                    ])
                    ->all(),
            ])
            ->all();

        return ['days' => $days, 'dormitories' => $dormitories];
    }
}
