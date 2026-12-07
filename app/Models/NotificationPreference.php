<?php

namespace App\Models;

use App\Enums\NotificationChannel;
use App\Enums\NotificationType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class NotificationPreference extends Model
{
    protected $fillable = ['user_id', 'channel', 'enabled'];

    protected function casts(): array
    {
        return [
            'enabled' => 'boolean',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public static function isEnabled(User $user, NotificationType $type): bool
    {
        $channel = NotificationChannel::forType($type);

        return static::query()
            ->where('user_id', $user->id)
            ->where('channel', $channel->value)
            ->where('enabled', true)
            ->exists();
    }
}
