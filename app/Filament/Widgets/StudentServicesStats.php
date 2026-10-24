<?php

namespace App\Filament\Widgets;

use App\Models\GuestRequest;
use App\Models\Reservation;
use App\Models\Ticket;
use App\Models\User;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class StudentServicesStats extends StatsOverviewWidget
{
    protected function getStats(): array
    {
        return [
            Stat::make("\u{06A9}\u{0627}\u{0631}\u{0628}\u{0631}\u{0627}\u{0646} \u{062F}\u{0631} \u{0627}\u{0646}\u{062A}\u{0638}\u{0627}\u{0631} \u{062A}\u{0627}\u{06CC}\u{06CC}\u{062F}", User::where('status', 'pending')->count()),
            Stat::make("\u{062A}\u{06CC}\u{06A9}\u{062A}\u{200C}\u{0647}\u{0627}\u{06CC} \u{0628}\u{0627}\u{0632}", Ticket::where('status', 'open')->count()),
            Stat::make("\u{0631}\u{0632}\u{0631}\u{0648}\u{0647}\u{0627}\u{06CC} \u{0627}\u{0645}\u{0631}\u{0648}\u{0632}", Reservation::whereDate('reserve_date', today())->where('is_active', true)->count()),
            Stat::make('Pending guest requests', GuestRequest::where('status', 'pending')->count()),
        ];
    }
}
