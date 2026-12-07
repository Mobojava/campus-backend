<?php

namespace Tests\Feature;

use App\Models\Hall;
use App\Models\HallSlot;
use App\Models\Reservation;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class ReservationGameTimesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow(Carbon::parse('2026-11-21 07:00:00', 'Asia/Tehran'));
        Setting::updateOrCreate(['key' => 'reservation_window_days'], ['value' => '7']);
        Setting::updateOrCreate(['key' => 'reservation_max_active_per_user'], ['value' => '5']);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    public function test_a_long_session_is_split_into_hourly_game_times(): void
    {
        $user = User::factory()->create();
        $hall = Hall::create(['name' => 'سالن کشاورزی', 'type' => 'gym']);
        $slot = $this->slot($hall, 0, '09:00', '12:00');

        $response = $this->actingAs($user)->getJson($this->availabilityUrl($hall));

        $response->assertOk()
            ->assertJsonCount(3, 'days.0.slots.0.times')
            ->assertJsonPath('days.0.slots.0.times.0.start_time', '09:00')
            ->assertJsonPath('days.0.slots.0.times.0.end_time', '10:00')
            ->assertJsonPath('days.0.slots.0.times.1.start_time', '10:00')
            ->assertJsonPath('days.0.slots.0.times.2.end_time', '12:00')
            ->assertJsonPath('days.0.slots.0.status', 'available')
            ->assertJsonPath('days.0.slots.0.reservation', null);
    }

    public function test_reservations_hide_only_their_own_time_in_availability(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create(['first_name' => 'سارا', 'last_name' => 'احمدی']);
        $hall = Hall::create(['name' => 'سالن', 'type' => 'gym']);
        $slot = $this->slot($hall, 0, '09:00', '12:00');

        $this->reserve($other, $slot, '10:00', '11:00');

        $this->actingAs($owner)->getJson($this->availabilityUrl($hall))
            ->assertOk()
            ->assertJsonPath('days.0.slots.0.status', 'available')
            ->assertJsonPath('days.0.slots.0.times.0.status', 'available')
            ->assertJsonPath('days.0.slots.0.times.1.status', 'reserved')
            ->assertJsonPath('days.0.slots.0.times.1.reservation.reserver_name', 'سارا ا.')
            ->assertJsonPath('days.0.slots.0.times.2.status', 'available');
    }

    public function test_booking_a_specific_game_time_keeps_the_other_times_free(): void
    {
        $user = User::factory()->create();
        $other = User::factory()->create();
        $hall = Hall::create(['name' => 'سالن', 'type' => 'gym']);
        $slot = $this->slot($hall, 0, '09:00', '12:00');

        $this->postJson('/api/reservations', $this->payload($user, $slot, '10:00'))
            ->assertCreated()
            ->assertJsonPath('data.start_time', '10:00')
            ->assertJsonPath('data.end_time', '11:00');

        $this->postJson('/api/reservations', $this->payload($user, $slot, '10:00'))
            ->assertStatus(409)
            ->assertJsonPath('message', 'این زمان قبلاً رزرو شده است.');

        $this->postJson('/api/reservations', $this->payload($other, $slot, '10:30'))
            ->assertUnprocessable()
            ->assertJsonPath('message', 'زمان انتخاب‌شده جزو بازه‌های این سانس نیست.');

        $this->postJson('/api/reservations', $this->payload($other, $slot, '11:00'))
            ->assertCreated();

        $this->assertDatabaseCount('reservations', 2);

        $this->actingAs($user)->getJson($this->availabilityUrl($hall))
            ->assertOk()
            ->assertJsonPath('days.0.slots.0.times.0.status', 'available')
            ->assertJsonPath('days.0.slots.0.times.1.status', 'mine')
            ->assertJsonPath('days.0.slots.0.times.2.status', 'reserved');
    }

    public function test_booking_without_a_time_is_rejected_for_multi_time_sessions(): void
    {
        $user = User::factory()->create();
        $hall = Hall::create(['name' => 'سالن', 'type' => 'gym']);
        $slot = $this->slot($hall, 0, '09:00', '12:00');

        $this->postJson('/api/reservations', $this->payload($user, $slot))
            ->assertUnprocessable()
            ->assertJsonPath('message', 'زمان بازی را انتخاب کنید.');
    }

    public function test_single_time_sessions_still_accept_requests_without_a_time(): void
    {
        $user = User::factory()->create();
        $hall = Hall::create(['name' => 'سالن', 'type' => 'gym']);
        $slot = $this->slot($hall, 0, '09:00', '09:45');

        $this->postJson('/api/reservations', $this->payload($user, $slot))
            ->assertCreated()
            ->assertJsonPath('data.start_time', '09:00')
            ->assertJsonPath('data.end_time', '09:45');
    }

    public function test_a_remainder_shorter_than_the_game_duration_becomes_the_last_time(): void
    {
        $user = User::factory()->create();
        $hall = Hall::create(['name' => 'سالن', 'type' => 'gym']);
        $slot = $this->slot($hall, 0, '09:00', '10:30');

        $this->actingAs($user)->getJson($this->availabilityUrl($hall))
            ->assertOk()
            ->assertJsonCount(2, 'days.0.slots.0.times')
            ->assertJsonPath('days.0.slots.0.times.1.start_time', '10:00')
            ->assertJsonPath('days.0.slots.0.times.1.end_time', '10:30');
    }

    public function test_the_game_duration_setting_controls_the_split(): void
    {
        Setting::updateOrCreate(['key' => 'reservation_game_duration_minutes'], ['value' => '30']);
        $user = User::factory()->create();
        $hall = Hall::create(['name' => 'سالن', 'type' => 'gym']);
        $slot = $this->slot($hall, 0, '09:00', '10:30');

        $this->actingAs($user)->getJson($this->availabilityUrl($hall))
            ->assertOk()
            ->assertJsonCount(3, 'days.0.slots.0.times')
            ->assertJsonPath('days.0.slots.0.times.2.end_time', '10:30');
    }

    public function test_legacy_whole_session_reservations_block_every_time(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();
        $hall = Hall::create(['name' => 'سالن', 'type' => 'gym']);
        $slot = $this->slot($hall, 0, '09:00', '12:00');

        Reservation::create([
            'hall_slot_id' => $slot->id,
            'reserve_date' => '2026-11-21',
            'user_id' => $other->id,
            'is_active' => true,
        ]);

        $this->actingAs($owner)->getJson($this->availabilityUrl($hall))
            ->assertOk()
            ->assertJsonPath('days.0.slots.0.status', 'reserved')
            ->assertJsonPath('days.0.slots.0.times.0.status', 'reserved')
            ->assertJsonPath('days.0.slots.0.times.2.status', 'reserved');
    }

    public function test_legacy_whole_session_reservation_blocks_booking_any_game_time(): void
    {
        $user = User::factory()->create();
        $other = User::factory()->create();
        $hall = Hall::create(['name' => 'سالن', 'type' => 'gym']);
        $slot = $this->slot($hall, 0, '09:00', '12:00');

        Reservation::create([
            'hall_slot_id' => $slot->id,
            'reserve_date' => '2026-11-21',
            'user_id' => $other->id,
            'is_active' => true,
        ]);

        $this->postJson('/api/reservations', $this->payload($user, $slot, '10:00'))
            ->assertStatus(409)
            ->assertJsonPath('message', 'این زمان قبلاً رزرو شده است.');

        $this->assertDatabaseCount('reservations', 1);
    }

    public function test_started_game_times_are_past_and_cannot_be_booked(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-11-21 10:30:00', 'Asia/Tehran'));
        $user = User::factory()->create();
        $hall = Hall::create(['name' => 'سالن', 'type' => 'gym']);
        $slot = $this->slot($hall, 0, '09:00', '12:00');

        $this->actingAs($user)->getJson($this->availabilityUrl($hall))
            ->assertOk()
            ->assertJsonPath('days.0.slots.0.times.0.status', 'past')
            ->assertJsonPath('days.0.slots.0.times.1.status', 'past')
            ->assertJsonPath('days.0.slots.0.times.2.status', 'available');

        $this->postJson('/api/reservations', $this->payload($user, $slot, '10:00'))
            ->assertUnprocessable()
            ->assertJsonPath('message', 'زمان شروع این سانس گذشته است و امکان رزرو آن وجود ندارد.');

        $this->postJson('/api/reservations', $this->payload($user, $slot, '11:00'))
            ->assertCreated();
    }

    private function reserve(User $user, HallSlot $slot, string $start, string $end): Reservation
    {
        return Reservation::create([
            'hall_slot_id' => $slot->id,
            'reserve_date' => '2026-11-21',
            'start_time' => $start,
            'end_time' => $end,
            'user_id' => $user->id,
            'is_active' => true,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function payload(User $user, HallSlot $slot, ?string $startTime = null): array
    {
        return array_filter([
            'national_id' => $user->national_id,
            'student_number' => $user->student_number,
            'hall_slot_id' => $slot->id,
            'reserve_date' => '2026-11-21',
            'start_time' => $startTime,
        ], fn (mixed $value): bool => $value !== null);
    }

    private function availabilityUrl(Hall $hall): string
    {
        return '/api/halls/'.$hall->id.'/availability';
    }

    private function slot(Hall $hall, int $weekday, string $start, string $end): HallSlot
    {
        return HallSlot::create([
            'hall_id' => $hall->id,
            'weekday' => $weekday,
            'start_time' => $start,
            'end_time' => $end,
            'is_active' => true,
        ]);
    }
}
