<?php

namespace App\Models;

use Database\Factories\UserReportFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class UserReport extends Model
{
    /** @use HasFactory<UserReportFactory> */
    use HasFactory;

    /** @var array<string, string> */
    public const LOCATIONS = [
        'cafeteria' => 'سلف غذا',
        'sports_hall' => 'سالن ورزشی',
        'dormitory' => 'خوابگاه',
        'other' => 'سایر',
    ];

    /** @var array<string, string> */
    public const CATEGORIES = [
        'verbal_abuse' => 'فحاشی و توهین',
        'disturbance' => 'ایجاد اختلال',
        'vandalism' => 'آسیب عمدی به اموال',
        'harassment' => 'مزاحمت',
        'other' => 'سایر',
    ];

    /** @var array<string, string> */
    public const STATUSES = [
        'pending' => 'در انتظار بررسی',
        'in_review' => 'در حال بررسی',
        'resolved' => 'رسیدگی‌شده',
        'dismissed' => 'ردشده',
    ];

    protected $fillable = [
        'user_id', 'reporter_id', 'location', 'category', 'description',
        'status', 'resolution_note', 'reviewed_by', 'reviewed_at',
    ];

    protected $attributes = ['status' => 'pending'];

    protected function casts(): array
    {
        return [
            'reviewed_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function reporter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reporter_id');
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }
}
