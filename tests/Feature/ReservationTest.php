<?php

namespace Tests\Feature;

use App\Models\Hall;
use App\Models\HallSlot;
use App\Models\Sport;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReservationTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_reservation_is_unique_per_hall_slot_and_date(): void
    {
        $user = User::factory()->create();
        $sport = Sport::create(['name' => 'Soccer']);
        $hall = Hall::create(['name' => 'Main hall', 'type' => 'multi_purpose']);
        $hall->sports()->attach($sport->id);
        $reserveDate = today()->addDay();
        $slot = HallSlot::create([
            'hall_id' => $hall->id,
            'weekday' => ($reserveDate->isoWeekday() + 1) % 7,
            'start_time' => '09:00:00',
            'end_time' => '10:00:00',
        ]);

        $payload = [
            'hall_slot_id' => $slot->id,
            'reserve_date' => $reserveDate->toDateString(),
            'sport_id' => $sport->id,
            'team_size' => 8,
        ];

        $this->actingAs($user, 'sanctum')->postJson('/api/reservations', $payload)->assertCreated();
        $this->postJson('/api/reservations', $payload)->assertStatus(409)
            ->assertJsonPath('message', 'این سانس قبلاً رزرو شده است.');

        $this->assertDatabaseCount('reservations', 1);
    }

    public function test_cancelling_sets_the_active_marker_to_null_and_releases_the_slot(): void
    {
        $user = User::factory()->create();
        $hall = Hall::create(['name' => 'Gym hall', 'type' => 'gym']);
        $slot = HallSlot::create([
            'hall_id' => $hall->id,
            'weekday' => 1,
            'start_time' => '09:00:00',
            'end_time' => '10:00:00',
        ]);
        $reservation = $user->reservations()->create([
            'hall_slot_id' => $slot->id,
            'reserve_date' => today()->addDay()->toDateString(),
            'is_active' => true,
        ]);

        $this->actingAs($user, 'sanctum')->postJson('/api/reservations/'.$reservation->id.'/cancel')->assertOk();
        $this->assertDatabaseHas('reservations', ['id' => $reservation->id, 'is_active' => null]);
    }
}
