<?php

namespace App\Models;

use Database\Factories\TeamMemberFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TeamMember extends Model
{
    /** @use HasFactory<TeamMemberFactory> */
    use HasFactory;

    public const ROLE_CAPTAIN = 'captain';

    public const ROLE_MEMBER = 'member';

    public const STATUS_INVITED = 'invited';

    public const STATUS_ACTIVE = 'active';

    public const STATUS_DECLINED = 'declined';

    public const STATUS_REMOVED = 'removed';

    protected $fillable = [
        'team_id', 'tournament_id', 'user_id', 'role', 'status',
        'is_active', 'removed_reason', 'removed_by',
    ];

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    public function team(): BelongsTo
    {
        return $this->belongsTo(Team::class);
    }

    public function tournament(): BelongsTo
    {
        return $this->belongsTo(Tournament::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function remover(): BelongsTo
    {
        return $this->belongsTo(User::class, 'removed_by');
    }

    public static function statusLabel(string $status): string
    {
        return [
            self::STATUS_INVITED => 'دعوت‌شده',
            self::STATUS_ACTIVE => 'فعال',
            self::STATUS_DECLINED => 'رد دعوت',
            self::STATUS_REMOVED => 'حذف‌شده',
        ][$status] ?? $status;
    }

    public static function roleLabel(string $role): string
    {
        return $role === self::ROLE_CAPTAIN ? 'سرگروه' : 'عضو';
    }
}
