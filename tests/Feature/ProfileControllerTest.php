<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class ProfileControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_profile_returns_all_user_information(): void
    {
        $user = User::factory()->create([
            'first_name' => 'سارا',
            'last_name' => 'احمدی',
            'national_id' => '0012345678',
            'student_number' => '40123456',
            'phone' => '09121234567',
            'gender' => 'female',
            'approved_at' => '2026-11-20 10:00:00',
        ]);
        $user->forceFill([
            'created_at' => '2026-11-19 09:30:00',
            'updated_at' => '2026-11-21 12:15:00',
        ])->save();

        $response = $this->actingAs($user)->getJson('/api/profile');

        $response->assertOk()
            ->assertJsonPath('data.id', $user->id)
            ->assertJsonPath('data.first_name', 'سارا')
            ->assertJsonPath('data.last_name', 'احمدی')
            ->assertJsonPath('data.full_name', 'سارا احمدی')
            ->assertJsonPath('data.national_id', '001****678')
            ->assertJsonPath('data.student_number', '40123456')
            ->assertJsonPath('data.phone', '09121234567')
            ->assertJsonPath('data.gender', 'female')
            ->assertJsonPath('data.role', 'student')
            ->assertJsonPath('data.status', 'active')
            ->assertJsonPath('data.has_password', true)
            ->assertJsonPath('data.approved_at', '1405/08/29 10:00')
            ->assertJsonPath('data.created_at', '1405/08/28 09:30')
            ->assertJsonPath('data.updated_at', '1405/08/30 12:15');

        $data = $response->json('data');
        $this->assertArrayNotHasKey('password', $data);
        $this->assertArrayNotHasKey('TOKEN', $data);
        $this->assertArrayNotHasKey('remember_token', $data);
    }

    #[DataProvider('passwordStates')]
    public function test_profile_reports_whether_a_local_password_exists(?string $password, bool $expected): void
    {
        $user = User::factory()->create(['password' => $password]);

        $this->actingAs($user)
            ->getJson('/api/profile')
            ->assertOk()
            ->assertJsonPath('data.has_password', $expected);
    }

    public function test_profile_endpoints_require_authentication(): void
    {
        $this->getJson('/api/profile')->assertUnauthorized();
        $this->putJson('/api/profile', [])->assertUnauthorized();
        $this->putJson('/api/profile/password', [])->assertUnauthorized();
    }

    public function test_inactive_user_cannot_view_or_edit_profile(): void
    {
        $user = User::factory()->pending()->create();

        $this->actingAs($user)
            ->getJson('/api/profile')
            ->assertForbidden()
            ->assertJsonPath('status', 'pending');

        $this->actingAs($user)
            ->patchJson('/api/profile', ['first_name' => 'تغییر'])
            ->assertForbidden();

        $this->actingAs($user)
            ->putJson('/api/profile/password', [
                'password' => 'new-password',
                'password_confirmation' => 'new-password',
            ])
            ->assertForbidden();
    }

    public function test_user_can_update_editable_profile_fields(): void
    {
        $user = User::factory()->create([
            'first_name' => 'قدیم',
            'last_name' => 'قدیمی',
            'phone' => '09120000000',
            'gender' => 'female',
        ]);

        $response = $this->actingAs($user)->patchJson('/api/profile', [
            'first_name' => 'نیما',
            'last_name' => 'کریمی',
            'phone' => '۰۹۱۲۳۴۵۶۷۸۹',
            'gender' => 'male',
        ]);

        $response->assertOk()
            ->assertJsonPath('message', 'اطلاعات پروفایل با موفقیت به‌روزرسانی شد.')
            ->assertJsonPath('data.first_name', 'نیما')
            ->assertJsonPath('data.last_name', 'کریمی')
            ->assertJsonPath('data.full_name', 'نیما کریمی')
            ->assertJsonPath('data.phone', '09123456789')
            ->assertJsonPath('data.gender', 'male');

        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'first_name' => 'نیما',
            'last_name' => 'کریمی',
            'phone' => '09123456789',
            'gender' => 'male',
        ]);
        $this->assertDatabaseHas('activity_logs', [
            'action' => 'profile.updated',
            'user_id' => $user->id,
            'subject_id' => $user->id,
        ]);
    }

    public function test_profile_update_can_clear_phone_without_changing_other_fields(): void
    {
        $user = User::factory()->create([
            'first_name' => 'سارا',
            'last_name' => 'احمدی',
            'phone' => '09121234567',
        ]);

        $this->actingAs($user)
            ->patchJson('/api/profile', ['phone' => ''])
            ->assertOk()
            ->assertJsonPath('data.phone', null)
            ->assertJsonPath('data.first_name', 'سارا')
            ->assertJsonPath('data.last_name', 'احمدی');

        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'phone' => null,
            'first_name' => 'سارا',
            'last_name' => 'احمدی',
        ]);
    }

    public function test_profile_update_ignores_identity_and_privilege_fields(): void
    {
        $user = User::factory()->create([
            'first_name' => 'قدیم',
            'national_id' => '1234567890',
            'student_number' => 'STU-1000',
            'role' => 'student',
            'status' => 'active',
        ]);
        $originalPassword = $user->password;

        $response = $this->actingAs($user)->putJson('/api/profile', [
            'first_name' => 'جدید',
            'national_id' => '9999999999',
            'student_number' => 'HACKED-1000',
            'role' => 'admin',
            'status' => 'disabled',
            'approved_at' => '2020-01-01 00:00:00',
            'password' => 'hacked-password',
        ]);

        $response->assertOk()
            ->assertJsonPath('data.first_name', 'جدید')
            ->assertJsonPath('data.national_id', '123****890')
            ->assertJsonPath('data.student_number', 'STU-1000')
            ->assertJsonPath('data.role', 'student')
            ->assertJsonPath('data.status', 'active');

        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'national_id' => '1234567890',
            'student_number' => 'STU-1000',
            'role' => 'student',
            'status' => 'active',
            'password' => $originalPassword,
        ]);
        $this->assertNull($user->fresh()->approved_at);
    }

    #[DataProvider('invalidProfileFields')]
    public function test_profile_update_rejects_invalid_editable_fields(array $payload, string $field, string $message): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->patchJson('/api/profile', $payload)
            ->assertUnprocessable()
            ->assertJsonValidationErrors($field)
            ->assertJsonPath("errors.{$field}.0", $message);

        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'first_name' => $user->first_name,
            'last_name' => $user->last_name,
            'phone' => $user->phone,
            'gender' => $user->gender,
        ]);
    }

    public function test_user_can_change_password_with_current_password(): void
    {
        $user = User::factory()->create(['password' => 'current-password']);
        $originalPassword = $user->password;

        $response = $this->actingAs($user)->putJson('/api/profile/password', [
            'current_password' => 'current-password',
            'password' => 'new-password',
            'password_confirmation' => 'new-password',
        ]);

        $response->assertOk()
            ->assertJsonPath('message', 'گذرواژه با موفقیت تغییر کرد.');

        $this->assertTrue(Hash::check('new-password', $user->fresh()->password));
        $this->assertFalse(Hash::check('current-password', $user->fresh()->password));
        $this->assertNotSame($originalPassword, $user->fresh()->password);
        $this->assertDatabaseHas('activity_logs', [
            'action' => 'profile.password_changed',
            'user_id' => $user->id,
        ]);
    }

    public function test_password_change_requires_the_correct_current_password(): void
    {
        $user = User::factory()->create(['password' => 'current-password']);
        $originalPassword = $user->password;

        $this->actingAs($user)
            ->putJson('/api/profile/password', [
                'current_password' => 'wrong-password',
                'password' => 'new-password',
                'password_confirmation' => 'new-password',
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('current_password')
            ->assertJsonPath('errors.current_password.0', 'رمز عبور فعلی نادرست است.');

        $this->assertSame($originalPassword, $user->fresh()->password);
        $this->assertDatabaseMissing('activity_logs', [
            'action' => 'profile.password_changed',
            'user_id' => $user->id,
        ]);
    }

    public function test_samad_user_without_local_password_can_set_one(): void
    {
        $user = User::factory()->create(['password' => null]);

        $this->actingAs($user)
            ->putJson('/api/profile/password', [
                'password' => 'new-password',
                'password_confirmation' => 'new-password',
            ])
            ->assertOk();

        $this->assertTrue(Hash::check('new-password', $user->fresh()->password));
    }

    #[DataProvider('invalidPasswordPayloads')]
    public function test_password_change_rejects_invalid_payload(array $payload, string $field, string $message): void
    {
        $user = User::factory()->create(['password' => 'current-password']);
        $originalPassword = $user->password;

        $this->actingAs($user)
            ->putJson('/api/profile/password', [
                'current_password' => 'current-password',
                ...$payload,
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors($field)
            ->assertJsonPath("errors.{$field}.0", $message);

        $this->assertSame($originalPassword, $user->fresh()->password);
    }

    public static function passwordStates(): array
    {
        return [
            'local password' => ['secret-password', true],
            'samad only' => [null, false],
        ];
    }

    public static function invalidProfileFields(): array
    {
        return [
            'empty first name' => [['first_name' => ''], 'first_name', 'وارد کردن نام الزامی است.'],
            'long last name' => [['last_name' => str_repeat('a', 61)], 'last_name', 'نام خانوادگی نباید بیشتر از 60 نویسه باشد.'],
            'long phone' => [['phone' => str_repeat('1', 16)], 'phone', 'شمارهٔ تلفن نباید بیشتر از ۱۵ نویسه باشد.'],
            'invalid gender' => [['gender' => 'other'], 'gender', 'جنسیت انتخاب‌شده معتبر نیست.'],
        ];
    }

    public static function invalidPasswordPayloads(): array
    {
        return [
            'missing new password' => [[], 'password', 'وارد کردن گذرواژهٔ تازه الزامی است.'],
            'short new password' => [['password' => 'short', 'password_confirmation' => 'short'], 'password', 'گذرواژه باید حداقل ۸ نویسه باشد.'],
            'mismatched confirmation' => [['password' => 'new-password', 'password_confirmation' => 'different-password'], 'password', 'تکرار گذرواژه با گذرواژهٔ تازه مطابقت ندارد.'],
        ];
    }
}
