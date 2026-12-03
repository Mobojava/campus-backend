<?php

namespace App\Http\Resources\Api;

use App\Models\Tournament;
use App\Models\TournamentMatch;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin TournamentMatch */
class TournamentMatchResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'tournament_id' => $this->tournament_id,
            'tournament_name' => $this->tournament?->name,
            'round' => $this->round,
            'round_label' => $this->round_label,
            'status' => $this->status,
            'status_label' => TournamentMatch::statusLabel($this->status),
            'scheduled_at' => $this->scheduled_at?->toIso8601String(),
            'timezone' => Tournament::TIMEZONE,
            'venue' => $this->venue,
            'hall' => $this->hall === null ? null : [
                'id' => $this->hall->id,
                'name' => $this->hall->name,
            ],
            'team_a' => $this->teamA === null ? null : [
                'id' => $this->teamA->id,
                'name' => $this->teamA->name,
            ],
            'team_b' => $this->teamB === null ? null : [
                'id' => $this->teamB->id,
                'name' => $this->teamB->name,
            ],
            'score_a' => $this->score_a,
            'score_b' => $this->score_b,
            'winner_team_id' => $this->winner_team_id,
            'notes' => $this->notes,
            'next_match_id' => $this->next_match_id,
        ];
    }
}
