<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TicketAuthorizationTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_user_only_sees_their_own_tickets(): void
    {
        $user = User::factory()->create();
        $other = User::factory()->create();
        $category = Category::create(['name' => 'General']);
        Ticket::create(['user_id' => $user->id, 'category_id' => $category->id, 'type' => 'problem', 'title' => 'Mine', 'body' => 'Body']);
        $otherTicket = Ticket::create(['user_id' => $other->id, 'category_id' => $category->id, 'type' => 'problem', 'title' => 'Other', 'body' => 'Body']);

        $identity = ['national_id' => $user->national_id, 'student_number' => $user->student_number];
        $this->getJson('/api/tickets?'.http_build_query($identity))
            ->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.title', 'Mine');
        $this->getJson('/api/tickets/'.$otherTicket->id.'?'.http_build_query($identity))->assertNotFound();
    }

    public function test_closed_tickets_reject_new_replies(): void
    {
        $user = User::factory()->create();
        $ticket = Ticket::create([
            'user_id' => $user->id,
            'category_id' => Category::create(['name' => 'General'])->id,
            'type' => 'problem',
            'title' => 'Closed ticket',
            'body' => 'Body',
            'status' => 'closed',
        ]);

        $this->postJson('/api/tickets/'.$ticket->id.'/replies', [
            'national_id' => $user->national_id,
            'student_number' => $user->student_number,
            'body' => 'Late reply',
        ])
            ->assertConflict();
        $this->assertDatabaseCount('ticket_replies', 0);
    }
}
