<?php

namespace App\Contracts;

use App\Models\Notification;

interface NotificationChannel
{
    public function deliver(Notification $notification): void;
}
