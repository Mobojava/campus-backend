<?php

namespace App\Http\Resources\Api;

use App\Models\Team;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Team */
class TeamSummaryResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $user = $request->user();

        return [
            'id' => $this->id,
            'tournament_id' => $this->tournament_id,
            'name' => $this->name,
            'status' => $this->status,
            'status_label' => Team::statusLabel($this->status),
            'role' => $user !== null && $this->captain_id === $user->id ? 'captain' : 'member',
            'active_members' => $this->activeMembersCount(),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
