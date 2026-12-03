<?php

namespace App\Models;

use Database\Factories\TournamentFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

class Tournament extends Model
{
    /** @use HasFactory<TournamentFactory> */
    use HasFactory;

    public const GENDER_MALE = 'male';

    public const GENDER_FEMALE = 'female';

    public const STATUS_DRAFT = 'draft';

    public const STATUS_REGISTRATION_OPEN = 'registration_open';

    public const STATUS_REGISTRATION_CLOSED = 'registration_closed';

    public const STATUS_IN_PROGRESS = 'in_progress';

    public const STATUS_FINISHED = 'finished';

    public const STATUS_CANCELLED = 'cancelled';

    public const REGISTRATION_NOT_STARTED = 'not_started';

    public const REGISTRATION_OPEN = 'open';

    public const REGISTRATION_CLOSED = 'closed';

    public const FORMAT_LEAGUE = 'league';

    public const FORMAT_KNOCKOUT = 'knockout';

    public const TIMEZONE = 'Asia/Tehran';

    protected $fillable = [
        'name', 'sport_id', 'description', 'gender', 'format', 'points_win', 'points_draw', 'points_loss',
        'registration_opens_at', 'registration_closes_at',
        'starts_at', 'ends_at', 'min_members', 'max_members', 'max_teams', 'rules', 'status', 'created_by',
    ];

    protected function casts(): array
    {
        return [
            'registration_opens_at' => 'datetime',
            'registration_closes_at' => 'datetime',
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
            'min_members' => 'integer',
            'max_members' => 'integer',
            'max_teams' => 'integer',
            'points_win' => 'integer',
            'points_draw' => 'integer',
            'points_loss' => 'integer',
        ];
    }

    public function sport(): BelongsTo
    {
        return $this->belongsTo(Sport::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function teams(): HasMany
    {
        return $this->hasMany(Team::class);
    }

    public function matches(): HasMany
    {
        return $this->hasMany(TournamentMatch::class);
    }

    public function registrationStatus(): string
    {
        if ($this->status !== self::STATUS_REGISTRATION_OPEN) {
            return self::REGISTRATION_CLOSED;
        }

        $now = Carbon::now(self::TIMEZONE);

        if ($this->registration_opens_at !== null && $now->lt($this->registration_opens_at)) {
            return self::REGISTRATION_NOT_STARTED;
        }

        if ($this->registration_closes_at !== null && $now->gt($this->registration_closes_at)) {
            return self::REGISTRATION_CLOSED;
        }

        return self::REGISTRATION_OPEN;
    }

    public function isRegistrationOpen(): bool
    {
        return $this->registrationStatus() === self::REGISTRATION_OPEN;
    }

    public static function genderLabel(string $gender): string
    {
        return $gender === self::GENDER_FEMALE ? 'بانوان' : 'آقایان';
    }

    public static function formatLabel(string $format): string
    {
        return [
            self::FORMAT_LEAGUE => 'لیگ (همه با همه)',
            self::FORMAT_KNOCKOUT => 'حذفی (جدولی)',
        ][$format] ?? $format;
    }

    /**
     * @return array<string, string>
     */
    public static function formatOptions(): array
    {
        return [
            self::FORMAT_LEAGUE => self::formatLabel(self::FORMAT_LEAGUE),
            self::FORMAT_KNOCKOUT => self::formatLabel(self::FORMAT_KNOCKOUT),
        ];
    }

    public static function statusLabel(string $status): string
    {
        return [
            self::STATUS_DRAFT => 'پیش‌نویس',
            self::STATUS_REGISTRATION_OPEN => 'ثبت‌نام باز',
            self::STATUS_REGISTRATION_CLOSED => 'ثبت‌نام بسته',
            self::STATUS_IN_PROGRESS => 'در حال برگزاری',
            self::STATUS_FINISHED => 'پایان‌یافته',
            self::STATUS_CANCELLED => 'لغوشده',
        ][$status] ?? $status;
    }

    public static function registrationStatusLabel(string $status): string
    {
        return [
            self::REGISTRATION_OPEN => 'باز',
            self::REGISTRATION_NOT_STARTED => 'شروع نشده',
            self::REGISTRATION_CLOSED => 'بسته',
        ][$status] ?? $status;
    }

    /**
     * @return array<string, string>
     */
    public static function statusOptions(): array
    {
        $options = [];

        foreach ([self::STATUS_DRAFT, self::STATUS_REGISTRATION_OPEN, self::STATUS_REGISTRATION_CLOSED, self::STATUS_IN_PROGRESS, self::STATUS_FINISHED, self::STATUS_CANCELLED] as $status) {
            $options[$status] = self::statusLabel($status);
        }

        return $options;
    }
}
