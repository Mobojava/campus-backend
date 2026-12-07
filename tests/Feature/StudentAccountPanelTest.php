<?php

namespace Tests\Feature;

use App\Filament\Resources\Users\Pages\ManageUsers;
use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;
use Tests\TestCase;

class StudentAccountPanelTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_creates_a_student_with_a_generated_initial_password(): void
    {
        $this->actingAs(User::factory()->admin()->create());

        Livewire::test(ManageUsers::class)
            ->callAction('create', data: [
                'first_name' => 'سارا',
                'last_name' => 'احمدی',
                'national_id' => '1234567891',
                'student_number' => '40123456',
                'gender' => 'female',
                'course_type' => 'daily',
            ])
            ->assertHasNoFormErrors()
            ->assertNotified('حساب دانشجو ساخته شد');

        $user = User::query()->where('student_number', '40123456')->sole();

        $this->assertSame('student', $user->role);
        $this->assertSame('active', $user->status);
        $this->assertSame('direct', $user->auth_source);
        $this->assertTrue($user->must_change_password);
        $this->assertNotNull($user->initial_password_expires_at);
        $this->assertTrue(Hash::check('1234567891', $user->password));
        $this->assertNotSame('1234567891', $user->password);

        $this->assertDatabaseHas('activity_logs', [
            'action' => 'user.created',
            'subject_id' => $user->id,
        ]);

        $log = ActivityLog::query()->where('action', 'user.created')->sole();
        $this->assertStringNotContainsString('1234567891', json_encode($log->properties));
    }

    public function test_students_are_created_with_evening_course_type_by_default(): void
    {
        $this->actingAs(User::factory()->admin()->create());

        Livewire::test(ManageUsers::class)
            ->callAction('create', data: [
                'first_name' => 'مریم',
                'last_name' => 'کریمی',
                'national_id' => '1234567891',
                'student_number' => '40123499',
                'gender' => 'female',
            ])
            ->assertHasNoFormErrors();

        $this->assertSame('evening', User::query()->where('student_number', '40123499')->sole()->course_type);
    }

    public function test_national_id_must_have_a_valid_check_digit_and_be_unique(): void
    {
        $this->actingAs(User::factory()->admin()->create());
        User::factory()->create(['national_id' => '1111111111']);

        Livewire::test(ManageUsers::class)
            ->callAction('create', data: $this->createData(['national_id' => '1234567890']))
            ->assertHasFormErrors(['national_id']);

        Livewire::test(ManageUsers::class)
            ->callAction('create', data: $this->createData(['national_id' => '1111111111']))
            ->assertHasFormErrors(['national_id']);

        $this->assertDatabaseCount('users', 2);
    }

    public function test_reset_requires_identity_confirmation_and_revokes_tokens(): void
    {
        $this->actingAs(User::factory()->admin()->create());
        $student = User::factory()->create(['national_id' => '1234567891', 'student_number' => '40123456']);
        $student->createToken('android');

        Livewire::test(ManageUsers::class)
            ->callTableAction('resetPassword', $student, data: ['identity_verified' => false])
            ->assertHasFormErrors(['identity_verified']);

        $this->assertFalse($student->fresh()->must_change_password);

        Livewire::test(ManageUsers::class)
            ->callTableAction('resetPassword', $student, data: ['identity_verified' => true])
            ->assertNotified('گذرواژهٔ اولیهٔ تازه ساخته شد');

        $student->refresh();

        $this->assertTrue($student->must_change_password);
        $this->assertNotNull($student->initial_password_expires_at);
        $this->assertSame(0, $student->tokens()->count());
        $this->assertTrue(Hash::check('1234567891', $student->password));
        $this->assertDatabaseHas('activity_logs', [
            'action' => 'user.password_reset',
            'subject_id' => $student->id,
        ]);
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function createData(array $overrides = []): array
    {
        return array_merge([
            'first_name' => 'سارا',
            'last_name' => 'احمدی',
            'national_id' => '1234567891',
            'student_number' => '40123456',
            'gender' => 'female',
            'course_type' => 'daily',
        ], $overrides);
    }
}
