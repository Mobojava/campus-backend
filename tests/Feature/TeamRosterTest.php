<?php

namespace Tests\Feature;

use App\Models\Team;
use App\Models\TeamMember;
use App\Models\Tournament;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TeamRosterTest extends TestCase
{
    use RefreshDatabase;

    public function test_any_student_can_view_the_roster_of_an_approved_team(): void
    {
        $tournament = Tournament::factory()->create();
        $captain = User::factory()->create([
            'first_name' => 'علی',
            'last_name' => 'رضایی',
            'gender' => $tournament->gender,
        ]);
        $member = User::factory()->create([
            'first_name' => 'سارا',
            'last_name' => 'محمدی',
            'gender' => $tournament->gender,
        ]);
        $invited = User::factory()->create(['gender' => $tournament->gender]);

        $team = Team::factory()->approved()->create([
            'tournament_id' => $tournament->id,
            'captain_id' => $captain->id,
            'name' => 'شیرها',
        ]);

        TeamMember::factory()->create([
            'team_id' => $team->id,
            'user_id' => $captain->id,
            'role' => TeamMember::ROLE_CAPTAIN,
        ]);
        TeamMember::factory()->create([
            'team_id' => $team->id,
            'user_id' => $member->id,
        ]);
        TeamMember::factory()->create([
            'team_id' => $team->id,
            'user_id' => $invited->id,
            'status' => TeamMember::STATUS_INVITED,
        ]);

        $viewer = User::factory()->create();

        $response = $this->actingAs($viewer)
            ->getJson("/api/tournaments/{$tournament->id}/teams/{$team->id}")
            ->assertOk()
            ->assertJsonPath('data.name', 'شیرها')
            ->assertJsonPath('data.active_members', 2)
            ->assertJsonCount(2, 'data.members')
            ->assertJsonPath('data.members.0.is_captain', true)
            ->assertJsonPath('data.members.0.name', 'علی ر.')
            ->assertJsonPath('data.members.1.name', 'سارا م.');

        $content = $response->getContent();
        $this->assertStringNotContainsString($member->student_number, $content);
        $this->assertStringNotContainsString($member->national_id, $content);
    }

    public function test_non_approved_teams_are_not_public(): void
    {
        $tournament = Tournament::factory()->create();
        $team = Team::factory()->create(['tournament_id' => $tournament->id]);

        $this->actingAs(User::factory()->create())
            ->getJson("/api/tournaments/{$tournament->id}/teams/{$team->id}")
            ->assertNotFound();
    }

    public function test_team_must_belong_to_the_tournament_in_the_url(): void
    {
        $tournament = Tournament::factory()->create();
        $other = Tournament::factory()->create();
        $team = Team::factory()->approved()->create(['tournament_id' => $other->id]);

        $this->actingAs(User::factory()->create())
            ->getJson("/api/tournaments/{$tournament->id}/teams/{$team->id}")
            ->assertNotFound();
    }
}
