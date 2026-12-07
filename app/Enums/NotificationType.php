<?php

namespace App\Enums;

enum NotificationType: string
{
    case TicketReplied = 'ticket_replied';
    case TicketClosed = 'ticket_closed';
    case GuestRequestUpdated = 'guest_request_updated';
    case Announcement = 'announcement';
    case TeamInvitation = 'team_invitation';
    case TeamMemberAccepted = 'team_member_accepted';
    case TeamMemberDeclined = 'team_member_declined';
    case TeamApproved = 'team_approved';
    case TeamNeedsChanges = 'team_needs_changes';
    case TeamRejected = 'team_rejected';
    case TeamMemberRemoved = 'team_member_removed';
    case TournamentRegistrationClosing = 'tournament_registration_closing';
    case MatchSchedulePublished = 'match_schedule_published';
    case MatchTimeChanged = 'match_time_changed';
    case MatchResultRecorded = 'match_result_recorded';
    case PasswordChanged = 'password_changed';
    case LoginAlert = 'login_alert';
    case LogoutAlert = 'logout_alert';

    public function label(): string
    {
        return match ($this) {
            self::TicketReplied => 'پاسخ جدید تیکت',
            self::TicketClosed => 'بسته شدن تیکت',
            self::GuestRequestUpdated => 'به‌روزرسانی درخواست میهمانی',
            self::Announcement => 'اطلاعیه',
            self::TeamInvitation => 'دعوت به تیم مسابقه',
            self::TeamMemberAccepted => 'پذیرش دعوت تیم',
            self::TeamMemberDeclined => 'رد دعوت تیم',
            self::TeamApproved => 'تأیید تیم',
            self::TeamNeedsChanges => 'نیاز تیم به اصلاح',
            self::TeamRejected => 'رد تیم',
            self::TeamMemberRemoved => 'حذف از تیم',
            self::TournamentRegistrationClosing => 'پایان مهلت ثبت‌نام مسابقه',
            self::MatchSchedulePublished => 'انتشار برنامهٔ بازی‌ها',
            self::MatchTimeChanged => 'تغییر زمان بازی',
            self::MatchResultRecorded => 'ثبت نتیجهٔ بازی',
            self::PasswordChanged => 'تغییر گذرواژه',
            self::LoginAlert => 'ورود به حساب',
            self::LogoutAlert => 'خروج از حساب',
        };
    }
}
