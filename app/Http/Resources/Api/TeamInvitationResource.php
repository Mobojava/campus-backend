<?php

namespace App\Http\Resources\Api;

use App\Models\Team;
use App\Models\TeamMember;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin TeamMember */
class TeamInvitationResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'status' => $this->status,
            'status_label' => TeamMember::statusLabel($this->status),
            'team' => [
                'id' => $this->team?->id,
                'name' => $this->team?->name,
                'status' => $this->team?->status,
                'status_label' => $this->team ? Team::statusLabel($this->team->status) : null,
            ],
            'tournament' => [
                'id' => $this->team?->tournament?->id,
                'name' => $this->team?->tournament?->name,
                'registration_status' => $this->team?->tournament?->registrationStatus(),
                'registration_closes_at' => $this->team?->tournament?->registration_closes_at?->toIso8601String(),
            ],
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
