<?php

namespace App\Http\Resources\Api;

use App\Models\TeamEvent;
use App\Support\PersonName;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin TeamEvent */
class TeamEventResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'type' => $this->type,
            'type_label' => TeamEvent::typeLabel($this->type),
            'note' => $this->note,
            'actor' => $this->actor ? PersonName::masked($this->actor) : 'سامانه',
            'data' => $this->data,
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
