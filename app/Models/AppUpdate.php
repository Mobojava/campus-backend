<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AppUpdate extends Model
{
    protected $fillable = ['version', 'description', 'download_url', 'is_mandatory', 'published_at'];

    protected function casts(): array
    {
        return [
            'is_mandatory' => 'boolean',
            'published_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (AppUpdate $appUpdate): void {
            if ($appUpdate->published_at === null) {
                $appUpdate->published_at = now();
            }
        });
    }
}
