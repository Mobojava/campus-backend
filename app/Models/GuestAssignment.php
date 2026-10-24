<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphMany;

class GuestAssignment extends Model
{
    protected $fillable = ['guest_request_id', 'dormitory_id', 'room_number', 'bed_number', 'assigned_by', 'note', 'supervisor_approved_at'];

    protected function casts(): array
    {
        return ['supervisor_approved_at' => 'datetime'];
    }

    public function guestRequest(): BelongsTo
    {
        return $this->belongsTo(GuestRequest::class);
    }

    public function dormitory(): BelongsTo
    {
        return $this->belongsTo(Dormitory::class);
    }

    public function assignedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_by');
    }

    public function attachments(): MorphMany
    {
        return $this->morphMany(Attachment::class, 'attachable');
    }
}
