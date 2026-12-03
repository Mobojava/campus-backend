<?php

namespace App\Services;

use App\Models\Team;
use App\Models\TeamEvent;
use App\Models\TeamMember;
use App\Models\Tournament;
use App\Models\User;
use App\Support\TeamName;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class TeamService
{
    public function __construct(
        private readonly ActivityLogger $activityLogger,
        private readonly NotificationService $notifications,
    ) {}

    /**
     * @param  array<int, string>  $memberStudentNumbers
     */
    public function create(Tournament $tournament, User $captain, string $name, array $memberStudentNumbers = []): Team
    {
        $this->assertRegistrationOpen($tournament);
        $this->assertEligible($tournament, $captain, 'شما شرایط ثبت‌نام در این مسابقه را ندارید.');
        $this->assertNoActiveTeam($tournament, $captain);
        $this->assertTeamNameAvailable($tournament, $name);
        $this->assertTeamCapacityFor($tournament);

        $numbers = collect($memberStudentNumbers)
            ->map(fn ($number): string => trim((string) $number))
            ->filter()
            ->unique()
            ->values();

        if (1 + $numbers->count() > $tournament->max_members) {
            $this->fail('تعداد اعضای تیم از سقف مجاز ('.$tournament->max_members.' نفر) بیشتر است.');
        }

        $invitees = $numbers->map(function (string $number) use ($tournament, $captain): User {
            if ($number === (string) $captain->student_number) {
                $this->fail('شمارهٔ دانشجویی سرگروه را در فهرست اعضا وارد نکنید.');
            }

            $user = $this->resolveStudent($tournament, $number);
            $this->assertNotInAnotherTeam($tournament, $user);

            return $user;
        });

        try {
            return DB::transaction(function () use ($tournament, $captain, $name, $invitees): Team {
                $team = Team::create([
                    'tournament_id' => $tournament->id,
                    'captain_id' => $captain->id,
                    'name' => $name,
                    'status' => Team::STATUS_DRAFT,
                ]);

                TeamMember::create([
                    'team_id' => $team->id,
                    'tournament_id' => $tournament->id,
                    'user_id' => $captain->id,
                    'role' => TeamMember::ROLE_CAPTAIN,
                    'status' => TeamMember::STATUS_ACTIVE,
                    'is_active' => true,
                ]);

                $this->recordEvent($team, $captain, TeamEvent::TYPE_CREATED, null, ['name' => $team->name]);

                foreach ($invitees as $invitee) {
                    $member = TeamMember::create([
                        'team_id' => $team->id,
                        'tournament_id' => $tournament->id,
                        'user_id' => $invitee->id,
                        'role' => TeamMember::ROLE_MEMBER,
                        'status' => TeamMember::STATUS_INVITED,
                        'is_active' => true,
                    ]);

                    $this->recordEvent($team, $captain, TeamEvent::TYPE_MEMBER_INVITED, null, ['member_id' => $member->id]);
                    $this->notifications->notifyTeamInvitation($member);
                }

                $this->log('team.created', $team, $captain);

                return $team;
            });
        } catch (QueryException $exception) {
            if ($this->isUniqueViolation($exception)) {
                $this->fail('تیمی با این نام در این مسابقه ثبت شده است. نام دیگری انتخاب کنید.');
            }

            throw $exception;
        }
    }

    public function submit(Team $team, User $actor): Team
    {
        $team->loadMissing('tournament');
        $this->assertCaptain($team, $actor);
        $this->assertRegistrationOpen($team->tournament);

        if (! in_array($team->status, [Team::STATUS_DRAFT, Team::STATUS_NEEDS_CHANGES], true)) {
            $this->fail('فقط تیم پیش‌نویس یا نیازمند اصلاح را می‌توان به بررسی ارسال کرد.');
        }

        $activeMembers = $team->activeMembersCount();

        if ($activeMembers < $team->tournament->min_members) {
            $this->fail('برای ارسال به بررسی، تعداد اعضای فعال باید دست‌کم '.$team->tournament->min_members.' نفر باشد.');
        }

        DB::transaction(function () use ($team, $actor): void {
            $team->update(['status' => Team::STATUS_PENDING, 'submitted_at' => now()]);
            $this->recordEvent($team, $actor, TeamEvent::TYPE_SUBMITTED, null, ['active_members' => $team->activeMembersCount()]);
            $this->log('team.submitted', $team, $actor);
        });

        return $team->refresh();
    }

    public function withdraw(Team $team, User $actor): Team
    {
        $team->loadMissing('tournament');
        $this->assertCaptain($team, $actor);
        $this->assertRegistrationOpen($team->tournament);

        if ($team->status === Team::STATUS_WITHDRAWN) {
            $this->fail('این تیم قبلاً انصراف داده است.');
        }

        DB::transaction(function () use ($team, $actor): void {
            $team->update(['status' => Team::STATUS_WITHDRAWN]);
            $this->recordEvent($team, $actor, TeamEvent::TYPE_WITHDRAWN);
            $this->log('team.withdrawn', $team, $actor);
        });

        return $team->refresh();
    }

    public function rename(Team $team, User $actor, string $name): Team
    {
        $team->loadMissing('tournament');
        $this->assertCaptain($team, $actor);
        $this->assertRegistrationOpen($team->tournament);
        $this->assertEditable($team);
        $this->assertTeamNameAvailable($team->tournament, $name, $team->id);

        DB::transaction(function () use ($team, $actor, $name): void {
            $team->update(['name' => $name]);
            $this->resetReviewedStatus($team);
            $this->recordEvent($team, $actor, TeamEvent::TYPE_EDITED, null, ['name' => $name]);
            $this->log('team.updated', $team, $actor);
        });

        return $team->refresh();
    }

    public function addMember(Team $team, User $actor, string $studentNumber): TeamMember
    {
        $team->loadMissing('tournament');
        $this->assertCaptain($team, $actor);
        $this->assertRegistrationOpen($team->tournament);
        $this->assertEditable($team);
        $this->assertCapacityAvailable($team);

        $user = $this->resolveStudent($team->tournament, $studentNumber);
        $this->assertNotInTeam($team, $user, 'این دانشجو قبلاً عضو یا دعوت‌شدهٔ همین تیم است.');
        $this->assertNotInAnotherTeam($team->tournament, $user, $team->id);

        $member = DB::transaction(function () use ($team, $actor, $user): TeamMember {
            $member = TeamMember::create([
                'team_id' => $team->id,
                'tournament_id' => $team->tournament_id,
                'user_id' => $user->id,
                'role' => TeamMember::ROLE_MEMBER,
                'status' => TeamMember::STATUS_INVITED,
                'is_active' => true,
            ]);

            $this->resetReviewedStatus($team);
            $this->recordEvent($team, $actor, TeamEvent::TYPE_MEMBER_INVITED, null, ['member_id' => $member->id]);
            $this->notifications->notifyTeamInvitation($member);
            $this->log('team.member_invited', $team, $actor, ['member_id' => $member->id]);

            return $member;
        });

        return $member;
    }

    public function removeMember(Team $team, TeamMember $member, User $actor, string $reason, bool $byAdmin = false): void
    {
        $team->loadMissing('tournament');

        if (! $byAdmin) {
            $this->assertCaptain($team, $actor);
            $this->assertRegistrationOpen($team->tournament);
        }

        if ($member->team_id !== $team->id) {
            $this->fail('این عضو به تیم انتخاب‌شده تعلق ندارد.');
        }

        if ($member->role === TeamMember::ROLE_CAPTAIN) {
            $this->fail('سرگروه را نمی‌توان حذف کرد؛ فقط امکان انصراف کل تیم وجود دارد.');
        }

        if (! in_array($member->status, [TeamMember::STATUS_ACTIVE, TeamMember::STATUS_INVITED], true)) {
            $this->fail('این عضو در وضعیت قابل حذف نیست.');
        }

        if (trim($reason) === '') {
            $this->fail('دلیل حذف عضو الزامی است.', 'reason');
        }

        DB::transaction(function () use ($team, $member, $actor, $reason, $byAdmin): void {
            $wasActive = $member->status === TeamMember::STATUS_ACTIVE;

            $member->update([
                'status' => TeamMember::STATUS_REMOVED,
                'is_active' => null,
                'removed_reason' => $reason,
                'removed_by' => $actor->id,
            ]);

            if ($byAdmin) {
                if ($wasActive && $team->status === Team::STATUS_APPROVED && $team->activeMembersCount() < $team->tournament->min_members) {
                    $team->update(['status' => Team::STATUS_NEEDS_CHANGES, 'reviewed_at' => now(), 'reviewed_by' => $actor->id]);
                }
            } else {
                $this->resetReviewedStatus($team);
            }

            $this->recordEvent($team, $actor, TeamEvent::TYPE_MEMBER_REMOVED, $reason, ['member_id' => $member->id]);
            $this->notifications->notifyTeamMemberRemoved($member);
            $this->log('team.member_removed', $team, $actor, ['member_id' => $member->id, 'by_admin' => $byAdmin]);
        });
    }

    public function acceptInvitation(TeamMember $member, User $user): TeamMember
    {
        $this->assertInvitationOwner($member, $user);
        $member->loadMissing('team.tournament');
        $this->assertRegistrationOpen($member->team->tournament);

        DB::transaction(function () use ($member, $user): void {
            $member->update(['status' => TeamMember::STATUS_ACTIVE, 'is_active' => true]);
            $this->recordEvent($member->team, $user, TeamEvent::TYPE_MEMBER_ACCEPTED, null, ['member_id' => $member->id]);
            $this->notifications->notifyTeamInvitationResponse($member, true);
            $this->log('team.member_accepted', $member->team, $user, ['member_id' => $member->id]);
        });

        return $member->refresh();
    }

    public function declineInvitation(TeamMember $member, User $user): TeamMember
    {
        $this->assertInvitationOwner($member, $user);
        $member->loadMissing('team.tournament');
        $this->assertRegistrationOpen($member->team->tournament);

        DB::transaction(function () use ($member, $user): void {
            $member->update(['status' => TeamMember::STATUS_DECLINED, 'is_active' => null]);
            $this->recordEvent($member->team, $user, TeamEvent::TYPE_MEMBER_DECLINED, null, ['member_id' => $member->id]);
            $this->notifications->notifyTeamInvitationResponse($member, false);
            $this->log('team.member_declined', $member->team, $user, ['member_id' => $member->id]);
        });

        return $member->refresh();
    }

    public function approve(Team $team, User $admin): Team
    {
        $team->loadMissing('tournament');

        if (! in_array($team->status, [Team::STATUS_PENDING, Team::STATUS_NEEDS_CHANGES], true)) {
            $this->fail('فقط تیم در انتظار بررسی یا نیازمند اصلاح قابل تأیید است.');
        }

        if ($team->activeMembersCount() < $team->tournament->min_members) {
            $this->fail('تعداد اعضای فعال تیم کمتر از حداقل مجاز است؛ ابتدا اعضا را تکمیل کنید.');
        }

        DB::transaction(function () use ($team, $admin): void {
            $team->update([
                'status' => Team::STATUS_APPROVED,
                'admin_note' => null,
                'reviewed_at' => now(),
                'reviewed_by' => $admin->id,
            ]);

            $this->recordEvent($team, $admin, TeamEvent::TYPE_APPROVED);
            $this->notifications->notifyTeamApproved($team);
            $this->log('team.approved', $team, $admin);
        });

        return $team->refresh();
    }

    public function requestChanges(Team $team, User $admin, string $reason): Team
    {
        $team->loadMissing('tournament');
        $this->assertReason($reason);

        if (! in_array($team->status, [Team::STATUS_PENDING, Team::STATUS_NEEDS_CHANGES], true)) {
            $this->fail('فقط تیم در انتظار بررسی یا نیازمند اصلاح قابل بازگشت است.');
        }

        DB::transaction(function () use ($team, $admin, $reason): void {
            $team->update([
                'status' => Team::STATUS_NEEDS_CHANGES,
                'admin_note' => $reason,
                'reviewed_at' => now(),
                'reviewed_by' => $admin->id,
            ]);

            $this->recordEvent($team, $admin, TeamEvent::TYPE_CHANGES_REQUESTED, $reason);
            $this->notifications->notifyTeamNeedsChanges($team);
            $this->log('team.changes_requested', $team, $admin);
        });

        return $team->refresh();
    }

    public function reject(Team $team, User $admin, string $reason): Team
    {
        $team->loadMissing('tournament');
        $this->assertReason($reason);

        if (! in_array($team->status, [Team::STATUS_PENDING, Team::STATUS_NEEDS_CHANGES], true)) {
            $this->fail('فقط تیم در انتظار بررسی یا نیازمند اصلاح قابل رد است.');
        }

        DB::transaction(function () use ($team, $admin, $reason): void {
            $team->update([
                'status' => Team::STATUS_REJECTED,
                'admin_note' => $reason,
                'reviewed_at' => now(),
                'reviewed_by' => $admin->id,
            ]);

            $this->recordEvent($team, $admin, TeamEvent::TYPE_REJECTED, $reason);
            $this->notifications->notifyTeamRejected($team);
            $this->log('team.rejected', $team, $admin);
        });

        return $team->refresh();
    }

    public function adminAddMember(Team $team, User $admin, string $studentNumber): TeamMember
    {
        $team->loadMissing('tournament');

        if ($team->status === Team::STATUS_WITHDRAWN) {
            $this->fail('تیم انصراف‌داده قابل ویرایش نیست.');
        }

        $this->assertCapacityAvailable($team);
        $user = $this->resolveStudent($team->tournament, $studentNumber);
        $this->assertNotInTeam($team, $user, 'این دانشجو قبلاً عضو یا دعوت‌شدهٔ همین تیم است.');
        $this->assertNotInAnotherTeam($team->tournament, $user, $team->id);

        return DB::transaction(function () use ($team, $admin, $user): TeamMember {
            $member = TeamMember::create([
                'team_id' => $team->id,
                'tournament_id' => $team->tournament_id,
                'user_id' => $user->id,
                'role' => TeamMember::ROLE_MEMBER,
                'status' => TeamMember::STATUS_ACTIVE,
                'is_active' => true,
            ]);

            $this->recordEvent($team, $admin, TeamEvent::TYPE_MEMBER_INVITED, 'افزودن عضو توسط مدیر', ['member_id' => $member->id]);
            $this->log('team.member_added', $team, $admin, ['member_id' => $member->id]);

            return $member;
        });
    }

    public function adminRename(Team $team, User $admin, string $name): Team
    {
        $team->loadMissing('tournament');

        if ($team->status === Team::STATUS_WITHDRAWN) {
            $this->fail('تیم انصراف‌داده قابل ویرایش نیست.');
        }

        $this->assertTeamNameAvailable($team->tournament, $name, $team->id);

        DB::transaction(function () use ($team, $admin, $name): void {
            $team->update(['name' => $name]);
            $this->recordEvent($team, $admin, TeamEvent::TYPE_EDITED, 'ویرایش نام توسط مدیر', ['name' => $name]);
            $this->log('team.updated', $team, $admin, ['by_admin' => true]);
        });

        return $team->refresh();
    }

    private function assertRegistrationOpen(Tournament $tournament): void
    {
        if (! $tournament->isRegistrationOpen()) {
            $this->fail('در حال حاضر ثبت‌نام این مسابقه باز نیست.');
        }
    }

    private function assertEligible(Tournament $tournament, User $user, string $message): void
    {
        if ($user->status !== 'active' || $user->gender !== $tournament->gender) {
            $this->fail($message);
        }
    }

    private function assertCaptain(Team $team, User $user): void
    {
        if ($team->captain_id !== $user->id) {
            $this->fail('فقط سرگروه تیم به این عملیات دسترسی دارد.');
        }
    }

    private function assertEditable(Team $team): void
    {
        if (in_array($team->status, [Team::STATUS_WITHDRAWN, Team::STATUS_REJECTED], true)) {
            $this->fail('این تیم در وضعیت فعلی قابل ویرایش نیست.');
        }
    }

    private function assertNoActiveTeam(Tournament $tournament, User $user): void
    {
        $exists = Team::query()
            ->where('tournament_id', $tournament->id)
            ->where('captain_id', $user->id)
            ->whereNotIn('status', [Team::STATUS_WITHDRAWN, Team::STATUS_REJECTED])
            ->exists();

        if ($exists) {
            $this->fail('شما قبلاً در این مسابقه تیم ثبت کرده‌اید.');
        }
    }

    private function assertTeamCapacityFor(Tournament $tournament): void
    {
        if ($tournament->max_teams === null) {
            return;
        }

        $count = $tournament->teams()->where('status', '!=', Team::STATUS_WITHDRAWN)->count();

        if ($count >= $tournament->max_teams) {
            $this->fail('ظرفیت تیم‌های این مسابقه تکمیل شده است.');
        }
    }

    private function assertCapacityAvailable(Team $team): void
    {
        if ($team->capacityUsedCount() >= $team->tournament->max_members) {
            $this->fail('تعداد اعضای دعوت‌شده و فعال تیم به سقف مجاز ('.$team->tournament->max_members.' نفر) رسیده است.');
        }
    }

    private function assertNotInTeam(Team $team, User $user, string $message): void
    {
        $exists = $team->members()
            ->where('user_id', $user->id)
            ->whereIn('status', [TeamMember::STATUS_ACTIVE, TeamMember::STATUS_INVITED])
            ->exists();

        if ($exists) {
            $this->fail($message);
        }
    }

    private function assertNotInAnotherTeam(Tournament $tournament, User $user, ?int $ignoreTeamId = null): void
    {
        $exists = TeamMember::query()
            ->where('tournament_id', $tournament->id)
            ->where('user_id', $user->id)
            ->whereIn('status', [TeamMember::STATUS_ACTIVE, TeamMember::STATUS_INVITED])
            ->when($ignoreTeamId !== null, fn ($query) => $query->where('team_id', '!=', $ignoreTeamId))
            ->exists();

        if ($exists) {
            $this->fail('این دانشجو در تیم دیگری از همین مسابقه عضو یا دعوت‌شده است.');
        }
    }

    private function assertTeamNameAvailable(Tournament $tournament, string $name, ?int $ignoreTeamId = null): void
    {
        $normalized = TeamName::normalize($name);

        $exists = Team::query()
            ->where('tournament_id', $tournament->id)
            ->where('normalized_name', $normalized)
            ->when($ignoreTeamId !== null, fn ($query) => $query->whereKeyNot($ignoreTeamId))
            ->exists();

        if ($exists) {
            $this->fail('نام «'.$name.'» در این مسابقه قبلاً ثبت شده است. نام دیگری انتخاب کنید.');
        }
    }

    private function assertReason(string $reason): void
    {
        if (trim($reason) === '') {
            $this->fail('وارد کردن دلیل الزامی است.', 'reason');
        }
    }

    private function resolveStudent(Tournament $tournament, string $studentNumber): User
    {
        $studentNumber = trim($studentNumber);

        $user = User::query()
            ->where('student_number', $studentNumber)
            ->where('status', 'active')
            ->first();

        if ($user === null) {
            $this->fail('دانشجوی فعالی با شمارهٔ دانشجویی «'.$studentNumber.'» یافت نشد.');
        }

        if ($user->gender !== $tournament->gender) {
            $this->fail('جنسیت این دانشجو با جنسیت مسابقه هم‌خوانی ندارد.');
        }

        return $user;
    }

    private function resetReviewedStatus(Team $team): void
    {
        if (in_array($team->status, [Team::STATUS_APPROVED, Team::STATUS_NEEDS_CHANGES], true)) {
            $team->update(['status' => Team::STATUS_PENDING]);
        }
    }

    private function assertInvitationOwner(TeamMember $member, User $user): void
    {
        if ($member->user_id !== $user->id || $member->status !== TeamMember::STATUS_INVITED) {
            $this->fail('این دعوت برای شما معتبر نیست.');
        }
    }

    private function recordEvent(Team $team, ?User $actor, string $type, ?string $note = null, array $data = []): void
    {
        TeamEvent::create([
            'team_id' => $team->id,
            'actor_id' => $actor?->id,
            'type' => $type,
            'note' => $note,
            'data' => $data === [] ? null : $data,
        ]);
    }

    private function log(string $action, Team $team, ?User $actor, array $properties = []): void
    {
        $this->activityLogger->log($action, $team, [
            'tournament_id' => $team->tournament_id,
            'status' => $team->status,
            ...$properties,
        ], $actor?->id);
    }

    private function fail(string $message, string $field = 'team'): never
    {
        throw ValidationException::withMessages([$field => $message]);
    }

    private function isUniqueViolation(QueryException $exception): bool
    {
        return ($exception->errorInfo[1] ?? null) === 1062
            || str_contains($exception->getMessage(), 'UNIQUE constraint failed');
    }
}
