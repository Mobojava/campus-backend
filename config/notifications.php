<?php

return [

    /*
    |--------------------------------------------------------------------------
    | External Notification Channels
    |--------------------------------------------------------------------------
    |
    | In-app notifications are always stored in the notifications table. Any
    | class listed here must implement App\Contracts\NotificationChannel
    | and is called after the in-app record has been persisted. A future
    | push provider (for example FCM) can be added without changing the
    | services or controllers that create notifications.
    |
    */

    'channels' => [
        // App\Services\Notifications\FcmChannel::class,
    ],

];
