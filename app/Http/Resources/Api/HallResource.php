<?php

namespace App\Http\Resources\Api;

use App\Models\Hall;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Hall */
class HallResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'type' => $this->type,
            'description' => $this->description,
            'sports' => $this->whenLoaded('sports', fn () => $this->sports->map(fn ($sport) => ['id' => $sport->id, 'name' => $sport->name])),
        ];
    }
}
