<?php

namespace Tests\Feature;

use App\Enums\NotificationType;
use App\Filament\Resources\Announcements\AnnouncementResource;
use App\Filament\Resources\Announcements\Pages\ManageAnnouncements;
use App\Models\ActivityLog;
use App\Models\Announcement;
use App\Models\Notification;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class AnnouncementPanelTest extends TestCase
{
    use RefreshDatabase;

    public function test_announcement_is_sent_only_to_active_students(): void
    {
        $admin = $this->admin();
        $first = User::factory()->create();
        $second = User::factory()->create();
        $this->enableNotificationsFor($first, $second);
        User::factory()->create(['status' => 'disabled']);
        User::factory()->pending()->create();

        $this->actingAs($admin);

        Livewire::test(ManageAnnouncements::class)
            ->callAction('create', data: [
                'title' => 'اطلاعیهٔ آزمایشی',
                'body' => 'متن اطلاعیه برای دانشجویان فعال.',
                'audience' => 'all',
                'confirm_send' => true,
            ]);

        $announcement = Announcement::query()->sole();

        $this->assertSame(2, $announcement->recipients_count);
        $this->assertSame('all', $announcement->audience);
        $this->assertSame($admin->id, $announcement->created_by);

        $recipients = Notification::query()
            ->where('type', NotificationType::Announcement->value)
            ->pluck('user_id')
            ->sort()
            ->values()
            ->all();

        $this->assertSame([$first->id, $second->id], $recipients);

        Notification::query()->each(function (Notification $notification) use ($announcement): void {
            $this->assertSame(['announcement_id' => $announcement->id], $notification->data);
            $this->assertSame('اطلاعیهٔ آزمایشی', $notification->title);
        });

        $this->assertSame(2, ActivityLog::query()->where('action', 'notification.sent')->count());
    }

    public function test_selected_audience_only_notifies_chosen_active_students(): void
    {
        $admin = $this->admin();
        $chosen = User::factory()->create();
        $this->enableNotificationsFor($chosen);
        User::factory()->create();
        $disabled = User::factory()->create(['status' => 'disabled']);

        $this->actingAs($admin);

        Livewire::test(ManageAnnouncements::class)
            ->callAction('create', data: [
                'title' => 'اطلاعیهٔ انتخابی',
                'body' => 'فقط برای یک دانشجو.',
                'audience' => 'selected',
                'user_ids' => [$chosen->id, $disabled->id, $admin->id],
                'confirm_send' => true,
            ]);

        $announcement = Announcement::query()->sole();

        $this->assertSame('selected', $announcement->audience);
        $this->assertSame(1, $announcement->recipients_count);
        $this->assertSame([$chosen->id], Notification::query()->pluck('user_id')->all());
    }

    public function test_announcement_requires_confirmation_before_sending(): void
    {
        $admin = $this->admin();
        User::factory()->create();

        $this->actingAs($admin);

        Livewire::test(ManageAnnouncements::class)
            ->callAction('create', data: [
                'title' => 'اطلاعیهٔ بدون تأیید',
                'body' => 'نباید ارسال شود.',
                'audience' => 'all',
                'confirm_send' => false,
            ])
            ->assertHasFormErrors(['confirm_send']);

        $this->assertDatabaseCount('announcements', 0);
        $this->assertDatabaseCount('notifications', 0);
    }

    public function test_announcement_history_is_read_only(): void
    {
        $admin = $this->admin();
        $announcement = Announcement::factory()->create([
            'created_by' => $admin->id,
            'title' => 'اطلاعیهٔ ثبت‌شده',
        ]);

        $this->assertFalse(AnnouncementResource::canEdit($announcement));
        $this->assertFalse(AnnouncementResource::canDelete($announcement));

        $this->actingAs($admin)
            ->get('/admin/announcements')
            ->assertOk()
            ->assertSee('اطلاعیهٔ ثبت‌شده')
            ->assertSee('ارسال اعلان تازه');
    }

    private function admin(): User
    {
        return User::factory()->admin()->create();
    }
}
