<?php

namespace App\Http\Resources\Api;

use App\Models\TeamMember;
use App\Support\PersonName;
use App\Support\Reports\Masker;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin TeamMember */
class TeamMemberResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'role' => $this->role,
            'role_label' => TeamMember::roleLabel($this->role),
            'status' => $this->status,
            'status_label' => TeamMember::statusLabel($this->status),
            'is_captain' => $this->role === TeamMember::ROLE_CAPTAIN,
            'name' => PersonName::masked($this->user),
            'student_number' => Masker::studentNumber($this->user?->student_number),
        ];
    }
}
