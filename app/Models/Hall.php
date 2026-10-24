<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Hall extends Model
{
    protected $fillable = ['name', 'type', 'description', 'is_active'];

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    public function sports(): BelongsToMany
    {
        return $this->belongsToMany(Sport::class)->using(HallSport::class);
    }

    public function slots(): HasMany
    {
        return $this->hasMany(HallSlot::class);
    }
}
