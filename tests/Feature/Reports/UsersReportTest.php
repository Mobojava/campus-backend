<?php

namespace Tests\Feature\Reports;

use App\Filament\Pages\Reports\UsersReport;
use App\Filament\Reports\Exporters\UsersExporter;
use App\Models\ActivityLog;
use App\Models\Role;
use App\Models\User;
use App\Support\JalaliDate;
use Filament\Actions\ExportAction;
use Filament\Actions\Exports\ExportColumn;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Livewire\Livewire;
use Tests\TestCase;

class UsersReportTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow('2026-12-03 12:00:00');
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    public function test_only_admins_with_the_reports_permission_can_open_the_report(): void
    {
        $student = User::factory()->create();
        $this->actingAs($student)->get('/admin/reports/users')->assertForbidden();

        $limitedAdmin = $this->adminWithPermissions(['dashboard.view']);
        $this->actingAs($limitedAdmin)->get('/admin/reports/users')->assertForbidden();

        $superAdmin = User::factory()->admin()->create();
        $this->actingAs($superAdmin)->get('/admin/reports/users')->assertOk();
    }

    public function test_it_counts_signups_statuses_and_average_approval_time_within_the_boundaries(): void
    {
        $admin = User::factory()->admin()->create();

        $this->student('2026-11-25 10:00:00', 'pending');
        $this->student('2026-11-25 10:00:00', 'active', '2026-11-25 12:00:00');
        $this->student('2026-11-26 00:00:00', 'active', '2026-11-26 04:00:00');
        $this->student('2026-11-26 23:59:59', 'rejected');
        $this->student('2026-11-24 23:59:59', 'active', '2026-11-24 23:59:59');
        $this->student('2026-11-27 00:00:00', 'pending');

        $this->actingAs($admin);

        $data = Livewire::test(UsersReport::class)
            ->set('dateFrom', JalaliDate::format(Carbon::parse('2026-11-25'), 'Y/m/d'))
            ->set('dateTo', JalaliDate::format(Carbon::parse('2026-11-26'), 'Y/m/d'))
            ->instance()
            ->getViewData();

        $this->assertSame(4, $data['totalSignups']);
        $this->assertSame(1, $data['pendingUsers']);
        $this->assertSame(2, $data['activeUsers']);
        $this->assertSame(1, $data['rejectedUsers']);
        $this->assertSame(0, $data['disabledUsers']);
        $this->assertSame(3.0, $data['averageApprovalHours']);

        $statuses = collect($data['statusBreakdown'])->pluck('total', 'label')->all();
        $this->assertSame(1, $statuses['در انتظار تأیید']);
        $this->assertSame(2, $statuses['فعال']);
        $this->assertSame(1, $statuses['ردشده']);
        $this->assertSame(0, $statuses['غیرفعال']);
    }

    public function test_national_id_and_phone_are_masked_in_the_table_and_export(): void
    {
        $admin = User::factory()->admin()->create();

        $this->student('2026-11-25 10:00:00', 'pending', null, [
            'national_id' => '0012345678',
            'phone' => '09123456789',
        ]);

        $this->actingAs($admin);

        Livewire::test(UsersReport::class)
            ->set('dateFrom', JalaliDate::format(Carbon::parse('2026-11-25'), 'Y/m/d'))
            ->set('dateTo', JalaliDate::format(Carbon::parse('2026-11-25'), 'Y/m/d'))
            ->assertSee('001****678')
            ->assertSee('0912***6789')
            ->assertDontSee('0012345678')
            ->assertDontSee('09123456789');

        $nationalColumn = collect(UsersExporter::getColumns())
            ->first(fn (ExportColumn $column): bool => $column->getName() === 'national_id');

        $phoneColumn = collect(UsersExporter::getColumns())
            ->first(fn (ExportColumn $column): bool => $column->getName() === 'phone');

        $this->assertSame('001****678', $nationalColumn->formatState('0012345678'));
        $this->assertSame('0912***6789', $phoneColumn->formatState('09123456789'));
    }

    public function test_excel_export_is_logged_in_the_activity_log(): void
    {
        $admin = User::factory()->admin()->create();
        $this->student('2026-11-25 10:00:00', 'pending');

        $fake = ExportAction::fake();

        $this->actingAs($admin);

        Livewire::test(UsersReport::class)
            ->set('dateFrom', JalaliDate::format(Carbon::parse('2026-11-25'), 'Y/m/d'))
            ->set('dateTo', JalaliDate::format(Carbon::parse('2026-11-26'), 'Y/m/d'))
            ->callTableAction('export');

        $fake->assertDispatched(UsersExporter::class);

        $log = ActivityLog::query()->where('action', 'report.exported')->sole();

        $this->assertSame($admin->id, $log->user_id);
        $this->assertSame('کاربران', $log->properties['report']);
        $this->assertSame(1, $log->properties['rows']);
        $this->assertArrayHasKey('از تاریخ', $log->properties['filters']);
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    private function student(string $createdAt, string $status, ?string $approvedAt = null, array $overrides = []): User
    {
        $student = User::factory()->create([
            'role' => 'student',
            'status' => $status,
            'approved_at' => $approvedAt,
            ...$overrides,
        ]);

        $student->forceFill(['created_at' => $createdAt, 'updated_at' => $createdAt])->save();

        return $student;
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
