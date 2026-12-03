<?php

namespace App\Console\Commands;

use App\Enums\NotificationType;
use App\Models\Notification;
use App\Models\Team;
use App\Models\Tournament;
use App\Services\ActivityLogger;
use App\Services\NotificationService;
use Illuminate\Console\Command;

class RemindTournamentRegistrationClosing extends Command
{
    protected $signature = 'tournaments:remind-registration-closing';

    protected $description = 'ارسال یک‌بارهٔ هشدار پایان مهلت ثبت‌نام مسابقات به سرگروه‌های تیم‌های ناتمام';

    public function handle(NotificationService $notifications, ActivityLogger $activityLogger): int
    {
        $now = now(Tournament::TIMEZONE);
        $sent = 0;

        $tournaments = Tournament::query()
            ->where('status', Tournament::STATUS_REGISTRATION_OPEN)
            ->whereBetween('registration_closes_at', [$now, $now->copy()->addDay()])
            ->get();

        foreach ($tournaments as $tournament) {
            $captains = Team::query()
                ->where('tournament_id', $tournament->id)
                ->whereIn('status', [Team::STATUS_DRAFT, Team::STATUS_NEEDS_CHANGES, Team::STATUS_PENDING])
                ->with('captain')
                ->get()
                ->pluck('captain')
                ->filter()
                ->unique('id');

            $tournamentSent = 0;

            foreach ($captains as $captain) {
                if ($this->alreadyReminded($tournament, $captain->id)) {
                    continue;
                }

                $notifications->notifyTournamentRegistrationClosing($tournament, $captain);
                $tournamentSent++;
                $sent++;
            }

            if ($tournamentSent > 0) {
                $activityLogger->log('tournament.registration_reminder_sent', $tournament, [
                    'notified_captains' => $tournamentSent,
                ]);
            }
        }

        $this->info("{$sent} هشدار پایان مهلت ثبت‌نام ارسال شد.");

        return self::SUCCESS;
    }

    private function alreadyReminded(Tournament $tournament, int $userId): bool
    {
        return Notification::query()
            ->where('user_id', $userId)
            ->where('type', NotificationType::TournamentRegistrationClosing)
            ->get()
            ->contains(fn (Notification $notification): bool => (int) ($notification->data['tournament_id'] ?? 0) === $tournament->id);
    }
}
