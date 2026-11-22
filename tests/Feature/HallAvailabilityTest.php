<?php

namespace Tests\Feature;

use App\Models\Hall;
use App\Models\HallSlot;
use App\Models\Reservation;
use App\Models\Setting;
use App\Models\Sport;
use App\Models\User;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class HallAvailabilityTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow(Carbon::parse('2026-11-21 07:00:00', 'Asia/Tehran'));
        Setting::updateOrCreate(['key' => 'reservation_window_days'], ['value' => '7']);
        Setting::updateOrCreate(['key' => 'reservation_max_active_per_user'], ['value' => '2']);
        Setting::updateOrCreate(['key' => 'reservation_reserver_visibility'], ['value' => 'masked']);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    public function test_availability_returns_all_four_slot_states_without_exposing_private_fields(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create(['first_name' => 'علی', 'last_name' => 'رضایی']);
        $hall = Hall::create(['name' => 'سالن مرکزی', 'type' => 'gym', 'is_active' => true]);
        $sport = Sport::create(['name' => 'والیبال', 'is_active' => true]);
        $hall->sports()->attach($sport->id);
        $weekday = 0;
        $slots = collect([
            ['06:00', '07:00'],
            ['09:00', '10:00'],
            ['11:00', '12:00'],
            ['13:00', '14:00'],
        ])->map(fn (array $time) => HallSlot::create([
            'hall_id' => $hall->id,
            'weekday' => $weekday,
            'start_time' => $time[0],
            'end_time' => $time[1],
            'is_active' => true,
        ]));

        Reservation::create(['hall_slot_id' => $slots[1]->id, 'reserve_date' => '2026-11-21', 'user_id' => $other->id, 'sport_id' => $sport->id, 'team_size' => 8, 'is_active' => true]);
        Reservation::create(['hall_slot_id' => $slots[2]->id, 'reserve_date' => '2026-11-21', 'user_id' => $owner->id, 'sport_id' => $sport->id, 'team_size' => 5, 'note' => 'تمرین', 'is_active' => true]);

        $response = $this->actingAs($owner)->getJson($this->availabilityUrl($hall));

        $response->assertOk()
            ->assertJsonPath('timezone', 'Asia/Tehran')
            ->assertJsonPath('days.0.slots.0.status', 'past')
            ->assertJsonPath('days.0.slots.1.status', 'reserved')
            ->assertJsonPath('days.0.slots.1.reservation.reserver_name', 'علی ر.')
            ->assertJsonPath('days.0.slots.2.status', 'mine')
            ->assertJsonPath('days.0.slots.2.reservation.note', 'تمرین')
            ->assertJsonPath('days.0.slots.3.status', 'available');

        $json = json_encode($response->json(), JSON_THROW_ON_ERROR);
        foreach (['national_id', 'student_number', 'phone'] as $privateField) {
            $this->assertStringNotContainsString($privateField, $json);
        }
    }

    public function test_reserver_visibility_supports_masked_full_and_none(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create(['first_name' => 'مینا', 'last_name' => 'کریمی']);
        $hall = Hall::create(['name' => 'سالن', 'type' => 'gym']);
        $slot = $this->slot($hall, 0, '09:00', '10:00');
        Reservation::create(['hall_slot_id' => $slot->id, 'reserve_date' => '2026-11-21', 'user_id' => $other->id, 'is_active' => true]);

        foreach (['masked' => 'مینا ک.', 'full' => 'مینا کریمی', 'none' => null] as $visibility => $expectedName) {
            Setting::updateOrCreate(['key' => 'reservation_reserver_visibility'], ['value' => $visibility]);
            $response = $this->actingAs($owner)->getJson($this->availabilityUrl($hall));

            $response->assertOk()->assertJsonPath('days.0.slots.0.reservation.reserver_name', $expectedName);
        }
    }

    public function test_availability_observes_the_seven_day_window_and_rejects_a_from_date_outside_it(): void
    {
        $user = User::factory()->create();
        $hall = Hall::create(['name' => 'سالن', 'type' => 'gym']);

        $this->actingAs($user)->getJson($this->availabilityUrl($hall))
            ->assertOk()
            ->assertJsonPath('window.days', 7)
            ->assertJsonPath('window.from', '2026-11-21')
            ->assertJsonPath('window.to', '2026-11-27')
            ->assertJsonCount(7, 'days');

        $this->actingAs($user)->getJson($this->availabilityUrl($hall, '2026-11-28'))
            ->assertUnprocessable()
            ->assertJsonPath('message', 'تاریخ شروع خارج از بازه مجاز رزرو است.');
    }

    public function test_post_accepts_the_seventh_day_and_rejects_the_eighth(): void
    {
        $user = User::factory()->create();
        $hall = Hall::create(['name' => 'سالن مرزی', 'type' => 'gym']);
        $lastAllowedDate = Carbon::today('Asia/Tehran')->addDays(6);
        $lastSlot = $this->slot($hall, ($lastAllowedDate->isoWeekday() + 1) % 7, '09:00', '10:00');

        $this->postJson('/api/reservations', [
            'national_id' => $user->national_id,
            'student_number' => $user->student_number,
            'hall_slot_id' => $lastSlot->id,
            'reserve_date' => $lastAllowedDate->toDateString(),
        ])->assertCreated();

        $outsideDate = Carbon::today('Asia/Tehran')->addDays(7);
        $outsideSlot = $this->slot($hall, ($outsideDate->isoWeekday() + 1) % 7, '11:00', '12:00');
        $this->postJson('/api/reservations', [
            'national_id' => $user->national_id,
            'student_number' => $user->student_number,
            'hall_slot_id' => $outsideSlot->id,
            'reserve_date' => $outsideDate->toDateString(),
        ])->assertUnprocessable();
    }

    public function test_inactive_halls_and_slots_are_not_returned(): void
    {
        $user = User::factory()->create();
        $activeHall = Hall::create(['name' => 'فعال', 'type' => 'gym', 'is_active' => true]);
        $inactiveHall = Hall::create(['name' => 'غیرفعال', 'type' => 'gym', 'is_active' => false]);
        $activeSlot = $this->slot($activeHall, 0, '09:00', '10:00', true);
        $this->slot($activeHall, 0, '11:00', '12:00', false);
        $this->slot($inactiveHall, 0, '13:00', '14:00', true);

        $this->getJson('/api/halls')
            ->assertOk()
            ->assertJsonFragment(['id' => $activeSlot->id])
            ->assertJsonMissing(['name' => 'غیرفعال']);

        $this->actingAs($user)->getJson($this->availabilityUrl($activeHall))
            ->assertOk()
            ->assertJsonCount(1, 'days.0.slots');
    }

    public function test_cancelled_reservation_releases_a_slot_in_availability(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();
        $hall = Hall::create(['name' => 'سالن', 'type' => 'gym']);
        $slot = $this->slot($hall, 0, '09:00', '10:00');
        $reservation = Reservation::create(['hall_slot_id' => $slot->id, 'reserve_date' => '2026-11-21', 'user_id' => $other->id, 'is_active' => true]);

        $reservation->update(['is_active' => null]);

        $this->actingAs($owner)->getJson($this->availabilityUrl($hall))
            ->assertOk()
            ->assertJsonPath('days.0.slots.0.status', 'available')
            ->assertJsonPath('days.0.slots.0.reservation', null);
    }

    public function test_availability_requires_an_authenticated_user(): void
    {
        $hall = Hall::create(['name' => 'سالن خصوصی', 'type' => 'gym']);

        $this->getJson('/api/halls/'.$hall->id.'/availability')
            ->assertUnauthorized();
    }

    public function test_weekday_mapping_covers_saturday_through_friday(): void
    {
        $user = User::factory()->create();
        $hall = Hall::create(['name' => 'سالن هفته', 'type' => 'gym']);

        foreach (range(0, 6) as $weekday) {
            $this->slot($hall, $weekday, '09:00', '10:00');
        }

        $this->actingAs($user)->getJson($this->availabilityUrl($hall))
            ->assertOk()
            ->assertJsonPath('days.0.weekday', 0)
            ->assertJsonPath('days.0.weekday_label', 'شنبه')
            ->assertJsonPath('days.6.weekday', 6)
            ->assertJsonPath('days.6.weekday_label', 'جمعه')
            ->assertJsonPath('days.1.weekday_label', 'یکشنبه')
            ->assertJsonPath('days.2.weekday_label', 'دوشنبه')
            ->assertJsonPath('days.3.weekday_label', 'سه‌شنبه')
            ->assertJsonPath('days.4.weekday_label', 'چهارشنبه')
            ->assertJsonPath('days.5.weekday_label', 'پنجشنبه');
    }

    public function test_availability_query_count_is_constant_for_the_window(): void
    {
        $user = User::factory()->create();
        $oneSlotHall = Hall::create(['name' => 'سالن یک سانس', 'type' => 'gym']);
        $manySlotsHall = Hall::create(['name' => 'سالن هفت سانس', 'type' => 'gym']);
        $singleSlot = $this->slot($oneSlotHall, 0, '09:00', '10:00');
        Reservation::create(['hall_slot_id' => $singleSlot->id, 'reserve_date' => '2026-11-21', 'user_id' => $user->id, 'is_active' => true]);
        foreach (range(0, 6) as $weekday) {
            $slot = $this->slot($manySlotsHall, $weekday, '09:00', '10:00');
            Reservation::create([
                'hall_slot_id' => $slot->id,
                'reserve_date' => Carbon::parse('2026-11-21', 'Asia/Tehran')->addDays($weekday)->toDateString(),
                'user_id' => $user->id,
                'is_active' => true,
            ]);
        }

        $queries = [];
        DB::listen(function (QueryExecuted $query) use (&$queries): void {
            $queries[] = $query->sql;
        });

        $this->actingAs($user)->getJson($this->availabilityUrl($oneSlotHall))->assertOk();
        $firstQueries = $queries;
        $queries = [];
        $this->actingAs($user)->getJson($this->availabilityUrl($manySlotsHall))->assertOk();

        $this->assertCount(count($firstQueries), $queries, 'one slot: '.implode(' | ', $firstQueries).' ; seven slots: '.implode(' | ', $queries));
    }

    public function test_reservation_list_returns_expanded_fields_and_can_filter_cancelled(): void
    {
        $user = User::factory()->create();
        $hall = Hall::create(['name' => 'سالن من', 'type' => 'gym']);
        $slot = $this->slot($hall, 1, '09:00', '10:00');
        $reservation = Reservation::create(['hall_slot_id' => $slot->id, 'reserve_date' => '2026-11-22', 'user_id' => $user->id, 'team_size' => 4, 'is_active' => true]);

        $query = http_build_query(['national_id' => $user->national_id, 'student_number' => $user->student_number]);
        $this->getJson('/api/reservations?'.$query)
            ->assertOk()
            ->assertJsonPath('data.0.hall.name', 'سالن من')
            ->assertJsonPath('data.0.status', 'active')
            ->assertJsonPath('data.0.team_size', 4)
            ->assertJsonStructure(['data' => [['weekday_label', 'start_time', 'end_time', 'can_cancel', 'created_at']]]);

        $reservation->update(['is_active' => null]);
        $this->getJson('/api/reservations?'.$query.'&status=cancelled')
            ->assertOk()
            ->assertJsonPath('data.0.status', 'cancelled');
    }

    private function availabilityUrl(Hall $hall, ?string $from = null): string
    {
        $query = [];
        if ($from !== null) {
            $query['from'] = $from;
        }

        return '/api/halls/'.$hall->id.'/availability?'.http_build_query($query);
    }

    private function slot(Hall $hall, int $weekday, string $start, string $end, bool $active = true): HallSlot
    {
        return HallSlot::create([
            'hall_id' => $hall->id,
            'weekday' => $weekday,
            'start_time' => $start,
            'end_time' => $end,
            'is_active' => $active,
        ]);
    }
}
