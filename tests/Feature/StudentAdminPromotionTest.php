<?php

namespace Tests\Feature;

use App\Filament\Resources\Admins\AdminResource;
use App\Filament\Resources\Users\Pages\ManageUsers;
use App\Filament\Resources\Users\UserResource;
use App\Models\ActivityLog;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class StudentAdminPromotionTest extends TestCase
{
    use RefreshDatabase;

    public function test_super_admin_can_promote_a_student_to_admin_with_a_role(): void
    {
        $superAdmin = User::factory()->admin()->create();
        $student = User::factory()->create();
        $viewerRole = Role::query()->where('name', 'viewer')->sole();

        $this->actingAs($superAdmin);

        Livewire::test(ManageUsers::class)
            ->callTableAction('promoteToAdmin', $student, data: [
                'roles' => [$viewerRole->id],
            ])
            ->assertHasNoFormErrors();

        $student->refresh();

        $this->assertSame('admin', $student->role);
        $this->assertSame('active', $student->status);
        $this->assertNotNull($student->approved_at);
        $this->assertTrue($student->hasRole('viewer'));
        $this->assertFalse($student->isSuperAdmin());

        $this->assertFalse(UserResource::getEloquentQuery()->whereKey($student->id)->exists());
        $this->assertTrue(AdminResource::getEloquentQuery()->whereKey($student->id)->exists());

        $log = ActivityLog::query()->where('action', 'admin.promoted')->sole();

        $this->assertSame($superAdmin->id, $log->user_id);
        $this->assertSame($student->id, $log->subject_id);
        $this->assertSame(['roles' => ['viewer']], $log->properties);
    }

    public function test_admin_without_promotion_permission_does_not_see_the_action(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $admin->assignRole('viewer');
        $student = User::factory()->create();

        $this->actingAs($admin);

        Livewire::test(ManageUsers::class)
            ->assertTableActionHidden('promoteToAdmin', $student);

        $this->assertSame('student', $student->fresh()->role);
    }
}
