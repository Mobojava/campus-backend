<?php

namespace App\Services;

use App\Enums\NotificationType;
use App\Models\Announcement;
use App\Models\Notification;
use App\Models\User;
use App\Support\NotificationSettings;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

class AnnouncementService
{
    public function __construct(private readonly NotificationService $notifications) {}

    /**
     * @param  array<int, int|string>  $userIds
     */
    public function send(User $sender, string $title, string $body, string $audience, array $userIds = []): Announcement
    {
        $audience = $audience === 'selected' ? 'selected' : 'all';

        $recipients = User::query()
            ->where('role', 'student')
            ->where('status', 'active')
            ->when(
                $audience === 'selected',
                fn ($query) => $query->whereIn('id', array_map('intval', $userIds)),
            );

        return DB::transaction(function () use ($sender, $title, $body, $audience, $recipients): Announcement {
            $announcement = Announcement::create([
                'title' => $title,
                'body' => $body,
                'audience' => $audience,
                'recipients_count' => 0,
                'created_by' => $sender->id,
            ]);

            $sent = 0;

            $recipients->select('id')->chunkById(200, function (Collection $users) use ($announcement, $title, $body, &$sent): void {
                foreach ($users as $user) {
                    $this->notifications->send(
                        $user,
                        NotificationType::Announcement,
                        $title,
                        $body,
                        ['announcement_id' => $announcement->id],
                    );

                    $sent++;
                }
            });

            $announcement->forceFill(['recipients_count' => $sent])->save();

            return $announcement;
        });
    }

    /**
     * Deliver recent all-audience announcements the student has not received yet.
     *
     * @return int Number of backlog notifications created.
     */
    public function deliverBacklogTo(User $user): int
    {
        if ($user->role !== 'student' || $user->status !== 'active') {
            return 0;
        }

        $deliveredAnnouncementIds = Notification::query()
            ->where('user_id', $user->id)
            ->where('type', NotificationType::Announcement->value)
            ->pluck('data')
            ->pluck('announcement_id')
            ->filter()
            ->all();

        $announcements = Announcement::query()
            ->where('audience', 'all')
            ->where('created_at', '>=', now()->subDays(NotificationSettings::backlogDays()))
            ->when(
                $deliveredAnnouncementIds !== [],
                fn ($query) => $query->whereNotIn('id', $deliveredAnnouncementIds),
            )
            ->orderBy('id')
            ->get(['id', 'title', 'body']);

        foreach ($announcements as $announcement) {
            $this->notifications->send(
                $user,
                NotificationType::Announcement,
                $announcement->title,
                $announcement->body,
                ['announcement_id' => $announcement->id],
            );
        }

        return $announcements->count();
    }
}
