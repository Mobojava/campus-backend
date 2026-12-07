<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use App\Models\UserReport;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class StaffUserReportApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_cannot_access_staff_user_reports(): void
    {
        $this->getJson('/api/staff/users?q=test')->assertUnauthorized();
    }

    public function test_student_cannot_access_staff_user_reports(): void
    {
        $student = User::factory()->create();
        $target = User::factory()->create();

        $this->actingAs($student)
            ->getJson('/api/staff/users?q='.$target->student_number)
            ->assertForbidden();
    }

    public function test_admin_without_report_permission_is_forbidden(): void
    {
        $admin = $this->adminWithPermissions(['dashboard.view']);
        $target = User::factory()->create();

        $this->actingAs($admin)
            ->getJson('/api/staff/users?q='.$target->student_number)
            ->assertForbidden();
    }

    public function test_staff_can_search_students_by_name_or_student_number(): void
    {
        $admin = $this->adminWithPermissions(['user_reports.view']);
        $reported = User::factory()->create([
            'first_name' => 'مریم',
            'last_name' => 'کریمی',
            'student_number' => '401234567',
            'national_id' => '0012345678',
        ]);
        User::factory()->create(['first_name' => 'حسین', 'last_name' => 'احمدی']);
        User::factory()->admin()->create();

        UserReport::factory()->count(2)->for($reported)->create(['reporter_id' => $admin->id]);

        $this->actingAs($admin)
            ->getJson('/api/staff/users?q=کریمی')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $reported->id)
            ->assertJsonPath('data.0.full_name', 'مریم کریمی')
            ->assertJsonPath('data.0.student_number', '401234567')
            ->assertJsonPath('data.0.national_id_masked', '******5678')
            ->assertJsonPath('data.0.reports_count', 2);

        $this->actingAs($admin)
            ->getJson('/api/staff/users?q=401234567')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $reported->id);
    }

    public function test_staff_can_see_user_profile_and_report_statistics(): void
    {
        $admin = $this->adminWithPermissions(['user_reports.view']);
        $student = User::factory()->create();

        foreach (['pending', 'pending', 'in_review', 'resolved', 'dismissed'] as $status) {
            UserReport::factory()->for($student)->create([
                'reporter_id' => $admin->id,
                'status' => $status,
            ]);
        }

        $this->actingAs($admin)
            ->getJson('/api/staff/users/'.$student->id)
            ->assertOk()
            ->assertJsonPath('data.id', $student->id)
            ->assertJsonPath('data.reports_count', 5)
            ->assertJsonPath('report_stats.total', 5)
            ->assertJsonPath('report_stats.pending', 2)
            ->assertJsonPath('report_stats.in_review', 1)
            ->assertJsonPath('report_stats.resolved', 1)
            ->assertJsonPath('report_stats.dismissed', 1)
            ->assertJsonPath('report_stats.last_report_at', fn ($value): bool => is_string($value) && $value !== '');
    }

    public function test_user_profile_endpoint_rejects_non_student_accounts(): void
    {
        $admin = $this->adminWithPermissions(['user_reports.view']);
        $otherAdmin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->getJson('/api/staff/users/'.$otherAdmin->id)
            ->assertNotFound();
    }

    public function test_staff_can_list_multiple_reports_of_a_user_with_filters_and_pagination(): void
    {
        $admin = $this->adminWithPermissions(['user_reports.view']);
        $student = User::factory()->create();
        $otherStudent = User::factory()->create();

        $reports = UserReport::factory()->count(21)->for($student)->create([
            'reporter_id' => $admin->id,
        ]);
        UserReport::factory()->for($otherStudent)->create(['reporter_id' => $admin->id]);

        $this->actingAs($admin)
            ->getJson('/api/staff/users/'.$student->id.'/reports')
            ->assertOk()
            ->assertJsonCount(20, 'data')
            ->assertJsonPath('meta.total', 21)
            ->assertJsonPath('data.0.id', $reports->last()->id)
            ->assertJsonPath('data.0.category_label', UserReport::CATEGORIES[$reports->last()->category]);

        $this->actingAs($admin)
            ->getJson('/api/staff/users/'.$student->id.'/reports?page=2')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $reports->first()->id);

        $reviewed = UserReport::factory()->for($student)->create([
            'reporter_id' => $admin->id,
            'status' => 'resolved',
            'location' => 'sports_hall',
            'category' => 'disturbance',
        ]);

        $this->actingAs($admin)
            ->getJson('/api/staff/users/'.$student->id.'/reports?status=resolved&location=sports_hall&category=disturbance')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $reviewed->id)
            ->assertJsonPath('data.0.status_label', UserReport::STATUSES['resolved'])
            ->assertJsonPath('data.0.location_label', UserReport::LOCATIONS['sports_hall'])
            ->assertJsonPath('data.0.reporter.id', $admin->id);
    }

    public function test_reports_endpoint_rejects_non_student_accounts(): void
    {
        $admin = $this->adminWithPermissions(['user_reports.view']);
        $otherAdmin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->getJson('/api/staff/users/'.$otherAdmin->id.'/reports')
            ->assertNotFound();
    }

    public function test_super_admin_has_access_to_staff_user_reports(): void
    {
        $superAdmin = User::factory()->admin()->create();
        $student = User::factory()->create();
        UserReport::factory()->for($student)->create(['reporter_id' => $superAdmin->id]);

        $this->actingAs($superAdmin)
            ->getJson('/api/staff/users?q='.$student->student_number)
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.reports_count', 1);

        $this->actingAs($superAdmin)
            ->getJson('/api/staff/users/'.$student->id.'/reports')
            ->assertOk()
            ->assertJsonCount(1, 'data');
    }

    public function test_search_query_is_validated(): void
    {
        $admin = $this->adminWithPermissions(['user_reports.view']);

        $this->actingAs($admin)
            ->getJson('/api/staff/users?q=a')
            ->assertUnprocessable()
            ->assertJsonValidationErrors('q');

        $this->actingAs($admin)
            ->getJson('/api/staff/users')
            ->assertUnprocessable()
            ->assertJsonValidationErrors('q');
    }

    public function test_student_can_view_own_reports_and_statistics(): void
    {
        $student = User::factory()->create();
        $otherStudent = User::factory()->create();

        UserReport::factory()->count(2)->for($student)->create(['reporter_id' => $otherStudent->id]);
        UserReport::factory()->for($otherStudent)->create(['reporter_id' => $student->id]);

        $this->actingAs($student)
            ->getJson('/api/staff/users/'.$student->id)
            ->assertOk()
            ->assertJsonPath('data.id', $student->id)
            ->assertJsonPath('report_stats.total', 2);

        $this->actingAs($student)
            ->getJson('/api/staff/users/'.$student->id.'/reports')
            ->assertOk()
            ->assertJsonCount(2, 'data');
    }

    public function test_student_cannot_view_another_students_reports(): void
    {
        $student = User::factory()->create();
        $otherStudent = User::factory()->create();

        UserReport::factory()->for($otherStudent)->create(['reporter_id' => $student->id]);

        $this->actingAs($student)
            ->getJson('/api/staff/users/'.$otherStudent->id)
            ->assertForbidden();

        $this->actingAs($student)
            ->getJson('/api/staff/users/'.$otherStudent->id.'/reports')
            ->assertForbidden();
    }

    /**
     * @param  array<int, string>  $permissions
     */
    private function adminWithPermissions(array $permissions): User
    {
        $role = Role::create([
            'name' => Str::lower(Str::random(10)),
            'guard_name' => 'web',
            'label' => 'نقش آزمون',
        ]);

        $role->syncPermissions($permissions);

        $admin = User::factory()->create(['role' => 'admin', 'status' => 'active']);
        $admin->assignRole($role);

        return $admin;
    }
}
