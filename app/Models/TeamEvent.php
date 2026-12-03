<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TeamEvent extends Model
{
    public const TYPE_CREATED = 'created';

    public const TYPE_SUBMITTED = 'submitted';

    public const TYPE_EDITED = 'edited';

    public const TYPE_MEMBER_INVITED = 'member_invited';

    public const TYPE_MEMBER_ACCEPTED = 'member_accepted';

    public const TYPE_MEMBER_DECLINED = 'member_declined';

    public const TYPE_MEMBER_REMOVED = 'member_removed';

    public const TYPE_CHANGES_REQUESTED = 'changes_requested';

    public const TYPE_APPROVED = 'approved';

    public const TYPE_REJECTED = 'rejected';

    public const TYPE_WITHDRAWN = 'withdrawn';

    public const UPDATED_AT = null;

    protected $fillable = ['team_id', 'actor_id', 'type', 'note', 'data', 'created_at'];

    protected function casts(): array
    {
        return [
            'data' => 'array',
            'created_at' => 'datetime',
        ];
    }

    public function team(): BelongsTo
    {
        return $this->belongsTo(Team::class);
    }

    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_id');
    }

    public static function typeLabel(string $type): string
    {
        return [
            self::TYPE_CREATED => 'ایجاد تیم',
            self::TYPE_SUBMITTED => 'ارسال به بررسی',
            self::TYPE_EDITED => 'ویرایش تیم',
            self::TYPE_MEMBER_INVITED => 'دعوت عضو',
            self::TYPE_MEMBER_ACCEPTED => 'پذیرش دعوت',
            self::TYPE_MEMBER_DECLINED => 'رد دعوت',
            self::TYPE_MEMBER_REMOVED => 'حذف عضو',
            self::TYPE_CHANGES_REQUESTED => 'درخواست اصلاح',
            self::TYPE_APPROVED => 'تأیید تیم',
            self::TYPE_REJECTED => 'رد تیم',
            self::TYPE_WITHDRAWN => 'انصراف تیم',
        ][$type] ?? $type;
    }
}
