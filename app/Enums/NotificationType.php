<?php

namespace App\Enums;

enum NotificationType: string
{
    case TicketReplied = 'ticket_replied';
    case TicketClosed = 'ticket_closed';
    case GuestRequestUpdated = 'guest_request_updated';
    case Announcement = 'announcement';

    public function label(): string
    {
        return match ($this) {
            self::TicketReplied => 'پاسخ جدید تیکت',
            self::TicketClosed => 'بسته شدن تیکت',
            self::GuestRequestUpdated => 'به‌روزرسانی درخواست میهمانی',
            self::Announcement => 'اطلاعیه',
        };
    }
}
