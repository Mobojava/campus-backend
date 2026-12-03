<?php

namespace App\Services;

use App\Contracts\NotificationChannel;
use App\Enums\NotificationType;
use App\Models\GuestRequest;
use App\Models\Notification;
use App\Models\Team;
use App\Models\TeamMember;
use App\Models\Ticket;
use App\Models\Tournament;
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

    public function notifyTeamInvitation(TeamMember $member): void
    {
        $team = $member->team;
        $member->loadMissing('user', 'team.tournament');

        if ($team === null || $member->user === null) {
            return;
        }

        $this->send(
            $member->user,
            NotificationType::TeamInvitation,
            'دعوت به تیم مسابقه',
            'تیم «'.$team->name.'» در مسابقهٔ «'.$team->tournament->name.'» شما را به عضویت دعوت کرده است.',
            ['team_id' => $team->id, 'tournament_id' => $team->tournament_id, 'member_id' => $member->id],
        );
    }

    public function notifyTeamInvitationResponse(TeamMember $member, bool $accepted): void
    {
        $member->loadMissing('user', 'team.captain', 'team.tournament');
        $captain = $member->team?->captain;

        if ($captain === null || $member->user === null) {
            return;
        }

        $this->send(
            $captain,
            $accepted ? NotificationType::TeamMemberAccepted : NotificationType::TeamMemberDeclined,
            $accepted ? 'پذیرش دعوت تیم' : 'رد دعوت تیم',
            $accepted
                ? $member->user->first_name.' دعوت عضویت در تیم «'.$member->team->name.'» را پذیرفت.'
                : $member->user->first_name.' دعوت عضویت در تیم «'.$member->team->name.'» را رد کرد.',
            ['team_id' => $member->team_id, 'tournament_id' => $member->tournament_id],
        );
    }

    public function notifyTeamApproved(Team $team): void
    {
        $this->notifyTeamCaptain(
            $team,
            NotificationType::TeamApproved,
            'تیم شما تأیید شد',
            'تیم شما در مسابقهٔ «'.$team->tournament->name.'» تأیید شد.',
        );
    }

    public function notifyTeamNeedsChanges(Team $team): void
    {
        $this->notifyTeamCaptain(
            $team,
            NotificationType::TeamNeedsChanges,
            'تیم شما نیاز به اصلاح دارد',
            'تیم شما در مسابقهٔ «'.$team->tournament->name.'» نیاز به اصلاح دارد. دلیل در صفحهٔ تیم نمایش داده می‌شود.',
        );
    }

    public function notifyTeamRejected(Team $team): void
    {
        $this->notifyTeamCaptain(
            $team,
            NotificationType::TeamRejected,
            'تیم شما رد شد',
            'تیم شما در مسابقهٔ «'.$team->tournament->name.'» رد شد. دلیل در صفحهٔ تیم نمایش داده می‌شود.',
        );
    }

    public function notifyTeamMemberRemoved(TeamMember $member): void
    {
        $member->loadMissing('user', 'team.tournament');

        if ($member->user === null || $member->team === null) {
            return;
        }

        $this->send(
            $member->user,
            NotificationType::TeamMemberRemoved,
            'حذف از تیم',
            'شما از تیم «'.$member->team->name.'» در مسابقهٔ «'.$member->team->tournament->name.'» حذف شدید.',
            ['team_id' => $member->team_id, 'tournament_id' => $member->tournament_id],
        );
    }

    public function notifyTournamentRegistrationClosing(Tournament $tournament, User $captain): void
    {
        $this->send(
            $captain,
            NotificationType::TournamentRegistrationClosing,
            'پایان مهلت ثبت‌نام مسابقه',
            'مهلت ثبت‌نام مسابقهٔ «'.$tournament->name.'» تا ۲۴ ساعت آینده پایان می‌یابد.',
            ['tournament_id' => $tournament->id],
        );
    }

    private function notifyTeamCaptain(Team $team, NotificationType $type, string $title, string $body): void
    {
        $team->loadMissing('captain', 'tournament');
        $captain = $team->captain;

        if ($captain === null) {
            return;
        }

        $this->send($captain, $type, $title, $body, ['team_id' => $team->id, 'tournament_id' => $team->tournament_id]);
    }
}
