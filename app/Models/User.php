<?php

namespace App\Models;

use App\Support\PermissionCatalog;
use Database\Factories\UserFactory;
use Filament\Models\Contracts\FilamentUser;
use Filament\Models\Contracts\HasName;
use Filament\Panel;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable implements FilamentUser, HasName
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, HasRoles, Notifiable;

    protected $fillable = [
        'first_name', 'last_name', 'national_id', 'student_number', 'phone', 'password',
        'gender', 'course_type', 'role', 'status', 'approved_at', 'approved_by', 'auth_source',
    ];

    protected $hidden = ['national_id', 'password', 'TOKEN', 'remember_token'];

    public function canAccessPanel(Panel $panel): bool
    {
        return $this->role === 'admin' && $this->status === 'active';
    }

    public function getFilamentName(): string
    {
        return trim($this->first_name.' '.$this->last_name) ?: $this->student_number;
    }

    public function isSuperAdmin(): bool
    {
        return $this->hasRole(PermissionCatalog::SUPER_ADMIN);
    }

    protected function casts(): array
    {
        return [
            'approved_at' => 'datetime',
            'password' => 'hashed',
            'must_change_password' => 'boolean',
            'initial_password_expires_at' => 'datetime',
            'samad_verified_at' => 'datetime',
        ];
    }

    public function samadLinked(): bool
    {
        return $this->samad_verified_at !== null;
    }

    public function initialPasswordExpired(): bool
    {
        return $this->must_change_password
            && $this->initial_password_expires_at !== null
            && $this->initial_password_expires_at->isPast();
    }

    /** @return array{can_use_self: bool, can_use_dorm: bool, samad_linked: bool, must_change_password: bool} */
    public function capabilities(): array
    {
        $samadLinked = $this->samadLinked();

        return [
            'can_use_self' => $samadLinked,
            'can_use_dorm' => $samadLinked,
            'samad_linked' => $samadLinked,
            'must_change_password' => (bool) $this->must_change_password,
        ];
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(self::class, 'approved_by');
    }

    public function approvedUsers(): HasMany
    {
        return $this->hasMany(self::class, 'approved_by');
    }

    public function tickets(): HasMany
    {
        return $this->hasMany(Ticket::class);
    }

    public function closedTickets(): HasMany
    {
        return $this->hasMany(Ticket::class, 'closed_by');
    }

    public function ticketReplies(): HasMany
    {
        return $this->hasMany(TicketReply::class);
    }

    public function reservations(): HasMany
    {
        return $this->hasMany(Reservation::class);
    }

    public function guestRequests(): HasMany
    {
        return $this->hasMany(GuestRequest::class, 'host_user_id');
    }

    public function guestAssignments(): HasMany
    {
        return $this->hasMany(GuestAssignment::class, 'assigned_by');
    }

    public function activityLogs(): HasMany
    {
        return $this->hasMany(ActivityLog::class);
    }

    public function notifications(): HasMany
    {
        return $this->hasMany(Notification::class);
    }

    public function notificationPreferences(): HasMany
    {
        return $this->hasMany(NotificationPreference::class);
    }

    public function announcements(): HasMany
    {
        return $this->hasMany(Announcement::class, 'created_by');
    }

    public function reportsReceived(): HasMany
    {
        return $this->hasMany(UserReport::class);
    }

    public function reportsSubmitted(): HasMany
    {
        return $this->hasMany(UserReport::class, 'reporter_id');
    }

    public function captainedTeams(): HasMany
    {
        return $this->hasMany(Team::class, 'captain_id');
    }

    public function teamMemberships(): HasMany
    {
        return $this->hasMany(TeamMember::class);
    }

    public function createdTournaments(): HasMany
    {
        return $this->hasMany(Tournament::class, 'created_by');
    }
}
