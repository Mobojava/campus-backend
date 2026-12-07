<?php

namespace Tests\Feature;

use App\Enums\NotificationType;
use App\Models\Team;
use App\Models\TeamMember;
use App\Models\Tournament;
use App\Models\User;
use App\Support\Reports\Masker;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TournamentApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_team_cannot_be_created_outside_the_registration_window(): void
    {
        $tournament = Tournament::factory()->registrationClosed()->create();
        $captain = $this->student();

        $this->actingAs($captain)
            ->postJson("/api/tournaments/{$tournament->id}/teams", ['name' => 'تیم آزمایشی'])
            ->assertUnprocessable()
            ->assertJsonPath('errors.team.0', 'در حال حاضر ثبت‌نام این مسابقه باز نیست.');

        $this->assertDatabaseCount('teams', 0);
    }

    public function test_team_cannot_be_created_before_registration_opens(): void
    {
        $tournament = Tournament::factory()->create([
            'status' => Tournament::STATUS_REGISTRATION_OPEN,
            'registration_opens_at' => now(Tournament::TIMEZONE)->addDay(),
            'registration_closes_at' => now(Tournament::TIMEZONE)->addDays(7),
        ]);
        $captain = $this->student();

        $this->actingAs($captain)
            ->postJson("/api/tournaments/{$tournament->id}/teams", ['name' => 'تیم آزمایشی'])
            ->assertUnprocessable()
            ->assertJsonPath('errors.team.0', 'در حال حاضر ثبت‌نام این مسابقه باز نیست.');

        $this->assertDatabaseCount('teams', 0);
    }

    public function test_captain_gender_must_match_the_tournament(): void
    {
        $tournament = Tournament::factory()->female()->create();
        $captain = $this->student(Tournament::GENDER_MALE);

        $this->actingAs($captain)
            ->postJson("/api/tournaments/{$tournament->id}/teams", ['name' => 'تیم آزمایشی'])
            ->assertUnprocessable()
            ->assertJsonPath('errors.team.0', 'شما شرایط ثبت‌نام در این مسابقه را ندارید.');
    }

    public function test_team_is_created_as_draft_with_invited_members_and_notifications(): void
    {
        $tournament = Tournament::factory()->create();
        $captain = $this->student();
        $first = $this->student();
        $second = $this->student();
        $this->enableNotificationsFor($first, $second);

        $response = $this->actingAs($captain)->postJson("/api/tournaments/{$tournament->id}/teams", [
            'name' => 'شیرهای نیشابور',
            'member_student_numbers' => [$first->student_number, $second->student_number],
        ]);

        $response->assertCreated()
            ->assertJsonPath('data.status', Team::STATUS_DRAFT)
            ->assertJsonPath('data.active_members', 1)
            ->assertJsonPath('data.role', 'captain')
            ->assertJsonCount(3, 'data.members');

        $team = Team::query()->sole();

        $this->assertSame(
            [TeamMember::STATUS_ACTIVE, TeamMember::STATUS_INVITED, TeamMember::STATUS_INVITED],
            $team->members()->orderBy('id')->pluck('status')->all(),
        );

        foreach ([$first, $second] as $invitee) {
            $this->assertDatabaseHas('notifications', [
                'user_id' => $invitee->id,
                'type' => NotificationType::TeamInvitation->value,
            ]);
        }

        $this->assertDatabaseHas('team_events', ['team_id' => $team->id, 'type' => 'created']);
        $this->assertEquals(2, $team->events()->where('type', 'member_invited')->count());
        $this->assertDatabaseHas('activity_logs', ['action' => 'team.created', 'subject_id' => $team->id]);

        $content = $response->getContent();
        $this->assertStringNotContainsString($captain->student_number, $content);
        $this->assertStringNotContainsString($captain->national_id, $content);
        $this->assertStringNotContainsString($captain->phone, $content);
        $this->assertStringContainsString(Masker::studentNumber($captain->student_number), $content);
    }

    public function test_team_name_uniqueness_ignores_spacing_and_arabic_characters(): void
    {
        $tournament = Tournament::factory()->create();
        $this->createTeam($tournament, $this->student(), 'شیرهای نیشابور');

        $response = $this->actingAs($this->student())
            ->postJson("/api/tournaments/{$tournament->id}/teams", ['name' => 'شیرهای  نيشابور']);

        $response->assertUnprocessable()->assertJsonValidationErrors('team');
        $this->assertStringContainsString('قبلاً ثبت شده', $response->json('errors.team.0'));
    }

    public function test_student_cannot_join_two_teams_in_the_same_tournament(): void
    {
        $tournament = Tournament::factory()->create();
        $member = $this->student();

        $this->createTeam($tournament, $this->student(), 'تیم اول', [$member->student_number]);

        $response = $this->actingAs($this->student())
            ->postJson("/api/tournaments/{$tournament->id}/teams", [
                'name' => 'تیم دوم',
                'member_student_numbers' => [$member->student_number],
            ]);

        $response->assertUnprocessable()->assertJsonValidationErrors('team');
        $this->assertStringContainsString('تیم دیگری', $response->json('errors.team.0'));
    }

    public function test_team_capacity_and_member_limits_are_enforced(): void
    {
        $tournament = Tournament::factory()->create(['max_teams' => 1, 'max_members' => 3]);
        $captain = $this->student();

        $team = $this->createTeam($tournament, $captain, 'تیم کامل', [
            $this->student()->student_number,
            $this->student()->student_number,
        ]);

        $otherCaptain = $this->student();
        $this->actingAs($otherCaptain)
            ->postJson("/api/tournaments/{$tournament->id}/teams", ['name' => 'تیم اضافه'])
            ->assertUnprocessable()
            ->assertJsonPath('errors.team.0', 'ظرفیت تیم‌های این مسابقه تکمیل شده است.');

        $response = $this->actingAs($captain)->postJson("/api/teams/{$team->id}/members", [
            'student_number' => $this->student()->student_number,
        ]);

        $response->assertUnprocessable()->assertJsonValidationErrors('team');
        $this->assertStringContainsString('سقف مجاز', $response->json('errors.team.0'));
    }

    public function test_submit_requires_the_minimum_number_of_active_members(): void
    {
        $tournament = Tournament::factory()->create(['min_members' => 2]);
        $captain = $this->student();
        $invitee = $this->student();
        $this->enableNotificationsFor($captain);
        $team = $this->createTeam($tournament, $captain, 'تیم ناقص', [$invitee->student_number]);

        $this->actingAs($captain)
            ->postJson("/api/teams/{$team->id}/submit")
            ->assertUnprocessable()
            ->assertJsonValidationErrors('team');

        $this->actingAs($invitee)
            ->getJson('/api/my/team-invitations')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.team.id', $team->id);

        $this->actingAs($invitee)
            ->postJson("/api/team-members/{$team->members()->where('user_id', $invitee->id)->sole()->id}/accept")
            ->assertOk()
            ->assertJsonPath('data.status', TeamMember::STATUS_ACTIVE);

        $this->assertDatabaseHas('notifications', [
            'user_id' => $captain->id,
            'type' => NotificationType::TeamMemberAccepted->value,
        ]);

        $this->actingAs($captain)
            ->postJson("/api/teams/{$team->id}/submit")
            ->assertOk()
            ->assertJsonPath('data.status', Team::STATUS_PENDING);

        $this->assertNotNull($team->fresh()->submitted_at);
        $this->assertDatabaseHas('team_events', ['team_id' => $team->id, 'type' => 'submitted']);
    }

    public function test_declining_an_invitation_notifies_the_captain_and_frees_the_slot(): void
    {
        $tournament = Tournament::factory()->create();
        $captain = $this->student();
        $invitee = $this->student();
        $this->enableNotificationsFor($captain);
        $team = $this->createTeam($tournament, $captain, 'تیم دعوت', [$invitee->student_number]);
        $member = $team->members()->where('user_id', $invitee->id)->sole();

        $this->actingAs($invitee)
            ->postJson("/api/team-members/{$member->id}/decline")
            ->assertOk()
            ->assertJsonPath('data.status', TeamMember::STATUS_DECLINED);

        $this->assertNull($member->fresh()->is_active);
        $this->assertDatabaseHas('notifications', [
            'user_id' => $captain->id,
            'type' => NotificationType::TeamMemberDeclined->value,
        ]);

        $this->createTeam($tournament, $this->student(), 'تیم جایگزین', [$invitee->student_number]);
    }

    public function test_captain_edit_returns_an_approved_team_to_review(): void
    {
        [$tournament, $captain, $team] = $this->approvedTeamWithTwoMembers();

        $this->actingAs($captain)
            ->patchJson("/api/teams/{$team->id}", ['name' => 'نام تازه'])
            ->assertOk()
            ->assertJsonPath('data.name', 'نام تازه')
            ->assertJsonPath('data.status', Team::STATUS_PENDING);

        $this->assertDatabaseHas('team_events', ['team_id' => $team->id, 'type' => 'edited']);
        $this->assertDatabaseHas('activity_logs', ['action' => 'team.updated', 'subject_id' => $team->id]);
    }

    public function test_captain_cannot_edit_after_the_deadline(): void
    {
        $tournament = Tournament::factory()->registrationClosed()->create();
        $captain = $this->student();
        $team = Team::factory()->draft()->create([
            'tournament_id' => $tournament->id,
            'captain_id' => $captain->id,
        ]);

        $this->actingAs($captain)
            ->patchJson("/api/teams/{$team->id}", ['name' => 'نام تازه'])
            ->assertUnprocessable()
            ->assertJsonPath('errors.team.0', 'در حال حاضر ثبت‌نام این مسابقه باز نیست.');
    }

    public function test_team_access_is_limited_to_captain_and_members(): void
    {
        [$tournament, $captain, $team] = $this->approvedTeamWithTwoMembers();
        $teammate = $team->members()->where('user_id', '!=', $captain->id)->sole()->user;
        $outsider = $this->student();

        $this->actingAs($teammate)->getJson("/api/teams/{$team->id}")->assertOk();
        $this->actingAs($teammate)
            ->patchJson("/api/teams/{$team->id}", ['name' => 'نام غیرمجاز'])
            ->assertForbidden();

        $this->actingAs($outsider)->getJson("/api/teams/{$team->id}")->assertNotFound();

        $this->actingAs($teammate)
            ->getJson('/api/my/teams')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $team->id);
    }

    public function test_withdrawing_a_team_blocks_further_submission(): void
    {
        $tournament = Tournament::factory()->create();
        $captain = $this->student();
        $team = $this->createTeam($tournament, $captain, 'تیم انصرافی');

        $this->actingAs($captain)
            ->postJson("/api/teams/{$team->id}/withdraw")
            ->assertOk()
            ->assertJsonPath('data.status', Team::STATUS_WITHDRAWN);

        $this->actingAs($captain)
            ->postJson("/api/teams/{$team->id}/submit")
            ->assertUnprocessable()
            ->assertJsonValidationErrors('team');
    }

    public function test_captain_cannot_be_removed_and_member_removal_requires_a_reason(): void
    {
        [$tournament, $captain, $team] = $this->approvedTeamWithTwoMembers();
        $member = $team->members()->where('user_id', '!=', $captain->id)->sole();
        $captainRow = $team->members()->where('user_id', $captain->id)->sole();
        $this->enableNotificationsFor($member->user);

        $this->actingAs($captain)
            ->deleteJson("/api/teams/{$team->id}/members/{$captainRow->id}", ['reason' => 'دلیل'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('team');

        $this->actingAs($captain)
            ->deleteJson("/api/teams/{$team->id}/members/{$member->id}", ['reason' => ' '])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('reason');

        $this->actingAs($captain)
            ->deleteJson("/api/teams/{$team->id}/members/{$member->id}", ['reason' => 'عدم هماهنگی'])
            ->assertOk()
            ->assertJsonPath('data.status', Team::STATUS_PENDING);

        $this->assertDatabaseHas('notifications', [
            'user_id' => $member->user_id,
            'type' => NotificationType::TeamMemberRemoved->value,
        ]);
    }

    public function test_tournament_list_exposes_server_time_and_my_team_while_drafts_stay_hidden(): void
    {
        $tournament = Tournament::factory()->create();
        $captain = $this->student();
        $team = $this->createTeam($tournament, $captain, 'تیم فهرست');
        $draft = Tournament::factory()->draft()->create();

        $this->actingAs($captain)
            ->getJson('/api/tournaments')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $tournament->id)
            ->assertJsonPath('data.0.registration_status', Tournament::REGISTRATION_OPEN)
            ->assertJsonPath('data.0.timezone', Tournament::TIMEZONE)
            ->assertJsonPath('data.0.my_team.id', $team->id)
            ->assertJsonStructure(['data' => [['server_time', 'registration_closes_at']]]);

        $this->actingAs($captain)->getJson("/api/tournaments/{$draft->id}")->assertNotFound();
    }

    private function student(string $gender = Tournament::GENDER_MALE): User
    {
        return User::factory()->create(['gender' => $gender]);
    }

    /**
     * @param  array<int, string>  $memberStudentNumbers
     */
    private function createTeam(Tournament $tournament, User $captain, string $name, array $memberStudentNumbers = []): Team
    {
        $this->actingAs($captain)->postJson("/api/tournaments/{$tournament->id}/teams", [
            'name' => $name,
            'member_student_numbers' => $memberStudentNumbers,
        ])->assertCreated();

        return Team::query()->latest('id')->firstOrFail();
    }

    /**
     * @return array{0: Tournament, 1: User, 2: Team}
     */
    private function approvedTeamWithTwoMembers(): array
    {
        $tournament = Tournament::factory()->create(['min_members' => 2]);
        $captain = $this->student();
        $teammate = $this->student();

        $team = Team::factory()->approved()->create([
            'tournament_id' => $tournament->id,
            'captain_id' => $captain->id,
            'name' => 'تیم تأییدشده '.fake()->unique()->word(),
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
