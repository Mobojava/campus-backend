<?php

namespace Tests\Feature;

use App\Models\Hall;
use App\Models\HallSlot;
use App\Services\CreateHallSlots;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class CreateHallSlotsTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_creates_one_slot_for_each_selected_weekday(): void
    {
        $hall = Hall::create(['name' => 'سالن اصلی', 'type' => 'gym']);

        $result = app(CreateHallSlots::class)->handle([
            'hall_id' => $hall->id,
            'weekdays' => [0, 2, 4],
            'start_time' => '09:00',
            'end_time' => '10:00',
        ]);

        $this->assertSame([0, 2, 4], $result['created']);
        $this->assertSame([], $result['duplicates']);
        $this->assertDatabaseCount('hall_slots', 3);
    }

    public function test_it_skips_a_duplicate_day_and_creates_the_other_selected_day(): void
    {
        $hall = Hall::create(['name' => 'سالن اصلی', 'type' => 'gym']);
        HallSlot::create(['hall_id' => $hall->id, 'weekday' => 0, 'start_time' => '09:00', 'end_time' => '10:00']);

        $result = app(CreateHallSlots::class)->handle([
            'hall_id' => $hall->id,
            'weekdays' => [0, 1],
            'start_time' => '09:00',
            'end_time' => '10:00',
        ]);

        $this->assertSame([1], $result['created']);
        $this->assertSame([0], $result['duplicates']);
        $this->assertDatabaseCount('hall_slots', 2);
    }

    public function test_it_skips_an_overlapping_day_and_creates_the_other_selected_day(): void
    {
        $hall = Hall::create(['name' => 'سالن اصلی', 'type' => 'gym']);
        HallSlot::create(['hall_id' => $hall->id, 'weekday' => 0, 'start_time' => '10:00', 'end_time' => '11:00']);

        $result = app(CreateHallSlots::class)->handle([
            'hall_id' => $hall->id,
            'weekdays' => [0, 1],
            'start_time' => '09:30',
            'end_time' => '10:30',
        ]);

        $this->assertSame([1], $result['created']);
        $this->assertSame([0], $result['duplicates']);
        $this->assertDatabaseCount('hall_slots', 2);
    }

    public function test_it_rejects_an_end_time_before_the_start_time(): void
    {
        $hall = Hall::create(['name' => 'سالن اصلی', 'type' => 'gym']);

        try {
            app(CreateHallSlots::class)->handle([
                'hall_id' => $hall->id,
                'weekdays' => [0],
                'start_time' => '10:00',
                'end_time' => '09:00',
            ]);
            $this->fail('Validation should reject an invalid time range.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('end_time', $exception->errors());
        }
    }
}
