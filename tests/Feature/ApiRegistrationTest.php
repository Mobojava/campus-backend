<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class ApiRegistrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_registration_creates_a_pending_user_and_logs_the_event(): void
    {
        Cache::put('captcha:registration-key', 'K8M2Q', now()->addMinutes(3));

        $response = $this->postJson('/api/register', [
            'first_name' => 'Test',
            'last_name' => 'Student',
            'national_id' => '1234567891',
            'student_number' => 'STU-1001',
            'password' => 'ChangeMe@123',
            'captcha_key' => 'registration-key',
            'captcha_answer' => 'K8M2Q',
        ]);

        $response->assertCreated()->assertJsonPath('data.status', 'pending');
        $this->assertDatabaseHas('users', [
            'national_id' => '1234567891',
            'student_number' => 'STU-1001',
            'gender' => 'male',
            'status' => 'pending',
        ]);
        $this->assertTrue(Hash::check('ChangeMe@123', User::where('national_id', '1234567891')->value('password')));
        $this->assertDatabaseHas('activity_logs', ['action' => 'register']);
    }

    public function test_captcha_answer_is_consumed_once(): void
    {
        Cache::put('captcha:single-use-key', 'A2B3C', now()->addMinutes(3));

        $payload = [
            'first_name' => 'Test',
            'last_name' => 'Student',
            'national_id' => '1234567891',
            'student_number' => 'STU-1002',
            'password' => 'ChangeMe@123',
            'captcha_key' => 'single-use-key',
            'captcha_answer' => 'A2B3C',
        ];

        $this->postJson('/api/register', $payload)->assertCreated();
        $payload['student_number'] = 'STU-1003';
        $this->postJson('/api/register', $payload)->assertUnprocessable();
    }
}
