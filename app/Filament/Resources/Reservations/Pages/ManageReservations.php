<?php

namespace App\Filament\Resources\Reservations\Pages;

use App\Filament\Resources\Reservations\ReservationResource;
use App\Filament\Support\HelpActionPage;

class ManageReservations extends HelpActionPage
{
    protected static string $resource = ReservationResource::class;

    protected function helpContent(): array
    {
        return ['title' => 'راهنمای رزروها', 'view' => 'filament.help.reservations'];
    }
}
