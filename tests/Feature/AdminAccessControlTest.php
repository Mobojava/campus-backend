<?php

namespace Tests\Feature;

use App\Filament\Resources\Admins\AdminResource;
use App\Filament\Resources\Tickets\Pages\ManageTickets;
use App\Filament\Resources\UserReports\Pages\ManageUserReports;
use App\Models\Category;
use App\Models\Role;
use App\Models\Ticket;
use App\Models\User;
use App\Models\UserReport;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Livewire\Livewire;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

class AdminAccessControlTest extends TestCase
{
    use RefreshDatabase;

    public function test_limited_admin_only_sees_pages_covered_by_permissions(): void
    {
        $admin = $this->adminWithPermissions(['dashboard.view', 'tickets.view', 'tickets.reply']);

        $this->actingAs($admin);

        $this->get('/admin')->assertOk();
        $this->get('/admin/tickets')->assertOk();
        $this->get('/admin/users')->assertForbidden();
        $this->get('/admin/admins')->assertForbidden();
        $this->get('/admin/roles')->assertForbidden();
        $this->get('/admin/settings')->assertForbidden();
    }

    public function test_super_admin_has_access_to_every_section(): void
    {
        $superAdmin = User::factory()->admin()->create();

        $this->actingAs($superAdmin);

        $this->get('/admin')->assertOk();
        $this->get('/admin/users')->assertOk();
        $this->get('/admin/admins')->assertOk();
        $this->get('/admin/roles')->assertOk();
        $this->get('/admin/settings')->assertOk();
        $this->assertTrue($superAdmin->can('any.ability'));
    }

    public function test_admin_panel_shows_the_faculty_branding_under_the_logo(): void
    {
        $superAdmin = User::factory()->admin()->create();

        $this->actingAs($superAdmin)
            ->get('/admin')
            ->assertOk()
            ->assertSeeInOrder([
                'fi-sidebar-brand-caption',
                'سامانه امور رفاهی، اداری و دانشجویی',
                'دانشکده مهارت نیشابور',
            ], false);
    }

    public function test_dashboard_overview_report_lists_every_permitted_module(): void
    {
        $superAdmin = User::factory()->admin()->create();

        $this->actingAs($superAdmin)
            ->get('/admin')
            ->assertOk()
            ->assertDontSee('دسترسی سریع')
            ->assertSee('گزارش کلی سامانه')
            ->assertSee('تیکت‌های باز')
            ->assertSee('رزروهای امروز')
            ->assertSee('درخواست‌های میهمانی')
            ->assertSee('گزارش‌های تخلف')
            ->assertDontSee('کل دانشجویان')
            ->assertDontSee('اعلان‌های ارسال‌شده');
    }

    public function test_dashboard_overview_report_hides_modules_without_permission(): void
    {
        $admin = $this->adminWithPermissions(['dashboard.view', 'tickets.view']);

        $this->actingAs($admin)
            ->get('/admin')
            ->assertOk()
            ->assertSee('گزارش کلی سامانه')
            ->assertSee('تیکت‌های باز')
            ->assertDontSee('رزروهای امروز')
            ->assertDontSee('تخصیص‌یافته')
            ->assertDontSee('رسیدگی‌شده');
    }

    public function test_ticket_actions_require_their_specific_permissions(): void
    {
        $admin = $this->adminWithPermissions(['dashboard.view', 'tickets.view', 'tickets.reply']);
        $student = User::factory()->create();
        $ticket = Ticket::create([
            'user_id' => $student->id,
            'category_id' => Category::create(['name' => 'عمومی'])->id,
            'type' => 'problem',
            'title' => 'تیکت نمونه',
            'body' => 'متن تیکت نمونه',
            'status' => 'open',
        ]);

        $this->actingAs($admin);

        Livewire::test(ManageTickets::class)
            ->assertTableActionVisible('reply', $ticket)
            ->assertTableActionHidden('close', $ticket)
            ->assertTableActionHidden('reopen', $ticket);
    }

    public function test_report_review_is_hidden_without_review_permission(): void
    {
        $admin = $this->adminWithPermissions(['dashboard.view', 'user_reports.view']);
        $report = UserReport::factory()->create();

        $this->actingAs($admin);

        Livewire::test(ManageUserReports::class)
            ->assertTableActionHidden('review', $report);
    }

    public function test_non_super_admin_cannot_assign_the_super_admin_role(): void
    {
        $manager = $this->adminWithPermissions(['dashboard.view', 'admins.view', 'admins.create', 'admins.update']);
        $superAdminRole = Role::query()->where('name', 'super_admin')->sole();

        $this->actingAs($manager);

        try {
            AdminResource::assignableRoles([$superAdminRole->id]);
            $this->fail('Assigning the super admin role should be forbidden.');
        } catch (HttpException $exception) {
            $this->assertSame(403, $exception->getStatusCode());
        }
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
