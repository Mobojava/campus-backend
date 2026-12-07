<?php

namespace App\Http\Resources\Api;

use App\Models\UserReport;
use App\Support\JalaliDate;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin UserReport */
class UserReportResource extends JsonResource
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
            'category' => $this->category,
            'category_label' => UserReport::CATEGORIES[$this->category] ?? $this->category,
            'location' => $this->location,
            'location_label' => UserReport::LOCATIONS[$this->location] ?? $this->location,
            'description' => $this->description,
            'status' => $this->status,
            'status_label' => UserReport::STATUSES[$this->status] ?? $this->status,
            'resolution_note' => $this->resolution_note,
            'reporter' => $this->whenLoaded('reporter', fn (): ?array => $this->reporter === null ? null : [
                'id' => $this->reporter->id,
                'full_name' => trim($this->reporter->first_name.' '.$this->reporter->last_name),
                'student_number' => $this->reporter->student_number,
            ]),
            'reviewer' => $this->whenLoaded('reviewer', fn (): ?array => $this->reviewer === null ? null : [
                'id' => $this->reviewer->id,
                'full_name' => trim($this->reviewer->first_name.' '.$this->reviewer->last_name),
            ]),
            'timeline' => [
                'created_at' => JalaliDate::format($this->created_at),
                'reviewed_at' => JalaliDate::format($this->reviewed_at),
            ],
        ];
    }
}
