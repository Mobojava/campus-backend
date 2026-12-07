<?php

namespace App\Models;

use App\Enums\NotificationType;
use App\Support\NotificationSettings;
use Database\Factories\NotificationFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Prunable;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Notification extends Model
{
    /** @use HasFactory<NotificationFactory> */
    use HasFactory;

    use Prunable;

    public const UPDATED_AT = null;

    protected $fillable = ['user_id', 'type', 'title', 'body', 'data', 'read_at'];

    protected function casts(): array
    {
        return [
            'type' => NotificationType::class,
            'data' => 'array',
            'read_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function scopeUnread(Builder $query): Builder
    {
        return $query->whereNull('read_at');
    }

    public function scopeWithinRetention(Builder $query): Builder
    {
        $days = NotificationSettings::retentionDays();

        if ($days === 0) {
            return $query;
        }

        return $query->where('created_at', '>=', now()->subDays($days));
    }

    public function prunable(): Builder
    {
        $days = NotificationSettings::retentionDays();

        if ($days === 0) {
            return static::query()->whereRaw('1 = 0');
        }

        return static::query()
            ->where('created_at', '<', now()->subDays($days));
    }
}
