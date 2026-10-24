<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\MorphMany;

class GuestRequest extends Model
{
    protected $fillable = ['host_user_id', 'host_student_number', 'guest_first_name', 'guest_last_name', 'guest_national_id', 'guest_phone', 'guest_university', 'nights', 'arrival_date', 'status', 'admin_note', 'ip_address'];

    protected function casts(): array
    {
        return ['nights' => 'integer', 'arrival_date' => 'date'];
    }

    public function host(): BelongsTo
    {
        return $this->belongsTo(User::class, 'host_user_id');
    }

    public function assignment(): HasOne
    {
        return $this->hasOne(GuestAssignment::class);
    }

    public function attachments(): MorphMany
    {
        return $this->morphMany(Attachment::class, 'attachable');
    }
}
