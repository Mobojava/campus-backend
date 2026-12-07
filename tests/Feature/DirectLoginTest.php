<?php

namespace Tests\Feature;

use App\Enums\NotificationType;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class DirectLoginTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_methods_report_direct_enabled_and_samad_disabled_by_default(): void
    {
        config(['services.samad.enabled' => false]);

        $this->getJson('/api/auth/methods')
            ->assertOk()
            ->assertJsonPath('direct', true)
            ->assertJsonPath('samad', false);
    }

    public function test_student_logs_in_with_all_three_identity_fields(): void
    {
        $user = $this->student();

        $response = $this->login($user->student_number, $user->national_id, 'Secret@123');

        $response->assertOk()
            ->assertJsonPath('data.id', $user->id)
            ->assertJsonPath('must_change_password', false)
            ->assertJsonPath('token_type', 'Bearer');

        $this->withToken($response->json('token'))
            ->getJson('/api/me')
            ->assertOk()
            ->assertJsonPath('data.id', $user->id);

        $this->assertDatabaseHas('activity_logs', ['action' => 'login', 'subject_id' => $user->id]);
    }

    public function test_persian_and_arabic_digits_are_normalized_before_matching(): void
    {
        $user = $this->student(['student_number' => '40123456', 'national_id' => '1234567891']);

        $this->login('۴۰۱۲۳۴۵۶', '۱۲۳۴۵۶۷۸۹۱', 'Secret@123')->assertOk();
    }

    public function test_every_identity_or_password_failure_returns_the_same_error(): void
    {
        $user = $this->student();

        $responses = [
            $this->login('99999999', $user->national_id, 'Secret@123'),
            $this->login($user->student_number, '9999999999', 'Secret@123'),
            $this->login($user->student_number, $user->national_id, 'Wrong@123'),
        ];

        foreach ($responses as $response) {
            $response->assertUnauthorized()
                ->assertJsonPath('code', 'invalid_credentials')
                ->assertJsonPath('message', 'اطلاعات واردشده درست نیست.');
        }
    }

    public function test_repeated_failures_lock_the_account_temporarily(): void
    {
        $user = $this->student();

        for ($attempt = 0; $attempt < 5; $attempt++) {
            $this->login($user->student_number, $user->national_id, 'Wrong@123')->assertUnauthorized();
        }

        $this->login($user->student_number, $user->national_id, 'Secret@123')
            ->assertStatus(429)
            ->assertJsonPath('code', 'too_many_attempts')
            ->assertHeader('Retry-After');
    }

    public function test_user_with_initial_password_can_only_use_the_allowed_endpoints_until_changing_it(): void
    {
        $user = $this->student([
            'must_change_password' => true,
            'initial_password_expires_at' => now()->addDays(10),
        ]);
        $this->enableNotificationsFor($user);

        $oldToken = $this->login($user->student_number, $user->national_id, 'Secret@123')
            ->assertOk()
            ->assertJsonPath('must_change_password', true)
            ->json('token');

        $this->withToken($oldToken)->getJson('/api/me')->assertOk();
        $this->withToken($oldToken)->getJson('/api/notifications')
            ->assertForbidden()
            ->assertJsonPath('code', 'password_change_required');

        $response = $this->withToken($oldToken)->postJson('/api/auth/change-password', [
            'current_password' => 'Secret@123',
            'password' => 'NewSecret@456',
            'password_confirmation' => 'NewSecret@456',
        ])->assertOk()->assertJsonPath('must_change_password', false);

        $user->refresh();
        $this->assertFalse($user->must_change_password);
        $this->assertNull($user->initial_password_expires_at);
        $this->assertTrue(Hash::check('NewSecret@456', $user->password));
        $this->assertSame(1, $user->tokens()->count());

        $this->app['auth']->forgetGuards();

        $this->withToken($oldToken)->getJson('/api/me')->assertUnauthorized();
        $this->withToken($response->json('token'))->getJson('/api/me')->assertOk();

        $this->assertDatabaseHas('notifications', [
            'user_id' => $user->id,
            'type' => NotificationType::PasswordChanged->value,
        ]);
    }

    public function test_expired_initial_password_is_rejected_before_issuing_a_token(): void
    {
        $user = $this->student([
            'must_change_password' => true,
            'initial_password_expires_at' => now()->subDay(),
        ]);

        $this->login($user->student_number, $user->national_id, 'Secret@123')
            ->assertForbidden()
            ->assertJsonPath('code', 'initial_password_expired');

        $this->assertSame(0, $user->tokens()->count());
    }

    public function test_new_password_rejects_identity_data_common_passwords_and_the_current_password(): void
    {
        $user = $this->student();

        $token = $this->login($user->student_number, $user->national_id, 'Secret@123')->json('token');

        $attempts = [
            $user->national_id,
            'password1',
            'Secret@123',
        ];

        foreach ($attempts as $password) {
            $this->withToken($token)->postJson('/api/auth/change-password', [
                'current_password' => 'Secret@123',
                'password' => $password,
                'password_confirmation' => $password,
            ])->assertUnprocessable()->assertJsonValidationErrors('password');
        }

        $this->assertTrue(Hash::check('Secret@123', $user->fresh()->password));
    }

    public function test_logout_all_revokes_every_token_of_the_account(): void
    {
        $user = $this->student();

        $first = $this->login($user->student_number, $user->national_id, 'Secret@123')->json('token');
        $second = $user->createToken('android')->plainTextToken;

        $this->withToken($first)->postJson('/api/auth/logout-all')->assertOk();

        $this->assertSame(0, $user->tokens()->count());

        $this->app['auth']->forgetGuards();

        $this->withToken($first)->getJson('/api/me')->assertUnauthorized();
        $this->withToken($second)->getJson('/api/me')->assertUnauthorized();
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    private function student(array $overrides = []): User
    {
        return User::factory()->create(array_merge([
            'student_number' => '40123456',
            'national_id' => '1234567891',
            'password' => 'Secret@123',
            'status' => 'active',
        ], $overrides));
    }

    private function login(string $studentNumber, string $nationalId, string $password)
    {
        $key = 'test-'.uniqid();
        Cache::put('captcha:'.$key, 'ABC12', now()->addMinutes(3));

        return $this->postJson('/api/login', [
            'student_number' => $studentNumber,
            'national_id' => $nationalId,
            'password' => $password,
            'captcha_key' => $key,
            'captcha_answer' => 'ABC12',
        ]);
    }
}
