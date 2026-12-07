<?php

namespace Tests\Feature;

use App\Enums\NotificationType;
use App\Filament\Resources\Users\Pages\ManageUsers;
use App\Models\Announcement;
use App\Models\Notification;
use App\Models\User;
use App\Services\AnnouncementService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class AnnouncementBacklogTest extends TestCase
{
    use RefreshDatabase;

    public function test_student_created_in_the_panel_receives_prior_global_announcements_as_unread(): void
    {
        $admin = User::factory()->admin()->create();
        $existing = User::factory()->create();
        $this->enableNotificationsFor($existing);
        $announcements = app(AnnouncementService::class);

        $first = $announcements->send($admin, 'اطلاعیهٔ اول', 'متن اطلاعیهٔ اول.', 'all');
        $second = $announcements->send($admin, 'اطلاعیهٔ دوم', 'متن اطلاعیهٔ دوم.', 'all');
        $selected = $announcements->send($admin, 'اطلاعیهٔ انتخابی', 'فقط برای یک دانشجو.', 'selected', [$existing->id]);

        $this->actingAs($admin);

        Livewire::test(ManageUsers::class)
            ->callAction('create', data: [
                'first_name' => 'Test',
                'last_name' => 'Student',
                'national_id' => '1234567891',
                'student_number' => 'STU-2001',
                'gender' => 'male',
                'course_type' => 'daily',
            ])
            ->assertHasNoFormErrors();

        $newStudent = User::query()->where('student_number', 'STU-2001')->sole();
        $this->assertCount(0, $newStudent->notifications()->get());
        $this->enableNotificationsFor($newStudent);
        $this->assertSame(2, $announcements->deliverBacklogTo($newStudent));
        $notifications = $newStudent->notifications()->orderBy('id')->get();

        $this->assertCount(2, $notifications);
        $this->assertSame(
            [$first->id, $second->id],
            $notifications->map(fn (Notification $notification): int => $notification->data['announcement_id'])->all(),
        );
        $notifications->each(function (Notification $notification): void {
            $this->assertSame(NotificationType::Announcement, $notification->type);
            $this->assertNull($notification->read_at);
        });
        $this->assertCount(0, $notifications->filter(
            fn (Notification $notification): bool => $notification->data['announcement_id'] === $selected->id,
        ));
        $this->assertSame(3, $existing->notifications()->count());

        $newStudent->forceFill(['must_change_password' => false])->save();

        $this->app['auth']->forgetGuards();

        $this->withToken($newStudent->createToken('android')->plainTextToken)
            ->getJson('/api/notifications')
            ->assertOk()
            ->assertJsonCount(2, 'items')
            ->assertJsonPath('unread_count', 2)
            ->assertJsonPath('items.0.title', 'اطلاعیهٔ دوم')
            ->assertJsonPath('items.1.title', 'اطلاعیهٔ اول');
    }

    public function test_backlog_delivery_is_idempotent_and_skips_ineligible_accounts(): void
    {
        $admin = User::factory()->admin()->create();
        $student = User::factory()->create();
        $pending = User::factory()->pending()->create();
        $this->enableNotificationsFor($student);
        $announcements = app(AnnouncementService::class);

        $announcements->send($admin, 'اطلاعیهٔ همگانی', 'متن اطلاعیهٔ همگانی.', 'all');

        $this->assertSame(1, $student->notifications()->count());
        $this->assertSame(0, $announcements->deliverBacklogTo($student));
        $this->assertSame(0, $announcements->deliverBacklogTo($pending));
        $this->assertSame(0, $announcements->deliverBacklogTo($admin));
        $this->assertSame(1, $student->notifications()->count());
        $this->assertSame(0, Notification::query()->whereIn('user_id', [$pending->id, $admin->id])->count());
        $this->assertDatabaseCount('announcements', 1);
        $this->assertSame(1, Announcement::query()->sole()->recipients_count);
    }
}
