<?php

namespace Tests\Feature;

use App\Models\Sport;
use App\Models\Team;
use App\Models\Tournament;
use App\Models\TournamentMatch;
use App\Models\User;
use App\Services\TournamentMatchService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class TournamentKnockoutDrawTest extends TestCase
{
    use RefreshDatabase;

    public function test_knockout_draw_requires_an_explicit_winner_and_a_reason(): void
    {
        $sport = Sport::factory()->create(['name' => 'فوتبال']);
        $tournament = Tournament::factory()->knockout()->create(['sport_id' => $sport->id]);
        $teamA = Team::factory()->approved()->create(['tournament_id' => $tournament->id]);
        $teamB = Team::factory()->approved()->create(['tournament_id' => $tournament->id]);
        $match = TournamentMatch::factory()->create([
            'tournament_id' => $tournament->id,
            'team_a_id' => $teamA->id,
            'team_b_id' => $teamB->id,
        ]);
        $admin = User::factory()->admin()->create();
        $service = app(TournamentMatchService::class);

        try {
            $service->recordResult($match, 1, 1, 'ضربات پنالتی', $admin);
            $this->fail('Expected a validation failure when no winner is selected.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('match', $exception->errors());
        }

        try {
            $service->recordResult($match, 1, 1, null, $admin, $teamA->id);
            $this->fail('Expected a validation failure when the reason is missing.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('notes', $exception->errors());
        }

        $service->recordResult($match, 1, 1, 'برد تیم الف در ضربات پنالتی', $admin, $teamA->id);

        $match->refresh();
        $this->assertSame(TournamentMatch::STATUS_FINISHED, $match->status);
        $this->assertSame($teamA->id, $match->winner_team_id);
        $this->assertSame('برد تیم الف در ضربات پنالتی', $match->notes);
    }
}
