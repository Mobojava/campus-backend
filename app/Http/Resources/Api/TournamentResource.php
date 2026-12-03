<?php

namespace App\Http\Resources\Api;

use App\Models\Tournament;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Tournament */
class TournamentResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'sport' => [
                'id' => $this->sport?->id,
                'name' => $this->sport?->name,
            ],
            'gender' => $this->gender,
            'gender_label' => Tournament::genderLabel($this->gender),
            'description' => $this->description,
            'format' => $this->format,
            'format_label' => Tournament::formatLabel($this->format),
            'points_win' => $this->points_win,
            'points_draw' => $this->points_draw,
            'points_loss' => $this->points_loss,
            'status' => $this->status,
            'status_label' => Tournament::statusLabel($this->status),
            'registration_status' => $this->registrationStatus(),
            'registration_status_label' => Tournament::registrationStatusLabel($this->registrationStatus()),
            'registration_opens_at' => $this->registration_opens_at?->toIso8601String(),
            'registration_closes_at' => $this->registration_closes_at?->toIso8601String(),
            'starts_at' => $this->starts_at?->toIso8601String(),
            'ends_at' => $this->ends_at?->toIso8601String(),
            'min_members' => $this->min_members,
            'max_members' => $this->max_members,
            'max_teams' => $this->max_teams,
            'rules' => $this->rules,
            'teams_count' => $this->teams_count ?? $this->teams()->count(),
            'my_team' => $this->my_team ? new TeamSummaryResource($this->my_team) : null,
            'server_time' => now(Tournament::TIMEZONE)->toIso8601String(),
            'timezone' => Tournament::TIMEZONE,
        ];
    }
}
