<?php

namespace App\Http\Resources\Api;

use App\Models\Ticket;
use App\Support\JalaliDate;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Storage;

/** @mixin Ticket */
class TicketResource extends JsonResource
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
            'title' => $this->title,
            'body' => $this->body,
            'type' => $this->type,
            'status' => $this->status,
            'category' => $this->whenLoaded('category', fn () => ['id' => $this->category->id, 'name' => $this->category->name]),
            'replies' => TicketReplyResource::collection($this->whenLoaded('replies')),
            'attachments' => $this->whenLoaded('attachments', fn () => $this->attachments->map(fn ($attachment) => [
                'id' => $attachment->id,
                'url' => Storage::disk('public')->url($attachment->path),
                'original_name' => $attachment->original_name,
                'mime_type' => $attachment->mime_type,
                'size' => $attachment->size,
            ])),
            'timeline' => [
                'created_at' => JalaliDate::format($this->created_at),
                'updated_at' => JalaliDate::format($this->updated_at),
                'closed_at' => JalaliDate::format($this->closed_at),
            ],
        ];
    }
}
