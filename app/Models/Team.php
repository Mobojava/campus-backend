<?php

namespace App\Models;

use App\Support\TeamName;
use Database\Factories\TeamFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Team extends Model
{
    /** @use HasFactory<TeamFactory> */
    use HasFactory;

    public const STATUS_DRAFT = 'draft';

    public const STATUS_PENDING = 'pending';

    public const STATUS_NEEDS_CHANGES = 'needs_changes';

    public const STATUS_APPROVED = 'approved';

    public const STATUS_REJECTED = 'rejected';

    public const STATUS_WITHDRAWN = 'withdrawn';

    protected $fillable = [
        'tournament_id', 'captain_id', 'name', 'normalized_name', 'status',
        'admin_note', 'submitted_at', 'reviewed_at', 'reviewed_by',
    ];

    protected function casts(): array
    {
        return [
            'submitted_at' => 'datetime',
            'reviewed_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (Team $team): void {
            if ($team->isDirty('name') || $team->normalized_name === null) {
                $team->normalized_name = TeamName::normalize((string) $team->name);
            }
        });
    }

    public function tournament(): BelongsTo
    {
        return $this->belongsTo(Tournament::class);
    }

    public function captain(): BelongsTo
    {
        return $this->belongsTo(User::class, 'captain_id');
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function members(): HasMany
    {
        return $this->hasMany(TeamMember::class);
    }

    public function events(): HasMany
    {
        return $this->hasMany(TeamEvent::class)->orderBy('created_at')->orderBy('id');
    }

    public function matchesAsTeamA(): HasMany
    {
        return $this->hasMany(TournamentMatch::class, 'team_a_id');
    }

    public function matchesAsTeamB(): HasMany
    {
        return $this->hasMany(TournamentMatch::class, 'team_b_id');
    }

    public function activeMembersCount(): int
    {
        return $this->members()->where('status', TeamMember::STATUS_ACTIVE)->count();
    }

    public function capacityUsedCount(): int
    {
        return $this->members()->whereIn('status', [TeamMember::STATUS_ACTIVE, TeamMember::STATUS_INVITED])->count();
    }

    public function isVisibleTo(User $user): bool
    {
        if ($this->captain_id === $user->id) {
            return true;
        }

        return $this->members()
            ->where('user_id', $user->id)
            ->whereIn('status', [TeamMember::STATUS_ACTIVE, TeamMember::STATUS_INVITED])
            ->where('is_active', true)
            ->exists();
    }

    public function scopeVisibleTo(Builder $query, User $user): Builder
    {
        return $query->where(function (Builder $query) use ($user): void {
            $query->where('captain_id', $user->id)
                ->orWhereHas('members', fn (Builder $members) => $members
                    ->where('user_id', $user->id)
                    ->whereIn('status', [TeamMember::STATUS_ACTIVE, TeamMember::STATUS_INVITED])
                    ->where('is_active', true));
        });
    }

    public static function statusLabel(string $status): string
    {
        return [
            self::STATUS_DRAFT => 'پیش‌نویس',
            self::STATUS_PENDING => 'در انتظار بررسی',
            self::STATUS_NEEDS_CHANGES => 'نیاز به اصلاح',
            self::STATUS_APPROVED => 'تأییدشده',
            self::STATUS_REJECTED => 'ردشده',
            self::STATUS_WITHDRAWN => 'انصراف‌داده',
        ][$status] ?? $status;
    }

    /**
     * @return array<string, string>
     */
    public static function statusOptions(): array
    {
        $options = [];

        foreach ([self::STATUS_DRAFT, self::STATUS_PENDING, self::STATUS_NEEDS_CHANGES, self::STATUS_APPROVED, self::STATUS_REJECTED, self::STATUS_WITHDRAWN] as $status) {
            $options[$status] = self::statusLabel($status);
        }

        return $options;
    }
}
