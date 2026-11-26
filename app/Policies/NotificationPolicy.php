<?php

namespace App\Policies;

use App\Models\Notification;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class NotificationPolicy
{
    public function view(User $user, Notification $notification): bool|Response
    {
        return $user->id === $notification->user_id
            ? true
            : Response::denyAsNotFound('اعلان موردنظر پیدا نشد.');
    }

    public function markAsRead(User $user, Notification $notification): bool|Response
    {
        return $this->view($user, $notification);
    }
}
