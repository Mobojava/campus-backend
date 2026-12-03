<?php

namespace Tests\Feature\Reports;

use App\Filament\Pages\Reports\GuestRequestsReport;
use App\Filament\Reports\Exporters\GuestRequestsExporter;
use App\Models\ActivityLog;
use App\Models\Dormitory;
use App\Models\GuestAssignment;
use App\Models\GuestRequest;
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

class GuestRequestsReportTest extends TestCase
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
        $this->actingAs($student)->get('/admin/reports/guest-requests')->assertForbidden();

        $limitedAdmin = $this->adminWithPermissions(['dashboard.view']);
        $this->actingAs($limitedAdmin)->get('/admin/reports/guest-requests')->assertForbidden();

        $superAdmin = User::factory()->admin()->create();
        $this->actingAs($superAdmin)->get('/admin/reports/guest-requests')->assertOk();
    }

    public function test_it_counts_requests_by_status_and_dormitory_and_respects_the_date_boundaries(): void
    {
        $admin = User::factory()->admin()->create();
        $dormitoryA = Dormitory::create(['name' => 'خوابگاه یک', 'gender' => 'male']);
        $dormitoryB = Dormitory::create(['name' => 'خوابگاه دو', 'gender' => 'female']);

        $this->guest('2026-11-25 10:00:00', 'pending', 2);
        $approved = $this->guest('2026-11-25 23:59:59', 'approved', 3);
        $rejected = $this->guest('2026-11-26 00:00:00', 'rejected', 1);
        $assigned = $this->guest('2026-11-26 23:59:59', 'assigned', 4);

        $this->guest('2026-11-24 23:59:59', 'pending', 5);
        $this->guest('2026-11-27 00:00:00', 'pending', 6);

        $this->assignment($approved, $dormitoryA, $admin);
        $this->assignment($rejected, $dormitoryB, $admin);
        $this->assignment($assigned, $dormitoryA, $admin);

        $this->actingAs($admin);

        $data = Livewire::test(GuestRequestsReport::class)
            ->set('dateFrom', JalaliDate::format(Carbon::parse('2026-11-25'), 'Y/m/d'))
            ->set('dateTo', JalaliDate::format(Carbon::parse('2026-11-26'), 'Y/m/d'))
            ->instance()
            ->getViewData();

        $this->assertSame(4, $data['totalRequests']);
        $this->assertSame(10, $data['totalNights']);
        $this->assertSame(1, $data['pendingRequests']);
        $this->assertSame(1, $data['approvedRequests']);

        $statuses = collect($data['statusBreakdown'])->pluck('total', 'label')->all();
        $this->assertSame(1, $statuses['در انتظار بررسی']);
        $this->assertSame(1, $statuses['تخصیص‌یافته']);
        $this->assertSame(1, $statuses['تأییدشده']);
        $this->assertSame(1, $statuses['ردشده']);

        $dormitories = collect($data['dormitoryBreakdown'])->pluck('total', 'label')->all();
        $this->assertSame(2, $dormitories['خوابگاه یک']);
        $this->assertSame(1, $dormitories['خوابگاه دو']);
        $this->assertSame(1, $dormitories['بدون تخصیص']);
    }

    public function test_national_id_and_phone_are_masked_in_the_table_and_export(): void
    {
        $admin = User::factory()->admin()->create();
        $this->guest('2026-11-25 10:00:00', 'pending', 1, [
            'guest_national_id' => '0012345678',
            'guest_phone' => '09123456789',
        ]);

        $this->actingAs($admin);

        Livewire::test(GuestRequestsReport::class)
            ->set('dateFrom', JalaliDate::format(Carbon::parse('2026-11-25'), 'Y/m/d'))
            ->set('dateTo', JalaliDate::format(Carbon::parse('2026-11-25'), 'Y/m/d'))
            ->assertSee('001****678')
            ->assertSee('0912***6789')
            ->assertDontSee('0012345678')
            ->assertDontSee('09123456789');

        $nationalColumn = collect(GuestRequestsExporter::getColumns())
            ->first(fn (ExportColumn $column): bool => $column->getName() === 'guest_national_id');

        $phoneColumn = collect(GuestRequestsExporter::getColumns())
            ->first(fn (ExportColumn $column): bool => $column->getName() === 'guest_phone');

        $this->assertSame('001****678', $nationalColumn->formatState('0012345678'));
        $this->assertSame('0912***6789', $phoneColumn->formatState('09123456789'));
    }

    public function test_excel_export_is_logged_in_the_activity_log(): void
    {
        $admin = User::factory()->admin()->create();
        $this->guest('2026-11-25 10:00:00', 'pending', 2);

        $fake = ExportAction::fake();

        $this->actingAs($admin);

        Livewire::test(GuestRequestsReport::class)
            ->set('dateFrom', JalaliDate::format(Carbon::parse('2026-11-25'), 'Y/m/d'))
            ->set('dateTo', JalaliDate::format(Carbon::parse('2026-11-26'), 'Y/m/d'))
            ->callTableAction('export');

        $fake->assertDispatched(GuestRequestsExporter::class);

        $log = ActivityLog::query()->where('action', 'report.exported')->sole();

        $this->assertSame($admin->id, $log->user_id);
        $this->assertSame('درخواست‌های میهمان', $log->properties['report']);
        $this->assertSame(1, $log->properties['rows']);
        $this->assertArrayHasKey('از تاریخ', $log->properties['filters']);
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    private function guest(string $createdAt, string $status, int $nights, array $overrides = []): GuestRequest
    {
        $request = GuestRequest::create([
            'host_student_number' => '40012345',
            'guest_first_name' => 'میهمان',
            'guest_last_name' => 'نمونه',
            'guest_national_id' => '1234567890',
            'guest_phone' => '09120000000',
            'guest_university' => 'دانشگاه نمونه',
            'nights' => $nights,
            'arrival_date' => '2026-11-28',
            'status' => $status,
            ...$overrides,
        ]);

        $request->forceFill(['created_at' => $createdAt, 'updated_at' => $createdAt])->save();

        return $request;
    }

    private function assignment(GuestRequest $request, Dormitory $dormitory, User $admin): void
    {
        GuestAssignment::create([
            'guest_request_id' => $request->id,
            'dormitory_id' => $dormitory->id,
            'room_number' => '101',
            'assigned_by' => $admin->id,
        ]);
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
