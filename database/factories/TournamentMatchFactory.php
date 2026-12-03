<?php

namespace Database\Factories;

use App\Models\Team;
use App\Models\Tournament;
use App\Models\TournamentMatch;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<TournamentMatch>
 */
class TournamentMatchFactory extends Factory
{
    protected $model = TournamentMatch::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'tournament_id' => Tournament::factory(),
            'round' => 1,
            'round_label' => 'دور ۱',
            'team_a_id' => fn (array $attributes) => Team::factory()->create([
                'tournament_id' => $attributes['tournament_id'],
                'status' => Team::STATUS_APPROVED,
            ])->id,
            'team_b_id' => fn (array $attributes) => Team::factory()->create([
                'tournament_id' => $attributes['tournament_id'],
                'status' => Team::STATUS_APPROVED,
            ])->id,
            'scheduled_at' => null,
            'venue' => null,
            'status' => TournamentMatch::STATUS_SCHEDULED,
            'created_by' => null,
        ];
    }

    public function finished(int $scoreA = 2, int $scoreB = 1): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => TournamentMatch::STATUS_FINISHED,
            'score_a' => $scoreA,
            'score_b' => $scoreB,
            'winner_team_id' => $scoreA > $scoreB ? $attributes['team_a_id'] : $attributes['team_b_id'],
        ]);
    }
}
