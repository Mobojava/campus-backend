<?php

namespace Tests\Feature;

use App\Enums\NotificationType;
use App\Filament\Resources\Teams\Pages\ManageTeams;
use App\Filament\Resources\Tournaments\Pages\ManageTournaments;
use App\Models\Notification;
use App\Models\Sport;
use App\Models\Team;
use App\Models\TeamMember;
use App\Models\Tournament;
use App\Models\User;
use App\Support\JalaliDate;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use Tests\TestCase;

class TournamentPanelTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_approves_a_pending_team_and_notifies_the_captain(): void
    {
        [$tournament, $captain, $team] = $this->teamWithActiveMembers(Team::STATUS_PENDING);
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin);

        Livewire::test(ManageTeams::class)
            ->callTableAction('approve', $team);

        $this->assertSame(Team::STATUS_APPROVED, $team->fresh()->status);
        $this->assertDatabaseHas('team_events', ['team_id' => $team->id, 'type' => 'approved']);
        $this->assertDatabaseHas('activity_logs', ['action' => 'team.approved', 'subject_id' => $team->id]);

        $notification = Notification::query()->where('user_id', $captain->id)->sole();
        $this->assertSame(NotificationType::TeamApproved, $notification->type);
    }

    public function test_request_changes_keeps_the_reason_private_in_the_notification(): void
    {
        [$tournament, $captain, $team] = $this->teamWithActiveMembers(Team::STATUS_PENDING);
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin);

        Livewire::test(ManageTeams::class)
            ->callTableAction('requestChanges', $team, data: ['reason' => 'دلیل محرمانهٔ بررسی']);

        $team->refresh();
        $this->assertSame(Team::STATUS_NEEDS_CHANGES, $team->status);
        $this->assertSame('دلیل محرمانهٔ بررسی', $team->admin_note);

        $notification = Notification::query()->where('user_id', $captain->id)->sole();
        $this->assertSame(NotificationType::TeamNeedsChanges, $notification->type);
        $this->assertStringNotContainsString('محرمانه', $notification->title.' '.$notification->body);
    }

    public function test_removing_a_member_below_the_minimum_returns_the_team_to_needs_changes(): void
    {
        [$tournament, $captain, $team] = $this->teamWithActiveMembers(Team::STATUS_APPROVED);
        $member = $team->members()->where('user_id', '!=', $captain->id)->sole();
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin);

        Livewire::test(ManageTeams::class)
            ->filterTable('status', Team::STATUS_APPROVED)
            ->callTableAction('removeMember', $team, data: [
                'member_id' => $member->id,
                'reason' => 'عدم حضور در تمرین‌ها',
            ]);

        $this->assertSame(Team::STATUS_NEEDS_CHANGES, $team->fresh()->status);
        $this->assertSame(TeamMember::STATUS_REMOVED, $member->fresh()->status);

        $this->assertDatabaseHas('notifications', [
            'user_id' => $member->user_id,
            'type' => NotificationType::TeamMemberRemoved->value,
        ]);
    }

    public function test_admin_rename_is_logged_without_resetting_the_review_state(): void
    {
        [$tournament, $captain, $team] = $this->teamWithActiveMembers(Team::STATUS_PENDING);
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin);

        Livewire::test(ManageTeams::class)
            ->callTableAction('edit', $team, data: ['name' => 'نام اصلاح‌شده']);

        $team->refresh();
        $this->assertSame('نام اصلاح‌شده', $team->name);
        $this->assertSame(Team::STATUS_PENDING, $team->status);
        $this->assertDatabaseHas('team_events', ['team_id' => $team->id, 'type' => 'edited']);
        $this->assertDatabaseHas('activity_logs', ['action' => 'team.updated', 'subject_id' => $team->id]);
    }

    public function test_students_cannot_access_the_team_review_queue(): void
    {
        $this->actingAs(User::factory()->create())
            ->get('/admin/teams')
            ->assertForbidden();
    }

    public function test_edit_form_splits_the_stored_datetime_into_date_and_clock_fields(): void
    {
        $this->actingAs(User::factory()->admin()->create());

        $tournament = Tournament::factory()->create([
            'registration_opens_at' => JalaliDate::parseDateTime('1405/09/15 18:30'),
        ]);

        Livewire::test(ManageTournaments::class)
            ->mountTableAction('edit', $tournament->getKey())
            ->assertSchemaStateSet([
                'registration_opens_at' => '1405/09/15',
                'registration_opens_at_time' => '18:30',
            ]);
    }

    public function test_admin_creates_a_tournament_with_typed_date_and_picked_time(): void
    {
        $this->actingAs(User::factory()->admin()->create());
        $sport = Sport::factory()->create();

        $this->createTournament($sport, [
            'registration_opens_at' => '1405/09/15',
            'registration_opens_at_time' => '06:00',
            'registration_closes_at' => '1405/10/10',
            'registration_closes_at_time' => '06:00',
            'starts_at' => '1405/10/12',
        ])->assertHasNoFormErrors();

        $tournament = Tournament::query()->sole();

        $this->assertSame('2026-12-06 06:00:00', $tournament->registration_opens_at->toDateTimeString());
        $this->assertSame(
            JalaliDate::parse('1405/10/12')->toDateTimeString(),
            $tournament->starts_at->toDateTimeString(),
        );
    }

    public function test_invalid_jalali_dates_are_rejected_in_the_form(): void
    {
        $this->actingAs(User::factory()->admin()->create());
        $sport = Sport::factory()->create();

        $this->createTournament($sport, ['registration_opens_at' => '1405/10/00'])
            ->assertHasFormErrors(['registration_opens_at']);

        $this->assertDatabaseCount('tournaments', 0);
    }

    public function test_registration_end_must_come_after_its_start_when_times_are_picked(): void
    {
        $this->actingAs(User::factory()->admin()->create());
        $sport = Sport::factory()->create();

        $this->createTournament($sport, [
            'registration_opens_at' => '1405/09/15',
            'registration_opens_at_time' => '08:00',
            'registration_closes_at' => '1405/09/15',
            'registration_closes_at_time' => '07:00',
        ])->assertHasFormErrors(['registration_closes_at']);

        $this->assertDatabaseCount('tournaments', 0);
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    private function createTournament(Sport $sport, array $overrides = []): Testable
    {
        return Livewire::test(ManageTournaments::class)
            ->callAction('create', data: array_merge([
                'name' => 'فوتسال آزمایشی',
                'sport_id' => $sport->id,
                'gender' => Tournament::GENDER_MALE,
                'status' => Tournament::STATUS_DRAFT,
                'format' => Tournament::FORMAT_LEAGUE,
                'points_win' => 3,
                'points_draw' => 1,
                'points_loss' => 0,
                'registration_opens_at' => '1405/09/15',
                'registration_opens_at_time' => '08:00',
                'registration_closes_at' => '1405/10/10',
                'registration_closes_at_time' => '08:00',
                'min_members' => 2,
                'max_members' => 10,
            ], $overrides));
    }

    /**
     * @return array{0: Tournament, 1: User, 2: Team}
     */
    private function teamWithActiveMembers(string $status): array
    {
        $tournament = Tournament::factory()->create(['min_members' => 2]);
        $captain = User::factory()->create(['gender' => $tournament->gender]);
        $teammate = User::factory()->create(['gender' => $tournament->gender]);

        $team = Team::factory()->create([
            'tournament_id' => $tournament->id,
            'captain_id' => $captain->id,
            'status' => $status,
            'submitted_at' => $status === Team::STATUS_PENDING ? now() : null,
        ]);

        TeamMember::factory()->create([
            'team_id' => $team->id,
            'tournament_id' => $tournament->id,
            'user_id' => $captain->id,
            'role' => TeamMember::ROLE_CAPTAIN,
            'status' => TeamMember::STATUS_ACTIVE,
        ]);

        TeamMember::factory()->create([
            'team_id' => $team->id,
            'tournament_id' => $tournament->id,
            'user_id' => $teammate->id,
            'status' => TeamMember::STATUS_ACTIVE,
        ]);

        $this->enableNotificationsFor($captain, $teammate);

        return [$tournament, $captain, $team];
    }
}
