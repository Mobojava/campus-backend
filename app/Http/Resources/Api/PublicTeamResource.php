<?php

namespace App\Http\Resources\Api;

use App\Models\Team;
use App\Models\TeamMember;
use App\Support\PersonName;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Team */
class PublicTeamResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'status' => $this->status,
            'status_label' => Team::statusLabel($this->status),
            'tournament' => [
                'id' => $this->tournament?->id,
                'name' => $this->tournament?->name,
            ],
            'active_members' => $this->activeMembersCount(),
            'members' => ($this->relationLoaded('members') ? $this->members : collect())
                ->map(fn (TeamMember $member) => [
                    'id' => $member->id,
                    'role' => $member->role,
                    'role_label' => TeamMember::roleLabel($member->role),
                    'is_captain' => $member->role === TeamMember::ROLE_CAPTAIN,
                    'name' => PersonName::masked($member->user),
                ])
                ->values(),
        ];
    }
}
