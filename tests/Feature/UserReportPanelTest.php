<?php

namespace Tests\Feature;

use App\Filament\Resources\UserReports\Pages\ManageUserReports;
use App\Filament\Resources\UserReports\UserReportResource;
use App\Models\ActivityLog;
use App\Models\User;
use App\Models\UserReport;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class UserReportPanelTest extends TestCase
{
    use RefreshDatabase;

    public function test_staff_can_create_a_user_report(): void
    {
        $admin = $this->admin();
        $student = User::factory()->create();

        $this->actingAs($admin);

        Livewire::test(ManageUserReports::class)
            ->callAction('create', data: [
                'user_id' => $student->id,
                'location' => 'cafeteria',
                'category' => 'verbal_abuse',
                'description' => 'در سلف غذا با کارکنان با لحن توهین‌آمیز صحبت کرد.',
            ])
            ->assertHasNoFormErrors();

        $report = UserReport::query()->sole();

        $this->assertSame($student->id, $report->user_id);
        $this->assertSame($admin->id, $report->reporter_id);
        $this->assertSame('pending', $report->status);
        $this->assertSame('cafeteria', $report->location);
        $this->assertSame('verbal_abuse', $report->category);
        $this->assertNull($report->reviewed_at);

        $log = ActivityLog::query()->where('action', 'user_report.created')->sole();

        $this->assertSame($admin->id, $log->user_id);
        $this->assertSame($report->getMorphClass(), $log->subject_type);
        $this->assertSame($report->id, $log->subject_id);
        $this->assertSame(['category' => 'verbal_abuse', 'location' => 'cafeteria'], $log->properties);
    }

    public function test_user_report_requires_all_fields(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin);

        Livewire::test(ManageUserReports::class)
            ->callAction('create', data: [])
            ->assertHasFormErrors(['user_id', 'location', 'category', 'description']);

        $this->assertDatabaseCount('user_reports', 0);
    }

    public function test_staff_can_review_a_pending_report(): void
    {
        $admin = $this->admin();
        $report = UserReport::factory()->create();

        $this->actingAs($admin);

        Livewire::test(ManageUserReports::class)
            ->callTableAction('review', $report, data: [
                'status' => 'resolved',
                'resolution_note' => 'تذکر شفاهی داده شد و مورد ثبت شد.',
            ])
            ->assertHasNoFormErrors();

        $report->refresh();

        $this->assertSame('resolved', $report->status);
        $this->assertSame('تذکر شفاهی داده شد و مورد ثبت شد.', $report->resolution_note);
        $this->assertSame($admin->id, $report->reviewed_by);
        $this->assertNotNull($report->reviewed_at);

        $log = ActivityLog::query()->where('action', 'user_report.reviewed')->sole();

        $this->assertSame($admin->id, $log->user_id);
        $this->assertSame($report->id, $log->subject_id);
        $this->assertSame(['status' => 'resolved'], $log->properties);
    }

    public function test_resolved_or_dismissed_reports_require_a_resolution_note(): void
    {
        $admin = $this->admin();
        $report = UserReport::factory()->create();

        $this->actingAs($admin);

        Livewire::test(ManageUserReports::class)
            ->callTableAction('review', $report, data: [
                'status' => 'dismissed',
                'resolution_note' => '',
            ])
            ->assertHasFormErrors(['resolution_note']);

        $report->refresh();

        $this->assertSame('pending', $report->status);
        $this->assertNull($report->reviewed_at);
        $this->assertDatabaseCount('activity_logs', 0);
    }

    public function test_review_is_unavailable_for_finished_reports(): void
    {
        $admin = $this->admin();
        $report = UserReport::factory()->reviewed()->create();

        $this->actingAs($admin);

        Livewire::test(ManageUserReports::class)
            ->assertTableActionHidden('review', $report);
    }

    public function test_report_history_is_read_only_and_visible_in_the_panel(): void
    {
        $admin = $this->admin();
        $report = UserReport::factory()->create([
            'description' => 'ایجاد اختلال در سالن ورزشی.',
        ]);

        $this->assertFalse(UserReportResource::canEdit($report));
        $this->assertFalse(UserReportResource::canDelete($report));

        $this->actingAs($admin)
            ->get('/admin/user-reports')
            ->assertOk()
            ->assertSee('ایجاد اختلال در سالن ورزشی.')
            ->assertSee('ثبت گزارش تازه');
    }

    private function admin(): User
    {
        return User::factory()->admin()->create();
    }
}
