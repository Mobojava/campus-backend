<?php

namespace Tests\Feature;

use App\Enums\NotificationType;
use App\Filament\Resources\Teams\Pages\ManageTeams;
use App\Models\Notification;
use App\Models\Team;
use App\Models\TeamMember;
use App\Models\Tournament;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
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

        return [$tournament, $captain, $team];
    }
}
