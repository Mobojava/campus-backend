<?php

namespace Tests\Feature;

use App\Enums\NotificationType;
use App\Models\Notification;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class NotificationApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_only_receives_their_own_notifications(): void
    {
        $user = User::factory()->create();
        $other = User::factory()->create();

        $first = Notification::factory()->for($user)->create();
        $second = Notification::factory()->for($user)->read()->create();
        $third = Notification::factory()->for($user)->create();
        Notification::factory()->for($other)->create();

        $this->actingAs($user)
            ->getJson('/api/notifications')
            ->assertOk()
            ->assertJsonCount(3, 'items')
            ->assertJsonPath('items.0.id', $third->id)
            ->assertJsonPath('items.1.id', $second->id)
            ->assertJsonPath('items.2.id', $first->id)
            ->assertJsonPath('items.0.type', $third->type->value)
            ->assertJsonPath('items.1.is_read', true)
            ->assertJsonPath('unread_count', 2)
            ->assertJsonPath('latest_id', $third->id);
    }

    public function test_after_id_returns_only_newer_notifications(): void
    {
        $user = User::factory()->create();
        $notifications = Notification::factory()->count(4)->for($user)->create();

        $this->actingAs($user)
            ->getJson('/api/notifications?after_id='.$notifications[1]->id.'&limit=2')
            ->assertOk()
            ->assertJsonCount(2, 'items')
            ->assertJsonPath('items.0.id', $notifications[3]->id)
            ->assertJsonPath('items.1.id', $notifications[2]->id)
            ->assertJsonPath('latest_id', $notifications[3]->id);
    }

    public function test_notifications_index_validates_polling_parameters(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->getJson('/api/notifications?limit=51')
            ->assertUnprocessable()
            ->assertJsonValidationErrors('limit');

        $this->actingAs($user)
            ->getJson('/api/notifications?after_id=0')
            ->assertUnprocessable()
            ->assertJsonValidationErrors('after_id');
    }

    public function test_unread_count_endpoint_returns_the_unread_total(): void
    {
        $user = User::factory()->create();
        Notification::factory()->count(2)->for($user)->create();
        Notification::factory()->for($user)->read()->create();
        Notification::factory()->create();

        $this->actingAs($user)
            ->getJson('/api/notifications/unread-count')
            ->assertOk()
            ->assertExactJson(['unread_count' => 2]);
    }

    public function test_expired_notifications_are_hidden_from_the_api_before_pruning(): void
    {
        Setting::query()->updateOrCreate(
            ['key' => 'notification_retention_days'],
            ['value' => '1'],
        );

        $user = User::factory()->create();

        $expired = Notification::factory()->for($user)->create();
        $expired->forceFill(['created_at' => now()->subHours(25)])->save();

        $recent = Notification::factory()->for($user)->create();

        $this->actingAs($user)
            ->getJson('/api/notifications')
            ->assertOk()
            ->assertJsonCount(1, 'items')
            ->assertJsonPath('items.0.id', $recent->id)
            ->assertJsonPath('unread_count', 1)
            ->assertJsonPath('latest_id', $recent->id);

        $this->actingAs($user)
            ->getJson('/api/notifications/unread-count')
            ->assertOk()
            ->assertExactJson(['unread_count' => 1]);

        $this->actingAs($user)
            ->postJson('/api/notifications/read-all')
            ->assertOk()
            ->assertJsonPath('updated_count', 1);

        $this->assertNull($expired->fresh()->read_at);
    }

    public function test_user_can_mark_their_notification_as_read(): void
    {
        $user = User::factory()->create();
        $notification = Notification::factory()->for($user)->create();

        $this->actingAs($user)
            ->postJson('/api/notifications/'.$notification->id.'/read')
            ->assertOk()
            ->assertJsonPath('data.id', $notification->id)
            ->assertJsonPath('data.is_read', true)
            ->assertJsonPath('unread_count', 0);

        $this->assertNotNull($notification->fresh()->read_at);
    }

    public function test_user_cannot_mark_another_users_notification_as_read(): void
    {
        $user = User::factory()->create();
        $notification = Notification::factory()->create();

        $this->actingAs($user)
            ->postJson('/api/notifications/'.$notification->id.'/read')
            ->assertNotFound();

        $this->assertNull($notification->fresh()->read_at);
    }

    public function test_user_can_mark_all_their_notifications_as_read(): void
    {
        $user = User::factory()->create();
        Notification::factory()->count(3)->for($user)->create();
        $otherNotification = Notification::factory()->create();

        $this->actingAs($user)
            ->postJson('/api/notifications/read-all')
            ->assertOk()
            ->assertJsonPath('updated_count', 3);

        $this->assertSame(0, $user->notifications()->unread()->count());
        $this->assertNull($otherNotification->fresh()->read_at);
    }

    public function test_inactive_user_cannot_use_notification_endpoints(): void
    {
        $user = User::factory()->pending()->create();

        $this->actingAs($user)
            ->getJson('/api/notifications')
            ->assertForbidden();
    }

    public function test_notification_resource_exposes_the_expected_contract(): void
    {
        $user = User::factory()->create();
        $notification = Notification::factory()->ofType(NotificationType::GuestRequestUpdated)->for($user)->create([
            'data' => ['guest_request_id' => 42],
        ]);

        $this->actingAs($user)
            ->getJson('/api/notifications')
            ->assertOk()
            ->assertJsonPath('items.0.id', $notification->id)
            ->assertJsonPath('items.0.type', 'guest_request_updated')
            ->assertJsonPath('items.0.data.guest_request_id', 42)
            ->assertJsonPath('items.0.is_read', false)
            ->assertJsonStructure([
                'items' => [['id', 'type', 'title', 'body', 'data', 'is_read', 'created_at']],
                'unread_count',
                'latest_id',
            ]);
    }
}
