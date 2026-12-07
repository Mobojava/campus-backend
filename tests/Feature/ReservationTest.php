<?php

namespace Tests\Feature;

use App\Models\Hall;
use App\Models\HallSlot;
use App\Models\Setting;
use App\Models\Sport;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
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
            'national_id' => $user->national_id,
            'student_number' => $user->student_number,
            'hall_slot_id' => $slot->id,
            'reserve_date' => $reserveDate->toDateString(),
            'sport_id' => $sport->id,
            'team_size' => 8,
        ];

        $this->postJson('/api/reservations', $payload)->assertCreated();
        $this->getJson('/api/reservations?'.http_build_query([
            'national_id' => $user->national_id,
            'student_number' => $user->student_number,
        ]))->assertOk()->assertJsonCount(1, 'data');
        $this->getJson('/api/halls')->assertOk();
        $this->postJson('/api/reservations', $payload)->assertStatus(409)
            ->assertJsonPath('message', 'این زمان قبلاً رزرو شده است.');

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

        $this->postJson('/api/reservations/'.$reservation->id.'/cancel', [
            'national_id' => $user->national_id,
            'student_number' => $user->student_number,
        ])->assertOk();
        $this->assertDatabaseHas('reservations', ['id' => $reservation->id, 'is_active' => null]);
    }

    public function test_reservation_window_includes_today_and_rejects_dates_after_the_limit(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-11-22 08:00:00', 'Asia/Tehran'));
        Setting::updateOrCreate(['key' => 'reservation_window_days'], ['value' => '3']);
        $user = User::factory()->create();
        $hall = Hall::create(['name' => 'Window hall', 'type' => 'gym']);
        $date = Carbon::today('Asia/Tehran')->addDays(2);
        $slot = HallSlot::create(['hall_id' => $hall->id, 'weekday' => ($date->isoWeekday() + 1) % 7, 'start_time' => '10:00:00', 'end_time' => '11:00:00']);

        $this->postJson('/api/reservations', [
            'national_id' => $user->national_id,
            'student_number' => $user->student_number,
            'hall_slot_id' => $slot->id,
            'reserve_date' => $date->toDateString(),
        ])->assertCreated();

        $this->getJson('/api/halls/'.$hall->id.'/slots?date='.$date->toDateString())
            ->assertOk()->assertJsonCount(1, 'data');

        $outsideDate = Carbon::today('Asia/Tehran')->addDays(3);
        $outsideSlot = HallSlot::create(['hall_id' => $hall->id, 'weekday' => ($outsideDate->isoWeekday() + 1) % 7, 'start_time' => '12:00:00', 'end_time' => '13:00:00']);
        $this->postJson('/api/reservations', [
            'national_id' => $user->national_id,
            'student_number' => $user->student_number,
            'hall_slot_id' => $outsideSlot->id,
            'reserve_date' => $outsideDate->toDateString(),
        ])->assertUnprocessable()->assertJsonPath('message', 'تاریخ رزرو خارج از بازه مجاز رزرو است.');
        $this->getJson('/api/halls/'.$hall->id.'/slots?date='.$outsideDate->toDateString())
            ->assertOk()->assertJsonCount(0, 'data');
        Carbon::setTestNow();
    }

    public function test_today_slots_that_already_started_are_unavailable_and_cannot_be_reserved(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-11-22 10:00:00', 'Asia/Tehran'));
        $user = User::factory()->create();
        $hall = Hall::create(['name' => 'Today hall', 'type' => 'gym']);
        $slot = HallSlot::create(['hall_id' => $hall->id, 'weekday' => (Carbon::today()->isoWeekday() + 1) % 7, 'start_time' => '09:00:00', 'end_time' => '11:00:00']);

        $this->getJson('/api/halls/'.$hall->id.'/slots?date='.Carbon::today()->toDateString())
            ->assertOk()->assertJsonPath('data.0.is_available', false);
        $this->postJson('/api/reservations', [
            'national_id' => $user->national_id,
            'student_number' => $user->student_number,
            'hall_slot_id' => $slot->id,
            'reserve_date' => Carbon::today()->toDateString(),
            'start_time' => '09:00',
        ])->assertUnprocessable()->assertJsonPath('message', 'زمان شروع این سانس گذشته است و امکان رزرو آن وجود ندارد.');
        Carbon::setTestNow();
    }

    public function test_user_cannot_exceed_configured_active_reservation_limit(): void
    {
        Setting::updateOrCreate(['key' => 'reservation_max_active_per_user'], ['value' => '1']);
        $user = User::factory()->create();
        $hall = Hall::create(['name' => 'Limit hall', 'type' => 'gym']);
        $firstDate = today()->addDay();
        $firstSlot = HallSlot::create(['hall_id' => $hall->id, 'weekday' => ($firstDate->isoWeekday() + 1) % 7, 'start_time' => '09:00:00', 'end_time' => '10:00:00']);
        $secondDate = today()->addDays(2);
        $secondSlot = HallSlot::create(['hall_id' => $hall->id, 'weekday' => ($secondDate->isoWeekday() + 1) % 7, 'start_time' => '09:00:00', 'end_time' => '10:00:00']);

        $this->postJson('/api/reservations', ['national_id' => $user->national_id, 'student_number' => $user->student_number, 'hall_slot_id' => $firstSlot->id, 'reserve_date' => $firstDate->toDateString()])->assertCreated();
        $this->postJson('/api/reservations', ['national_id' => $user->national_id, 'student_number' => $user->student_number, 'hall_slot_id' => $secondSlot->id, 'reserve_date' => $secondDate->toDateString()])
            ->assertUnprocessable()->assertJsonPath('message', 'تعداد رزروهای فعال آینده شما به سقف مجاز رسیده است.');
    }
}
