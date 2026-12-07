<?php

namespace Tests\Feature;

use App\Enums\NotificationType;
use App\Filament\Resources\GuestRequests\Pages\ManageGuestRequests;
use App\Filament\Resources\Tickets\Pages\ManageTickets;
use App\Filament\Resources\Tickets\Pages\TicketChat;
use App\Models\ActivityLog;
use App\Models\Category;
use App\Models\Dormitory;
use App\Models\GuestRequest;
use App\Models\Notification;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class NotificationTriggerTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_ticket_reply_notifies_the_owner_without_reply_text(): void
    {
        $admin = $this->admin();
        $student = User::factory()->create();
        $this->enableNotificationsFor($student);
        $ticket = $this->ticketFor($student);

        $this->actingAs($admin);

        Livewire::test(ManageTickets::class)
            ->callTableAction('reply', $ticket, data: ['body' => 'متن پاسخ محرمانه']);

        $notification = Notification::query()->where('user_id', $student->id)->sole();

        $this->assertSame(NotificationType::TicketReplied, $notification->type);
        $this->assertSame(['ticket_id' => $ticket->id], $notification->data);
        $this->assertStringNotContainsString('محرمانه', $notification->title.' '.$notification->body);
        $this->assertDatabaseHas('activity_logs', [
            'action' => 'notification.sent',
            'subject_type' => Notification::class,
            'subject_id' => $notification->id,
        ]);
    }

    public function test_admin_ticket_close_notifies_the_owner(): void
    {
        $admin = $this->admin();
        $student = User::factory()->create();
        $this->enableNotificationsFor($student);
        $ticket = $this->ticketFor($student);

        $this->actingAs($admin);

        Livewire::test(TicketChat::class, ['record' => $ticket->id])
            ->call('closeTicket');

        $notification = Notification::query()->where('user_id', $student->id)->sole();

        $this->assertSame(NotificationType::TicketClosed, $notification->type);
        $this->assertSame(['ticket_id' => $ticket->id], $notification->data);
        $this->assertSame('closed', $ticket->fresh()->status);
    }

    public function test_assigning_a_guest_request_notifies_the_host(): void
    {
        $admin = $this->admin();
        $host = User::factory()->create();
        $this->enableNotificationsFor($host);
        $guestRequest = $this->guestRequest($host);
        $dormitory = Dormitory::create(['name' => 'خوابگاه نمونه', 'gender' => 'male', 'is_active' => true]);

        $this->actingAs($admin);

        Livewire::test(ManageGuestRequests::class)
            ->callTableAction('assign', $guestRequest, data: [
                'dormitory_id' => $dormitory->id,
                'room_number' => '101',
            ]);

        $notification = Notification::query()->where('user_id', $host->id)->sole();

        $this->assertSame(NotificationType::GuestRequestUpdated, $notification->type);
        $this->assertSame(['guest_request_id' => $guestRequest->id], $notification->data);
        $this->assertStringContainsString('تخصیص', $notification->body);
        $this->assertSame('assigned', $guestRequest->fresh()->status);
    }

    public function test_rejecting_a_guest_request_notifies_the_host_without_guest_identity_data(): void
    {
        $admin = $this->admin();
        $host = User::factory()->create();
        $this->enableNotificationsFor($host);
        $guestRequest = $this->guestRequest($host);

        $this->actingAs($admin);

        Livewire::test(ManageGuestRequests::class)
            ->callTableAction('reject', $guestRequest, data: ['admin_note' => 'اطلاعات ناقص']);

        $notification = Notification::query()->where('user_id', $host->id)->sole();

        $this->assertSame(NotificationType::GuestRequestUpdated, $notification->type);
        $this->assertSame(['guest_request_id' => $guestRequest->id], $notification->data);
        $this->assertStringContainsString('رد شد', $notification->body);
        $this->assertStringNotContainsString($guestRequest->guest_phone, $notification->title.' '.$notification->body.json_encode($notification->data));
        $this->assertStringNotContainsString($guestRequest->guest_national_id, $notification->title.' '.$notification->body.json_encode($notification->data));
    }

    public function test_approving_a_guest_request_notifies_the_host(): void
    {
        $admin = $this->admin();
        $host = User::factory()->create();
        $this->enableNotificationsFor($host);
        $guestRequest = $this->guestRequest($host);
        $guestRequest->update(['status' => 'assigned']);
        $guestRequest->assignment()->create([
            'dormitory_id' => Dormitory::create(['name' => 'خوابگاه نمونه', 'gender' => 'male', 'is_active' => true])->id,
            'room_number' => '103',
            'assigned_by' => $admin->id,
        ]);

        $this->actingAs($admin);

        Livewire::test(ManageGuestRequests::class)
            ->callTableAction('approve', $guestRequest);

        $notification = Notification::query()->where('user_id', $host->id)->sole();

        $this->assertSame(NotificationType::GuestRequestUpdated, $notification->type);
        $this->assertStringContainsString('تأیید شد', $notification->body);
        $this->assertSame('approved', $guestRequest->fresh()->status);
    }

    public function test_guest_request_without_a_host_user_creates_no_notification(): void
    {
        $admin = $this->admin();
        $guestRequest = $this->guestRequest(null);
        $dormitory = Dormitory::create(['name' => 'خوابگاه نمونه', 'gender' => 'male', 'is_active' => true]);

        $this->actingAs($admin);

        Livewire::test(ManageGuestRequests::class)
            ->callTableAction('assign', $guestRequest, data: [
                'dormitory_id' => $dormitory->id,
                'room_number' => '102',
            ]);

        $this->assertDatabaseCount('notifications', 0);
        $this->assertDatabaseCount('activity_logs', 1);
    }

    public function test_every_notification_writes_an_activity_log_record(): void
    {
        $admin = $this->admin();
        $student = User::factory()->create();
        $this->enableNotificationsFor($student);
        $ticket = $this->ticketFor($student);

        $this->actingAs($admin);

        Livewire::test(TicketChat::class, ['record' => $ticket->id])
            ->call('closeTicket');

        $notification = Notification::query()->sole();

        $this->assertSame(1, ActivityLog::query()->where('action', 'notification.sent')->count());
        $this->assertDatabaseHas('activity_logs', [
            'action' => 'notification.sent',
            'subject_type' => Notification::class,
            'subject_id' => $notification->id,
            'user_id' => $admin->id,
        ]);
    }

    private function admin(): User
    {
        return User::factory()->admin()->create();
    }

    private function ticketFor(User $student): Ticket
    {
        return Ticket::create([
            'user_id' => $student->id,
            'category_id' => Category::create(['name' => 'عمومی'])->id,
            'type' => 'problem',
            'title' => 'تیکت نمونه',
            'body' => 'متن تیکت نمونه',
        ]);
    }

    private function guestRequest(?User $host): GuestRequest
    {
        return GuestRequest::create([
            'host_user_id' => $host?->id,
            'host_student_number' => $host?->student_number ?? '14030001',
            'guest_first_name' => 'رضا',
            'guest_last_name' => 'نمونه',
            'guest_national_id' => '0084575943',
            'guest_phone' => '09120000000',
            'nights' => 1,
            'arrival_date' => '2030-01-15',
            'status' => 'pending',
        ]);
    }
}
