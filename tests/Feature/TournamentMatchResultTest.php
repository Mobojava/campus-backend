<?php

namespace Tests\Feature;

use App\Models\Team;
use App\Models\Tournament;
use App\Models\TournamentMatch;
use App\Models\User;
use App\Services\TournamentMatchService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TournamentMatchResultTest extends TestCase
{
    use RefreshDatabase;

    public function test_result_is_recorded_when_teams_were_eager_loaded_with_partial_columns(): void
    {
        $tournament = Tournament::factory()->create();
        $teamA = Team::factory()->approved()->create(['tournament_id' => $tournament->id]);
        $teamB = Team::factory()->approved()->create(['tournament_id' => $tournament->id]);
        $match = TournamentMatch::factory()->create([
            'tournament_id' => $tournament->id,
            'team_a_id' => $teamA->id,
            'team_b_id' => $teamB->id,
        ]);

        $partiallyLoaded = TournamentMatch::query()
            ->with(['teamA:id,name', 'teamB:id,name'])
            ->findOrFail($match->id);

        app(TournamentMatchService::class)->recordResult(
            $partiallyLoaded,
            2,
            1,
            null,
            User::factory()->admin()->create(),
        );

        $match->refresh();
        $this->assertSame(TournamentMatch::STATUS_FINISHED, $match->status);
        $this->assertSame($teamA->id, $match->winner_team_id);
    }
}
