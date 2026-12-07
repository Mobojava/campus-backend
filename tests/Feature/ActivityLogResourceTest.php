<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ActivityLogResourceTest extends TestCase
{
    use RefreshDatabase;

    public function test_activity_logs_page_renders_array_properties_without_error(): void
    {
        $admin = User::factory()->admin()->create();

        ActivityLog::create([
            'user_id' => $admin->id,
            'action' => 'ticket.replied',
            'subject_type' => Ticket::class,
            'subject_id' => 1,
            'properties' => ['reply_id' => 2],
        ]);

        $this->actingAs($admin)
            ->get('/admin/activity-logs')
            ->assertOk()
            ->assertSee('پاسخ به درخواست')
            ->assertSee('شناسهٔ پاسخ: 2');
    }
}
