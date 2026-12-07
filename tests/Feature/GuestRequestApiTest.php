<?php

namespace Tests\Feature;

use App\Models\GuestRequest;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

class GuestRequestApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_request_requires_a_captcha(): void
    {
        $this->postJson('/api/guest-requests', $this->payload())
            ->assertStatus(422)
            ->assertJsonValidationErrors(['captcha_key', 'captcha_answer']);
    }

    public function test_guest_request_is_accepted_without_any_registered_account(): void
    {
        $key = 'guest-'.uniqid();
        Cache::put('captcha:'.$key, 'ABC12', now()->addMinutes(3));

        $this->postJson('/api/guest-requests', [
            ...$this->payload(),
            'captcha_key' => $key,
            'captcha_answer' => 'ABC12',
        ])->assertCreated();

        $this->assertDatabaseHas('guest_requests', [
            'guest_national_id' => '1234567891',
            'host_user_id' => null,
            'guest_user_id' => null,
        ]);
    }

    public function test_guest_request_rejects_a_national_id_with_a_bad_check_digit(): void
    {
        $key = 'guest-'.uniqid();
        Cache::put('captcha:'.$key, 'ABC12', now()->addMinutes(3));

        $this->postJson('/api/guest-requests', [
            ...$this->payload(),
            'guest_national_id' => '1234567890',
            'captcha_key' => $key,
            'captcha_answer' => 'ABC12',
        ])->assertStatus(422)->assertJsonValidationErrors(['guest_national_id']);
    }

    public function test_guest_request_list_keeps_nights_and_status_fields(): void
    {
        $host = User::factory()->create(['samad_verified_at' => now()]);
        GuestRequest::create([
            'host_user_id' => $host->id,
            'host_student_number' => (string) $host->student_number,
            'guest_first_name' => 'مهمان',
            'guest_last_name' => 'آزمایشی',
            'guest_national_id' => '1234567891',
            'guest_phone' => '09121234567',
            'nights' => 2,
            'arrival_date' => now()->addDay()->toDateString(),
            'status' => 'pending',
        ]);

        $this->actingAs($host, 'sanctum')
            ->getJson('/api/guest-requests')
            ->assertOk()
            ->assertJsonPath('data.0.nights', 2)
            ->assertJsonPath('data.0.status', 'pending');
    }

    /**
     * @return array<string, mixed>
     */
    private function payload(): array
    {
        return [
            'host_student_number' => '40123456',
            'guest_first_name' => 'مهمان',
            'guest_last_name' => 'آزمایشی',
            'guest_national_id' => '1234567891',
            'guest_phone' => '09121234567',
            'guest_university' => null,
            'nights' => 1,
            'arrival_date' => now()->addDay()->toDateString(),
        ];
    }
}
