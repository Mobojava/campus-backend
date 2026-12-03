<?php

namespace Tests\Feature\Reports;

use App\Filament\Pages\Reports\TicketsReport;
use App\Filament\Reports\Exporters\TicketsExporter;
use App\Models\ActivityLog;
use App\Models\Category;
use App\Models\Role;
use App\Models\Ticket;
use App\Models\TicketReply;
use App\Models\User;
use App\Support\JalaliDate;
use Filament\Actions\ExportAction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Livewire\Livewire;
use Tests\TestCase;

class TicketsReportTest extends TestCase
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
        $this->actingAs($student)->get('/admin/reports/tickets')->assertForbidden();

        $limitedAdmin = $this->adminWithPermissions(['dashboard.view']);
        $this->actingAs($limitedAdmin)->get('/admin/reports/tickets')->assertForbidden();

        $superAdmin = User::factory()->admin()->create();
        $this->actingAs($superAdmin)->get('/admin/reports/tickets')->assertOk();
    }

    public function test_it_counts_tickets_and_respects_the_date_boundaries(): void
    {
        $admin = User::factory()->admin()->create();
        $student = User::factory()->create();
        $parent = Category::create(['name' => 'خدمات']);
        $category = Category::create(['name' => 'پشتیبانی', 'parent_id' => $parent->id]);

        $start = Carbon::parse('2026-11-25 00:00:00');
        $end = Carbon::parse('2026-11-25 23:59:59');

        $this->ticket($student, $category, 'open', 'problem', $start);
        $answered = $this->ticket($student, $category, 'answered', 'criticism', $start->copy()->addHours(10));
        $this->ticket($student, $category, 'closed', 'suggestion', $end);
        $this->ticket($student, $category, 'open', 'comment', $start->copy()->subSecond());
        $this->ticket($student, $category, 'open', 'comment', $end->copy()->addSecond());

        $this->reply($answered, $admin, $start->copy()->addHours(14));
        $this->reply($this->ticket($student, $category, 'answered', 'comment', $start->copy()->addHours(1)), $admin, $start->copy()->addHours(3));

        $this->actingAs($admin);

        $data = Livewire::test(TicketsReport::class)
            ->set('dateFrom', JalaliDate::format($start, 'Y/m/d'))
            ->set('dateTo', JalaliDate::format($end, 'Y/m/d'))
            ->instance()
            ->getViewData();

        $this->assertSame(4, $data['totalTickets']);
        $this->assertSame(1, $data['openTickets']);
        $this->assertSame(2, $data['answeredTickets']);
        $this->assertSame(1, $data['closedTickets']);
        $this->assertSame(1, $data['staleOpenTickets']);

        $types = collect($data['typeBreakdown'])->pluck('total', 'label')->all();
        $this->assertSame(1, $types['گزارش مشکل']);
        $this->assertSame(1, $types['انتقاد']);
        $this->assertSame(1, $types['پیشنهاد']);
        $this->assertSame(1, $types['نظر']);

        $this->assertSame(3.0, $data['averageFirstReplyHours']);
        $this->assertSame('خدمات / پشتیبانی', $data['categoryBreakdown'][0]['label']);
        $this->assertSame(4, $data['categoryBreakdown'][0]['total']);
    }

    public function test_excel_export_is_logged_in_the_activity_log(): void
    {
        $admin = User::factory()->admin()->create();
        $student = User::factory()->create();
        $category = Category::create(['name' => 'عمومی']);

        $this->ticket($student, $category, 'open', 'problem', now()->subDay());

        $fake = ExportAction::fake();

        $this->actingAs($admin);

        Livewire::test(TicketsReport::class)->callTableAction('export');

        $fake->assertDispatched(TicketsExporter::class);

        $log = ActivityLog::query()->where('action', 'report.exported')->sole();

        $this->assertSame($admin->id, $log->user_id);
        $this->assertSame('تیکت‌ها', $log->properties['report']);
        $this->assertSame(1, $log->properties['rows']);
        $this->assertArrayHasKey('از تاریخ', $log->properties['filters']);
        $this->assertArrayHasKey('تا تاریخ', $log->properties['filters']);
    }

    private function ticket(User $student, Category $category, string $status, string $type, Carbon $createdAt): Ticket
    {
        $ticket = Ticket::create([
            'user_id' => $student->id,
            'category_id' => $category->id,
            'type' => $type,
            'title' => 'تیکت نمونه',
            'body' => 'متن تیکت نمونه',
            'status' => $status,
        ]);

        $ticket->forceFill(['created_at' => $createdAt, 'updated_at' => $createdAt])->save();

        if ($status === 'closed') {
            $ticket->forceFill(['closed_at' => $createdAt])->save();
        }

        return $ticket;
    }

    private function reply(Ticket $ticket, User $admin, Carbon $createdAt): void
    {
        $reply = TicketReply::create([
            'ticket_id' => $ticket->id,
            'user_id' => $admin->id,
            'body' => 'پاسخ نمونه',
        ]);

        $reply->forceFill(['created_at' => $createdAt, 'updated_at' => $createdAt])->save();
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
