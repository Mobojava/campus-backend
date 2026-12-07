<?php

namespace App\Enums;

enum NotificationChannel: string
{
    case Ticket = 'ticket';
    case GuestRequest = 'guest_request';
    case Announcement = 'announcement';
    case Tournament = 'tournament';
    case Account = 'account';

    public function label(): string
    {
        return match ($this) {
            self::Ticket => 'تیکت پشتیبانی',
            self::GuestRequest => 'درخواست مهمانی',
            self::Announcement => 'اطلاعیه‌ها',
            self::Tournament => 'مسابقات و تیم‌ها',
            self::Account => 'امنیت حساب',
        };
    }

    public function description(): string
    {
        return match ($this) {
            self::Ticket => 'پاسخ جدید و بسته‌شدن تیکت‌ها',
            self::GuestRequest => 'تغییر وضعیت درخواست میهمانی',
            self::Announcement => 'اطلاعیه‌های مدیریت دانشگاه',
            self::Tournament => 'دعوت تیم، تأیید، برنامه و نتایج بازی‌ها',
            self::Account => 'ورود، خروج و تغییر گذرواژه',
        };
    }

    public static function forType(NotificationType $type): self
    {
        return match ($type) {
            NotificationType::TicketReplied,
            NotificationType::TicketClosed => self::Ticket,
            NotificationType::GuestRequestUpdated => self::GuestRequest,
            NotificationType::Announcement => self::Announcement,
            NotificationType::TeamInvitation,
            NotificationType::TeamMemberAccepted,
            NotificationType::TeamMemberDeclined,
            NotificationType::TeamApproved,
            NotificationType::TeamNeedsChanges,
            NotificationType::TeamRejected,
            NotificationType::TeamMemberRemoved,
            NotificationType::TournamentRegistrationClosing,
            NotificationType::MatchSchedulePublished,
            NotificationType::MatchTimeChanged,
            NotificationType::MatchResultRecorded => self::Tournament,
            NotificationType::PasswordChanged,
            NotificationType::LoginAlert,
            NotificationType::LogoutAlert => self::Account,
        };
    }

    /**
     * @return array<int, string>
     */
    public static function values(): array
    {
        return array_map(fn (self $channel) => $channel->value, self::cases());
    }
}
