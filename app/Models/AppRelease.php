<?php

namespace App\Models;

use Database\Factories\AppReleaseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AppRelease extends Model
{
    /** @use HasFactory<AppReleaseFactory> */
    use HasFactory;

    public const UPDATED_AT = null;

    protected $fillable = [
        'version_name',
        'version_code',
        'apk_path',
        'external_download_url',
        'apk_size',
        'sha256',
        'release_notes',
        'is_mandatory',
        'is_active',
        'uploaded_by',
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'version_code' => 'integer',
            'apk_size' => 'integer',
            'is_mandatory' => 'boolean',
            'is_active' => 'boolean',
            'created_at' => 'datetime',
        ];
    }

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    public static function latestActive(): ?self
    {
        return static::query()
            ->where('is_active', true)
            ->orderByDesc('version_code')
            ->first();
    }

    public static function latestMandatoryActive(): ?self
    {
        return static::query()
            ->where('is_active', true)
            ->where('is_mandatory', true)
            ->orderByDesc('version_code')
            ->first();
    }

    public static function latestActiveVersionCode(): int
    {
        return (int) static::query()
            ->where('is_active', true)
            ->max('version_code');
    }

    public function downloadUrl(): string
    {
        return route('api.app.download', ['version_code' => $this->version_code]);
    }

    public function downloadFilename(): string
    {
        return 'campus-services-'.$this->version_name.'.apk';
    }
}
