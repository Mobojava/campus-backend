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

        $this->actingAs($user, 'sanctum')->getJson('/api/tickets')
            ->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.title', 'Mine');
        $this->getJson('/api/tickets/'.$otherTicket->id)->assertForbidden();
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

        $this->actingAs($user, 'sanctum')->postJson('/api/tickets/'.$ticket->id.'/replies', ['body' => 'Late reply'])
            ->assertForbidden();
        $this->assertDatabaseCount('ticket_replies', 0);
    }
}
