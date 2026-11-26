<?php

namespace App\Services;

use App\Enums\NotificationType;
use App\Models\Announcement;
use App\Models\User;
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
}
