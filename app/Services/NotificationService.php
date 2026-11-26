<?php

namespace App\Services;

use App\Contracts\NotificationChannel;
use App\Enums\NotificationType;
use App\Models\GuestRequest;
use App\Models\Notification;
use App\Models\Ticket;
use App\Models\User;

class NotificationService
{
    public function send(
        User $recipient,
        NotificationType $type,
        string $title,
        string $body,
        array $data = [],
    ): Notification {
        $notification = Notification::create([
            'user_id' => $recipient->id,
            'type' => $type,
            'title' => $title,
            'body' => $body,
            'data' => $data,
        ]);

        app(ActivityLogger::class)->log('notification.sent', $notification, [
            'type' => $type->value,
            'recipient_id' => $recipient->id,
        ]);

        foreach (config('notifications.channels', []) as $channel) {
            if (is_string($channel) && is_a($channel, NotificationChannel::class, true)) {
                app($channel)->deliver($notification);
            }
        }

        return $notification;
    }

    public function notifyTicketReplied(Ticket $ticket): void
    {
        $owner = $ticket->user;

        if ($owner === null) {
            return;
        }

        $this->send(
            $owner,
            NotificationType::TicketReplied,
            'پاسخ جدید برای تیکت شما',
            'برای تیکت شما پاسخ تازه‌ای ثبت شد. برای مشاهده به برنامه مراجعه کنید.',
            ['ticket_id' => $ticket->id],
        );
    }

    public function notifyTicketClosed(Ticket $ticket): void
    {
        $owner = $ticket->user;

        if ($owner === null) {
            return;
        }

        $this->send(
            $owner,
            NotificationType::TicketClosed,
            'تیکت شما بسته شد',
            'تیکت شما توسط پشتیبانی بسته شد.',
            ['ticket_id' => $ticket->id],
        );
    }

    public function notifyGuestRequestUpdated(GuestRequest $guestRequest): void
    {
        $host = $guestRequest->host;

        if ($host === null) {
            return;
        }

        $body = match ($guestRequest->status) {
            'assigned' => 'درخواست میهمانی شما به خوابگاه تخصیص یافت.',
            'approved' => 'درخواست میهمانی شما تأیید شد.',
            'rejected' => 'درخواست میهمانی شما رد شد.',
            default => 'وضعیت درخواست میهمانی شما به‌روزرسانی شد.',
        };

        $this->send(
            $host,
            NotificationType::GuestRequestUpdated,
            'به‌روزرسانی درخواست میهمانی',
            $body,
            ['guest_request_id' => $guestRequest->id],
        );
    }
}
