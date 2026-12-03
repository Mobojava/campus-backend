<?php

namespace App\Models;

use Database\Factories\TournamentMatchFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class TournamentMatch extends Model
{
    /** @use HasFactory<TournamentMatchFactory> */
    use HasFactory;

    public const STATUS_SCHEDULED = 'scheduled';

    public const STATUS_IN_PROGRESS = 'in_progress';

    public const STATUS_FINISHED = 'finished';

    public const STATUS_POSTPONED = 'postponed';

    public const STATUS_CANCELLED = 'cancelled';

    protected $table = 'matches';

    protected $fillable = [
        'tournament_id', 'round', 'round_label', 'team_a_id', 'team_b_id',
        'scheduled_at', 'venue', 'hall_id', 'status', 'score_a', 'score_b',
        'winner_team_id', 'next_match_id', 'next_slot', 'notes', 'created_by',
    ];

    protected function casts(): array
    {
        return [
            'round' => 'integer',
            'scheduled_at' => 'datetime',
            'score_a' => 'integer',
            'score_b' => 'integer',
            'next_slot' => 'integer',
        ];
    }

    public function tournament(): BelongsTo
    {
        return $this->belongsTo(Tournament::class);
    }

    public function teamA(): BelongsTo
    {
        return $this->belongsTo(Team::class, 'team_a_id');
    }

    public function teamB(): BelongsTo
    {
        return $this->belongsTo(Team::class, 'team_b_id');
    }

    public function winner(): BelongsTo
    {
        return $this->belongsTo(Team::class, 'winner_team_id');
    }

    public function hall(): BelongsTo
    {
        return $this->belongsTo(Hall::class);
    }

    public function nextMatch(): BelongsTo
    {
        return $this->belongsTo(self::class, 'next_match_id');
    }

    public function previousMatches(): HasMany
    {
        return $this->hasMany(self::class, 'next_match_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function isFinished(): bool
    {
        return $this->status === self::STATUS_FINISHED;
    }

    public static function statusLabel(string $status): string
    {
        return [
            self::STATUS_SCHEDULED => 'برنامه‌ریزی‌شده',
            self::STATUS_IN_PROGRESS => 'در حال برگزاری',
            self::STATUS_FINISHED => 'پایان‌یافته',
            self::STATUS_POSTPONED => 'به تعویق افتاده',
            self::STATUS_CANCELLED => 'لغوشده',
        ][$status] ?? $status;
    }

    /**
     * @return array<string, string>
     */
    public static function statusOptions(): array
    {
        $options = [];

        foreach ([self::STATUS_SCHEDULED, self::STATUS_IN_PROGRESS, self::STATUS_FINISHED, self::STATUS_POSTPONED, self::STATUS_CANCELLED] as $status) {
            $options[$status] = self::statusLabel($status);
        }

        return $options;
    }
}
