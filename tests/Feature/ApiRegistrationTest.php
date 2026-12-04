<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ApiRegistrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_registration_is_closed_and_creates_no_account(): void
    {
        $this->postJson('/api/register', [
            'first_name' => 'Test',
            'last_name' => 'Student',
            'national_id' => '1234567891',
            'student_number' => 'STU-1001',
            'password' => 'ChangeMe@123',
        ])
            ->assertForbidden()
            ->assertJsonPath('code', 'registration_closed')
            ->assertJsonPath('message', 'ثبت‌نام آزاد نیست؛ ادمین حساب را می‌سازد.');

        $this->assertDatabaseCount('users', 0);
        $this->assertDatabaseMissing('activity_logs', ['action' => 'register']);
    }
}
