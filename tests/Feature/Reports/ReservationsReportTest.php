<?php

namespace Tests\Feature\Reports;

use App\Filament\Pages\Reports\ReservationsReport;
use App\Filament\Reports\Exporters\ReservationsExporter;
use App\Models\ActivityLog;
use App\Models\Hall;
use App\Models\HallSlot;
use App\Models\Reservation;
use App\Models\Role;
use App\Models\Sport;
use App\Models\User;
use App\Support\JalaliDate;
use Filament\Actions\ExportAction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Livewire\Livewire;
use Tests\TestCase;

class ReservationsReportTest extends TestCase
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
        $this->actingAs($student)->get('/admin/reports/reservations')->assertForbidden();

        $limitedAdmin = $this->adminWithPermissions(['dashboard.view']);
        $this->actingAs($limitedAdmin)->get('/admin/reports/reservations')->assertForbidden();

        $superAdmin = User::factory()->admin()->create();
        $this->actingAs($superAdmin)->get('/admin/reports/reservations')->assertOk();
    }

    public function test_it_counts_reservations_occupancy_and_respects_the_date_boundaries(): void
    {
        $admin = User::factory()->admin()->create();
        $student = User::factory()->create(['student_number' => '40012345']);

        $football = Sport::create(['name' => 'فوتبال']);
        $volleyball = Sport::create(['name' => 'والیبال']);

        $hallA = Hall::create(['name' => 'سالن الف', 'type' => 'multi_purpose']);
        $hallB = Hall::create(['name' => 'سالن ب', 'type' => 'gym']);

        $hallA->sports()->attach($football->id);
        $hallB->sports()->attach($volleyball->id);

        $slotA1 = $this->slot($hallA, 4, '09:00', '10:00');
        $slotA2 = $this->slot($hallA, 5, '10:00', '11:00');
        $slotA4 = $this->slot($hallA, 4, '18:00', '19:00');
        $this->slot($hallA, 4, '20:00', '21:00', false);
        $slotB1 = $this->slot($hallB, 4, '09:00', '10:00');

        $this->reservation($student, $slotA1, $football, '2026-11-25', '09:00');
        $this->reservation($student, $slotA1, $football, '2026-11-25', '17:00');
        $this->reservation($student, $slotB1, $volleyball, '2026-11-26', '09:00');
        $this->reservation($student, $slotA2, $football, '2026-11-25', '10:00', cancelled: true);
        $this->reservation($student, $slotA1, $football, '2026-11-24', '09:00');
        $this->reservation($student, $slotA2, $football, '2026-11-27', '10:00');

        $this->actingAs($admin);

        $data = $this->reportData($admin, '2026-11-25', '2026-11-26');

        $this->assertSame(3, $data['activeReservations']);
        $this->assertSame(1, $data['cancelledReservations']);
        $this->assertSame(4, $data['availableSlots']);
        $this->assertSame(75.0, $data['occupancyPercent']);
        $this->assertSame('75.0٪', $data['occupancyLabel']);
        $this->assertSame(2, $data['emptySlotCount']);

        $this->assertSame('چهارشنبه', $data['topWeekday']);
        $this->assertSame(2, $data['topWeekdayCount']);
        $this->assertSame('09:00', $data['topHour']);
        $this->assertSame(2, $data['topHourCount']);

        $usage = collect($data['usageByHallSport'])->pluck('total', 'label')->all();
        $this->assertSame(2, $usage['سالن الف / فوتبال']);
        $this->assertSame(1, $usage['سالن ب / والیبال']);

        $this->assertCount(2, $data['emptySlots']);
        $this->assertSame(['سالن الف', 'سالن الف'], array_column($data['emptySlots'], 'hall'));
    }

    public function test_hall_and_sport_filters_scope_every_number(): void
    {
        $admin = User::factory()->admin()->create();
        $student = User::factory()->create();

        $football = Sport::create(['name' => 'فوتبال']);
        $volleyball = Sport::create(['name' => 'والیبال']);

        $hallA = Hall::create(['name' => 'سالن الف', 'type' => 'multi_purpose']);
        $hallB = Hall::create(['name' => 'سالن ب', 'type' => 'gym']);

        $hallA->sports()->attach($football->id);
        $hallB->sports()->attach($volleyball->id);

        $slotA1 = $this->slot($hallA, 4, '09:00', '10:00');
        $slotA2 = $this->slot($hallA, 5, '10:00', '11:00');
        $this->slot($hallA, 4, '18:00', '19:00');
        $slotB1 = $this->slot($hallB, 4, '09:00', '10:00');

        $this->reservation($student, $slotA1, $football, '2026-11-25', '09:00');
        $this->reservation($student, $slotA1, $football, '2026-11-25', '17:00');
        $this->reservation($student, $slotB1, $volleyball, '2026-11-26', '09:00');
        $this->reservation($student, $slotA2, $football, '2026-11-25', '10:00', cancelled: true);

        $this->actingAs($admin);

        $byHall = $this->reportData($admin, '2026-11-25', '2026-11-26', ['hallId' => (string) $hallA->id]);

        $this->assertSame(2, $byHall['activeReservations']);
        $this->assertSame(1, $byHall['cancelledReservations']);
        $this->assertSame(3, $byHall['availableSlots']);
        $this->assertSame(66.7, $byHall['occupancyPercent']);

        $bySport = $this->reportData($admin, '2026-11-25', '2026-11-26', ['sportId' => (string) $volleyball->id]);

        $this->assertSame(1, $bySport['activeReservations']);
        $this->assertSame(0, $bySport['cancelledReservations']);
        $this->assertSame(1, $bySport['availableSlots']);
        $this->assertSame(100.0, $bySport['occupancyPercent']);
    }

    public function test_excel_export_is_logged_in_the_activity_log(): void
    {
        $admin = User::factory()->admin()->create();
        $student = User::factory()->create();

        $football = Sport::create(['name' => 'فوتبال']);
        $hall = Hall::create(['name' => 'سالن الف', 'type' => 'multi_purpose']);
        $slot = $this->slot($hall, 4, '09:00', '10:00');

        $this->reservation($student, $slot, $football, '2026-11-25', '09:00');
        $this->reservation($student, $slot, $football, '2026-11-25', '10:00', cancelled: true);

        $fake = ExportAction::fake();

        $this->actingAs($admin);

        Livewire::test(ReservationsReport::class)
            ->set('dateFrom', JalaliDate::format(Carbon::parse('2026-11-25'), 'Y/m/d'))
            ->set('dateTo', JalaliDate::format(Carbon::parse('2026-11-25'), 'Y/m/d'))
            ->callTableAction('export');

        $fake->assertDispatched(ReservationsExporter::class);

        $log = ActivityLog::query()->where('action', 'report.exported')->sole();

        $this->assertSame($admin->id, $log->user_id);
        $this->assertSame('رزرو سالن', $log->properties['report']);
        $this->assertSame(2, $log->properties['rows']);
        $this->assertArrayHasKey('از تاریخ', $log->properties['filters']);
        $this->assertArrayHasKey('سالن', $log->properties['filters']);
    }

    /**
     * @param  array<string, string>  $state
     * @return array<string, mixed>
     */
    private function reportData(User $admin, string $from, string $to, array $state = []): array
    {
        $this->actingAs($admin);

        $component = Livewire::test(ReservationsReport::class)
            ->set('dateFrom', JalaliDate::format(Carbon::parse($from), 'Y/m/d'))
            ->set('dateTo', JalaliDate::format(Carbon::parse($to), 'Y/m/d'));

        foreach ($state as $property => $value) {
            $component->set($property, $value);
        }

        return $component->instance()->getViewData();
    }

    private function slot(Hall $hall, int $weekday, string $start, string $end, bool $active = true): HallSlot
    {
        return HallSlot::create([
            'hall_id' => $hall->id,
            'weekday' => $weekday,
            'start_time' => $start,
            'end_time' => $end,
            'is_active' => $active,
        ]);
    }

    private function reservation(
        User $user,
        HallSlot $slot,
        Sport $sport,
        string $date,
        string $startTime,
        bool $cancelled = false,
    ): Reservation {
        return Reservation::create([
            'hall_slot_id' => $slot->id,
            'user_id' => $user->id,
            'sport_id' => $sport->id,
            'reserve_date' => $date,
            'start_time' => $startTime,
            'end_time' => Carbon::createFromFormat('H:i', $startTime)->addHour()->format('H:i'),
            'team_size' => 5,
            'is_active' => $cancelled ? null : true,
            'cancelled_at' => $cancelled ? now() : null,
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
