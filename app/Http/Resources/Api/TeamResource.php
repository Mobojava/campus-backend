<?php

namespace App\Http\Resources\Api;

use App\Models\Team;
use App\Models\Tournament;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Team */
class TeamResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $user = $request->user();
        $isCaptain = $user !== null && $this->captain_id === $user->id;
        $registrationOpen = $this->tournament?->isRegistrationOpen() ?? false;
        $editable = ! in_array($this->status, [Team::STATUS_WITHDRAWN, Team::STATUS_REJECTED], true);

        return [
            'id' => $this->id,
            'name' => $this->name,
            'status' => $this->status,
            'status_label' => Team::statusLabel($this->status),
            'admin_note' => $this->admin_note,
            'submitted_at' => $this->submitted_at?->toIso8601String(),
            'reviewed_at' => $this->reviewed_at?->toIso8601String(),
            'tournament' => [
                'id' => $this->tournament?->id,
                'name' => $this->tournament?->name,
                'status' => $this->tournament?->status,
                'registration_status' => $this->tournament?->registrationStatus(),
                'registration_closes_at' => $this->tournament?->registration_closes_at?->toIso8601String(),
                'min_members' => $this->tournament?->min_members,
                'max_members' => $this->tournament?->max_members,
            ],
            'role' => $isCaptain ? 'captain' : 'member',
            'members' => TeamMemberResource::collection($this->whenLoaded('members')),
            'events' => TeamEventResource::collection($this->whenLoaded('events')),
            'capabilities' => [
                'can_edit' => $isCaptain && $registrationOpen && $editable,
                'can_submit' => $isCaptain && $registrationOpen && in_array($this->status, [Team::STATUS_DRAFT, Team::STATUS_NEEDS_CHANGES], true),
                'can_withdraw' => $isCaptain && $registrationOpen && $this->status !== Team::STATUS_WITHDRAWN,
                'can_manage_members' => $isCaptain && $registrationOpen && $editable,
            ],
            'active_members' => $this->activeMembersCount(),
            'server_time' => now(Tournament::TIMEZONE)->toIso8601String(),
            'timezone' => Tournament::TIMEZONE,
        ];
    }
}
