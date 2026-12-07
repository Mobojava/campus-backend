<?php

namespace Tests\Feature;

use App\Models\Dormitory;
use App\Models\GuestAssignment;
use App\Models\GuestRequest;
use App\Models\Setting;
use App\Models\User;
use App\Services\GuestAvailabilityService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use Tests\TestCase;

class GuestCapacityApiTest extends TestCase
{
    use RefreshDatabase;

    private const TODAY = '2026-12-06';

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo(Carbon::parse(self::TODAY.' 10:00:00', 'Asia/Tehran'));
    }

    public function test_request_is_rejected_when_dormitory_is_full_on_a_covered_night(): void
    {
        $dormitory = $this->dormitory(capacity: 1);
        $this->guestRequest($dormitory, '2026-12-06', 1, 'approved');

        $this->postJson('/api/guest-requests', $this->payload([
            'dormitory_id' => $dormitory->id,
            'arrival_date' => '2026-12-06',
            'nights' => 1,
        ]))
            ->assertStatus(422)
            ->assertJsonValidationErrors(['dormitory_id'])
            ->assertJsonPath('errors.dormitory_id.0', fn (string $message): bool => str_contains($message, 'تکمیل است'));

        $this->assertDatabaseCount('guest_requests', 1);
    }

    public function test_request_is_accepted_when_capacity_remains(): void
    {
        $dormitory = $this->dormitory(capacity: 2);
        $this->guestRequest($dormitory, '2026-12-06', 2, 'pending');

        $this->postJson('/api/guest-requests', $this->payload([
            'dormitory_id' => $dormitory->id,
            'arrival_date' => '2026-12-07',
            'nights' => 1,
        ]))
            ->assertCreated()
            ->assertJsonPath('data.status', 'pending');

        $this->assertDatabaseCount('guest_requests', 2);
    }

    public function test_rejecting_a_request_frees_its_nights(): void
    {
        $dormitory = $this->dormitory(capacity: 1);
        $existing = $this->guestRequest($dormitory, '2026-12-06', 1, 'approved');

        $this->postJson('/api/guest-requests', $this->payload([
            'dormitory_id' => $dormitory->id,
            'arrival_date' => '2026-12-06',
            'nights' => 1,
        ]))->assertStatus(422);

        $existing->update(['status' => 'rejected']);

        $this->postJson('/api/guest-requests', $this->payload([
            'dormitory_id' => $dormitory->id,
            'arrival_date' => '2026-12-06',
            'nights' => 1,
        ]))->assertCreated();
    }

    public function test_arrival_date_outside_the_request_window_is_rejected(): void
    {
        $dormitory = $this->dormitory(capacity: 5);

        $this->postJson('/api/guest-requests', $this->payload([
            'dormitory_id' => $dormitory->id,
            'arrival_date' => '2026-12-13',
        ]))
            ->assertStatus(422)
            ->assertJsonValidationErrors(['arrival_date']);

        $this->postJson('/api/guest-requests', $this->payload([
            'dormitory_id' => $dormitory->id,
            'arrival_date' => '2026-12-12',
        ]))->assertCreated();
    }

    public function test_nights_above_the_configured_maximum_are_rejected(): void
    {
        $dormitory = $this->dormitory(capacity: 5);

        $this->postJson('/api/guest-requests', $this->payload([
            'dormitory_id' => $dormitory->id,
            'nights' => 2,
        ]))
            ->assertStatus(422)
            ->assertJsonValidationErrors(['nights']);

        Setting::updateOrCreate(['key' => 'guest_request_max_nights'], ['value' => '3']);

        $this->postJson('/api/guest-requests', $this->payload([
            'dormitory_id' => $dormitory->id,
            'nights' => 3,
        ]))->assertCreated();
    }

    public function test_weekly_request_limit_is_enforced_per_host(): void
    {
        Setting::updateOrCreate(['key' => 'guest_requests_per_week_limit'], ['value' => '1']);
        $dormitory = $this->dormitory(capacity: 5);
        $this->guestRequest($dormitory, '2026-12-06', 1, 'pending');

        $this->postJson('/api/guest-requests', $this->payload([
            'dormitory_id' => $dormitory->id,
            'arrival_date' => '2026-12-08',
        ]))
            ->assertStatus(422)
            ->assertJsonValidationErrors(['host_student_number']);

        Setting::updateOrCreate(['key' => 'guest_requests_per_week_limit'], ['value' => null]);

        $this->postJson('/api/guest-requests', $this->payload([
            'dormitory_id' => $dormitory->id,
            'arrival_date' => '2026-12-08',
        ]))->assertCreated();
    }

    public function test_last_bed_is_handed_to_only_one_sequential_request(): void
    {
        $dormitory = $this->dormitory(capacity: 1);

        $this->postJson('/api/guest-requests', $this->payload([
            'dormitory_id' => $dormitory->id,
            'arrival_date' => '2026-12-06',
        ]))->assertCreated();

        $this->postJson('/api/guest-requests', $this->payload([
            'dormitory_id' => $dormitory->id,
            'arrival_date' => '2026-12-06',
        ]))
            ->assertStatus(422)
            ->assertJsonValidationErrors(['dormitory_id']);

        $this->assertSame(1, GuestRequest::query()->where('dormitory_id', $dormitory->id)->count());
    }

    public function test_availability_counts_overlapping_nights_including_assigned_requests(): void
    {
        $dormitory = $this->dormitory(capacity: 3);
        $this->guestRequest($dormitory, '2026-12-06', 2, 'approved');

        $assigned = $this->guestRequest(null, '2026-12-07', 3, 'assigned');
        GuestAssignment::create([
            'guest_request_id' => $assigned->id,
            'dormitory_id' => $dormitory->id,
            'room_number' => '101',
            'assigned_by' => User::factory()->create()->id,
        ]);

        $this->getJson('/api/dormitories/'.$dormitory->id.'/availability?date=2026-12-06')
            ->assertOk()
            ->assertJsonPath('occupied', 1)
            ->assertJsonPath('remaining', 2)
            ->assertJsonPath('is_full', false);

        $this->getJson('/api/dormitories/'.$dormitory->id.'/availability?date=2026-12-07')
            ->assertOk()
            ->assertJsonPath('occupied', 2)
            ->assertJsonPath('remaining', 1);

        $this->getJson('/api/dormitories/'.$dormitory->id.'/availability?date=2026-12-08')
            ->assertOk()
            ->assertJsonPath('occupied', 1)
            ->assertJsonPath('remaining', 2);
    }

    public function test_dormitory_list_and_availability_endpoints_expose_the_window(): void
    {
        $active = $this->dormitory(capacity: 4);
        $inactive = $this->dormitory(capacity: 4, active: false);

        $this->getJson('/api/dormitories')
            ->assertOk()
            ->assertJsonPath('window.days', 7)
            ->assertJsonPath('window.from', '2026-12-06')
            ->assertJsonPath('window.to', '2026-12-12')
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $active->id)
            ->assertJsonPath('data.0.capacity', 4)
            ->assertJsonCount(7, 'data.0.availability');

        $this->getJson('/api/dormitories/'.$active->id.'/availability')->assertOk()->assertJsonPath('date', '2026-12-06');
        $this->getJson('/api/dormitories/'.$active->id.'/availability?date=2026-12-13')
            ->assertStatus(422)
            ->assertJsonValidationErrors(['date']);
        $this->getJson('/api/dormitories/'.$active->id.'/availability?date=06/12/2026')
            ->assertStatus(422)
            ->assertJsonValidationErrors(['date']);
        $this->getJson('/api/dormitories/'.$inactive->id.'/availability')->assertNotFound();
    }

    public function test_inactive_or_unknown_dormitory_is_rejected_on_create(): void
    {
        $inactive = $this->dormitory(capacity: 4, active: false);

        $this->postJson('/api/guest-requests', $this->payload(['dormitory_id' => $inactive->id]))
            ->assertStatus(422)
            ->assertJsonValidationErrors(['dormitory_id']);

        $this->postJson('/api/guest-requests', $this->payload(['dormitory_id' => 99999]))
            ->assertStatus(422)
            ->assertJsonValidationErrors(['dormitory_id']);
    }

    public function test_capacity_warning_lists_dates_when_approval_would_exceed_capacity(): void
    {
        $dormitory = $this->dormitory(capacity: 1);
        $request = $this->guestRequest($dormitory, '2026-12-06', 2, 'assigned');
        $this->guestRequest($dormitory, '2026-12-07', 1, 'approved');

        $warnings = app(GuestAvailabilityService::class)->capacityWarnings(
            $dormitory,
            $request->arrival_date->copy(),
            $request->nights,
            $request->id,
        );

        $this->assertCount(1, $warnings);
        $this->assertStringContainsString('1405/09/16', $warnings[0]);
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function payload(array $overrides = []): array
    {
        $key = 'guest-'.Str::random(10);
        Cache::put('captcha:'.$key, 'ABC12', now()->addMinutes(3));

        return [
            'host_student_number' => '40123456',
            'guest_first_name' => 'مهمان',
            'guest_last_name' => 'آزمایشی',
            'guest_national_id' => '1234567891',
            'guest_phone' => '09121234567',
            'nights' => 1,
            'arrival_date' => '2026-12-06',
            'captcha_key' => $key,
            'captcha_answer' => 'ABC12',
            ...$overrides,
        ];
    }

    private function dormitory(int $capacity, bool $active = true): Dormitory
    {
        return Dormitory::create([
            'name' => 'خوابگاه '.Str::random(6),
            'gender' => 'male',
            'capacity' => $capacity,
            'is_active' => $active,
        ]);
    }

    private function guestRequest(?Dormitory $dormitory, string $arrivalDate, int $nights, string $status): GuestRequest
    {
        return GuestRequest::create([
            'host_student_number' => '40123456',
            'guest_first_name' => 'مهمان',
            'guest_last_name' => 'موجود',
            'guest_national_id' => '1234567891',
            'guest_phone' => '09121234567',
            'dormitory_id' => $dormitory?->id,
            'nights' => $nights,
            'arrival_date' => $arrivalDate,
            'status' => $status,
        ]);
    }
}
