<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Reservation extends Model
{
    protected $fillable = ['hall_slot_id', 'user_id', 'sport_id', 'reserve_date', 'start_time', 'end_time', 'team_size', 'note', 'is_active', 'cancelled_at'];

    protected function casts(): array
    {
        return ['reserve_date' => 'date', 'team_size' => 'integer', 'cancelled_at' => 'datetime'];
    }

    public function slot(): BelongsTo
    {
        return $this->belongsTo(HallSlot::class, 'hall_slot_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function sport(): BelongsTo
    {
        return $this->belongsTo(Sport::class);
    }
}
