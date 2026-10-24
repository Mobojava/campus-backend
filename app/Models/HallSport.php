<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\Pivot;

class HallSport extends Pivot
{
    protected $table = 'hall_sport';

    protected $fillable = ['hall_id', 'sport_id'];

    public $incrementing = false;

    public $timestamps = false;
}
