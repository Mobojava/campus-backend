<?php

namespace Tests\Feature;

use App\Filament\Resources\Admins\AdminResource;
use App\Filament\Resources\Admins\Pages\ManageAdmins;
use App\Filament\Resources\Roles\Pages\ManageRoles;
use App\Filament\Resources\Roles\RoleResource;
use App\Models\ActivityLog;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;
use Tests\TestCase;

class AdminRoleManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_super_admin_can_create_an_admin_with_a_role(): void
    {
        $superAdmin = User::factory()->admin()->create();
        $supportRole = Role::query()->where('name', 'support_agent')->sole();

        $this->actingAs($superAdmin);

        Livewire::test(ManageAdmins::class)
            ->callAction('create', data: [
                'first_name' => 'مریم',
                'last_name' => 'احمدی',
                'national_id' => '2222222222',
                'student_number' => 'STAFF-2001',
                'phone' => '09120000001',
                'password' => 'Secret@123',
                'gender' => 'female',
                'roles' => [$supportRole->id],
            ])
            ->assertHasNoFormErrors();

        $admin = User::query()->where('national_id', '2222222222')->sole();

        $this->assertSame('admin', $admin->role);
        $this->assertSame('active', $admin->status);
        $this->assertTrue($admin->hasRole('support_agent'));
        $this->assertFalse($admin->isSuperAdmin());
        $this->assertTrue(Hash::check('Secret@123', $admin->password));

        $log = ActivityLog::query()->where('action', 'admin.created')->sole();

        $this->assertSame($superAdmin->id, $log->user_id);
        $this->assertSame($admin->id, $log->subject_id);
        $this->assertSame(['roles' => ['support_agent']], $log->properties);
    }

    public function test_admin_role_changes_are_saved_and_logged(): void
    {
        $superAdmin = User::factory()->admin()->create();
        $target = User::factory()->admin()->create();
        $viewerRole = Role::query()->where('name', 'viewer')->sole();

        $this->actingAs($superAdmin);

        Livewire::test(ManageAdmins::class)
            ->callTableAction('edit', $target, data: [
                'first_name' => $target->first_name,
                'last_name' => $target->last_name,
                'national_id' => $target->national_id,
                'student_number' => $target->student_number,
                'phone' => $target->phone,
                'gender' => $target->gender,
                'roles' => [$viewerRole->id],
            ])
            ->assertHasNoFormErrors();

        $target->refresh();

        $this->assertTrue($target->hasRole('viewer'));
        $this->assertFalse($target->isSuperAdmin());

        $log = ActivityLog::query()->where('action', 'admin.updated')->sole();

        $this->assertSame($target->id, $log->subject_id);
        $this->assertSame(['roles' => ['viewer']], $log->properties);
    }

    public function test_admin_cannot_change_own_role_or_block_own_account(): void
    {
        $superAdmin = User::factory()->admin()->create();
        $viewerRole = Role::query()->where('name', 'viewer')->sole();

        $this->actingAs($superAdmin);

        Livewire::test(ManageAdmins::class)
            ->callTableAction('edit', $superAdmin, data: [
                'first_name' => 'نام تازه',
                'last_name' => $superAdmin->last_name,
                'national_id' => $superAdmin->national_id,
                'student_number' => $superAdmin->student_number,
                'phone' => $superAdmin->phone,
                'gender' => $superAdmin->gender,
                'roles' => [$viewerRole->id],
            ])
            ->assertHasNoFormErrors()
            ->assertTableActionHidden('toggleStatus', $superAdmin);

        $superAdmin->refresh();

        $this->assertSame('نام تازه', $superAdmin->first_name);
        $this->assertTrue($superAdmin->isSuperAdmin());
        $this->assertFalse(AdminResource::canDelete($superAdmin));
    }

    public function test_super_admin_can_block_another_admin(): void
    {
        $superAdmin = User::factory()->admin()->create();
        $target = User::factory()->admin()->create();

        $this->actingAs($superAdmin);

        Livewire::test(ManageAdmins::class)
            ->callTableAction('toggleStatus', $target);

        $target->refresh();

        $this->assertSame('disabled', $target->status);
        $this->assertDatabaseHas('activity_logs', [
            'action' => 'admin.blocked',
            'subject_type' => User::class,
            'subject_id' => $target->id,
            'user_id' => $superAdmin->id,
        ]);
    }

    public function test_super_admin_can_create_and_edit_a_custom_role(): void
    {
        $superAdmin = User::factory()->admin()->create();

        $this->actingAs($superAdmin);

        Livewire::test(ManageRoles::class)
            ->callAction('create', data: [
                'name' => 'custom_support',
                'label' => 'پشتیبان ارشد',
                'description' => 'پاسخ‌گویی و مشاهدهٔ دانشجویان.',
                'permissions' => ['dashboard.view', 'tickets.view', 'users.view'],
            ])
            ->assertHasNoFormErrors();

        $role = Role::query()->where('name', 'custom_support')->sole();

        $this->assertSame('پشتیبان ارشد', $role->label);
        $this->assertFalse($role->is_preset);
        $this->assertEqualsCanonicalizing(
            ['dashboard.view', 'tickets.view', 'users.view'],
            $role->permissions()->pluck('name')->all(),
        );

        $this->assertDatabaseHas('activity_logs', [
            'action' => 'role.created',
            'subject_type' => Role::class,
            'subject_id' => $role->id,
        ]);

        Livewire::test(ManageRoles::class)
            ->callTableAction('edit', $role, data: [
                'label' => 'پشتیبان ویژه',
                'description' => 'دسترسی محدود پشتیبانی.',
                'permissions' => ['dashboard.view', 'tickets.view'],
            ])
            ->assertHasNoFormErrors();

        $role->refresh();

        $this->assertSame('پشتیبان ویژه', $role->label);
        $this->assertEqualsCanonicalizing(
            ['dashboard.view', 'tickets.view'],
            $role->permissions()->pluck('name')->all(),
        );

        $this->assertDatabaseHas('activity_logs', [
            'action' => 'role.updated',
            'subject_type' => Role::class,
            'subject_id' => $role->id,
        ]);
    }

    public function test_super_admin_role_is_locked_and_preset_roles_cannot_be_deleted(): void
    {
        $superAdmin = User::factory()->admin()->create();
        $superRole = Role::query()->where('name', 'super_admin')->sole();
        $viewerRole = Role::query()->where('name', 'viewer')->sole();
        $customRole = Role::create([
            'name' => 'temporary_role',
            'guard_name' => 'web',
            'label' => 'نقش موقت',
            'is_preset' => false,
        ]);

        $this->actingAs($superAdmin);

        $this->assertFalse(RoleResource::canEdit($superRole));
        $this->assertFalse(RoleResource::canDelete($superRole));
        $this->assertTrue(RoleResource::canEdit($viewerRole));
        $this->assertFalse(RoleResource::canDelete($viewerRole));
        $this->assertTrue(RoleResource::canDelete($customRole));
    }

    public function test_custom_role_can_be_deleted_and_the_action_is_logged(): void
    {
        $superAdmin = User::factory()->admin()->create();
        $customRole = Role::create([
            'name' => 'temporary_role',
            'guard_name' => 'web',
            'label' => 'نقش موقت',
            'is_preset' => false,
        ]);

        $this->actingAs($superAdmin);

        Livewire::test(ManageRoles::class)
            ->callTableAction('delete', $customRole);

        $this->assertDatabaseMissing('roles', ['id' => $customRole->id]);
        $this->assertDatabaseHas('activity_logs', [
            'action' => 'role.deleted',
            'subject_type' => Role::class,
            'subject_id' => $customRole->id,
        ]);
    }
}
