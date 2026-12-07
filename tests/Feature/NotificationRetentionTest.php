<?php

namespace Tests\Feature;

use App\Models\Notification;
use App\Models\Setting;
use App\Models\User;
use App\Services\AnnouncementService;
use App\Services\NotificationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class NotificationRetentionTest extends TestCase
{
    use RefreshDatabase;

    public function test_backlog_delivers_only_announcements_inside_the_retention_window(): void
    {
        $admin = User::factory()->admin()->create();
        $announcements = app(AnnouncementService::class);

        $announcements->send($admin, 'اطلاعیهٔ قدیمی', 'متن قدیمی.', 'all')
            ->forceFill(['created_at' => now()->subDays(60)])
            ->save();

        $recent = $announcements->send($admin, 'اطلاعیهٔ تازه', 'متن تازه.', 'all');

        $student = User::factory()->create();
        $this->enableNotificationsFor($student);

        $this->assertSame(1, $announcements->deliverBacklogTo($student));
        $this->assertSame(
            [$recent->id],
            $student->notifications()->get()
                ->map(fn (Notification $notification): int => $notification->data['announcement_id'])
                ->all(),
        );
    }

    public function test_backlog_stays_capped_to_thirty_days_when_pruning_is_disabled(): void
    {
        $admin = User::factory()->admin()->create();
        $announcements = app(AnnouncementService::class);
        $this->setRetentionDays('0');

        $announcements->send($admin, 'اطلاعیهٔ قدیمی', 'متن قدیمی.', 'all')
            ->forceFill(['created_at' => now()->subDays(60)])
            ->save();

        $announcements->send($admin, 'اطلاعیهٔ تازه', 'متن تازه.', 'all');

        $student = User::factory()->create();
        $this->enableNotificationsFor($student);

        $this->assertSame(1, $announcements->deliverBacklogTo($student));
        $this->assertSame('اطلاعیهٔ تازه', $student->notifications()->sole()->title);
    }

    public function test_pruning_deletes_all_notifications_older_than_retention(): void
    {
        $this->setRetentionDays('1');
        $user = User::factory()->create();

        $oldUnread = Notification::factory()->for($user)->create();
        $oldUnread->forceFill(['created_at' => now()->subHours(25)])->save();

        $oldRead = Notification::factory()->read()->for($user)->create();
        $oldRead->forceFill(['created_at' => now()->subHours(25)])->save();

        $recentRead = Notification::factory()->read()->for($user)->create();
        $recentUnread = Notification::factory()->for($user)->create();

        $this->assertSame(2, (new Notification)->pruneAll());

        $this->assertModelMissing($oldUnread);
        $this->assertModelMissing($oldRead);
        $this->assertModelExists($recentRead);
        $this->assertModelExists($recentUnread);
    }

    public function test_login_prunes_expired_notifications_without_the_scheduler(): void
    {
        $this->setRetentionDays('1');
        $user = User::factory()->create();
        $this->enableNotificationsFor($user);

        $expired = Notification::factory()->for($user)->create();
        $expired->forceFill(['created_at' => now()->subHours(26)])->save();

        $recent = Notification::factory()->for($user)->create();

        app(NotificationService::class)->notifyLogin($user);

        $this->assertModelMissing($expired);
        $this->assertModelExists($recent);
    }

    public function test_pruning_is_disabled_when_retention_is_zero(): void
    {
        $this->setRetentionDays('0');

        $oldUnread = Notification::factory()->for(User::factory())->create();
        $oldUnread->forceFill(['created_at' => now()->subDays(90)])->save();

        $this->assertSame(0, (new Notification)->pruneAll());
        $this->assertModelExists($oldUnread);
    }

    private function setRetentionDays(string $days): void
    {
        Setting::query()->updateOrCreate(
            ['key' => 'notification_retention_days'],
            ['value' => $days],
        );
    }
}
