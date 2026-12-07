<?php

namespace App\Http\Resources\Api;

use App\Models\Attachment;
use App\Models\GuestRequest;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Storage;

/** @mixin GuestRequest */
class GuestRequestStatusResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'arrival_date' => $this->arrival_date?->toDateString(),
            'nights' => $this->nights,
            'status' => $this->status,
            'admin_note' => $this->admin_note,
            'assignment' => $this->whenLoaded('assignment', fn (): ?array => $this->assignment ? [
                'note' => $this->assignment->note,
                'images' => $this->assignment->attachments
                    ->filter(fn (Attachment $attachment): bool => str_starts_with($attachment->mime_type, 'image/'))
                    ->map(fn (Attachment $attachment): array => [
                        'id' => $attachment->id,
                        'url' => Storage::disk('public')->url($attachment->path),
                        'mime_type' => $attachment->mime_type,
                        'size' => $attachment->size,
                    ])
                    ->values()
                    ->all(),
            ] : null),
        ];
    }
}
