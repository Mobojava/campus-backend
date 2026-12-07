<?php

namespace Tests\Feature;

use App\Enums\NotificationType;
use App\Models\Notification;
use App\Models\NotificationPreference;
use App\Models\User;
use App\Services\NotificationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class NotificationPreferenceTest extends TestCase
{
    use RefreshDatabase;

    public function test_notification_channels_are_disabled_by_default(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)
            ->getJson('/api/notification-settings')
            ->assertOk()
            ->assertJsonCount(5, 'data');

        foreach ($response->json('data') as $channel) {
            $this->assertFalse($channel['enabled']);
        }

        $this->assertSame(0, NotificationPreference::query()->count());
    }

    public function test_disabled_channels_do_not_create_notifications_until_enabled(): void
    {
        $user = User::factory()->create();
        $notifications = app(NotificationService::class);

        $notifications->notifyLogin($user);
        $this->assertSame(0, Notification::query()->count());

        $this->actingAs($user)
            ->putJson('/api/notification-settings', ['channels' => ['account' => true]])
            ->assertOk()
            ->assertJsonPath('data.4.channel', 'account')
            ->assertJsonPath('data.4.enabled', true);

        $notifications->notifyLogin($user);

        $this->actingAs($user)
            ->putJson('/api/notification-settings', ['channels' => ['account' => false]])
            ->assertOk();

        $notifications->notifyLogin($user);

        $notification = Notification::query()->sole();
        $this->assertSame(NotificationType::LoginAlert, $notification->type);
        $this->assertSame($user->id, $notification->user_id);
    }

    public function test_only_known_channels_are_accepted(): void
    {
        $this->actingAs(User::factory()->create())
            ->putJson('/api/notification-settings', ['channels' => ['unknown' => true]])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('channels');
    }
}
