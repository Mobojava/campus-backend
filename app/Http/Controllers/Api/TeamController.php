<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\TeamMemberStoreRequest;
use App\Http\Requests\Api\TeamUpdateRequest;
use App\Http\Requests\Api\TournamentTeamStoreRequest;
use App\Http\Resources\Api\PublicTeamResource;
use App\Http\Resources\Api\TeamInvitationResource;
use App\Http\Resources\Api\TeamResource;
use App\Http\Resources\Api\TeamSummaryResource;
use App\Models\Team;
use App\Models\TeamMember;
use App\Models\Tournament;
use App\Services\TeamService;
use Dedoc\Scramble\Attributes\Group;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

#[Group('مسابقات', weight: 6)]
class TeamController extends Controller
{
    /** ثبت تیم جدید در مسابقه؛ وضعیت اولیه پیش‌نویس است و اعضای دعوت‌شده باید دعوت را بپذیرند. */
    public function store(TournamentTeamStoreRequest $request, Tournament $tournament, TeamService $service): JsonResponse
    {
        $team = $service->create(
            $tournament,
            $request->user(),
            $request->validated('name'),
            $request->validated('member_student_numbers') ?? [],
        );

        return response()->json(['data' => new TeamResource($this->loadTeam($team))], 201);
    }

    /** جزئیات تیم برای سرگروه یا اعضای فعال و دعوت‌شده. */
    public function show(Request $request, Team $team): TeamResource
    {
        abort_unless($team->isVisibleTo($request->user()), 404);

        return new TeamResource($this->loadTeam($team));
    }

    /** ترکیب تیم تأییدشدهٔ مسابقه برای همهٔ دانشجویان؛ فقط نام اعضای فعال و بدون شمارهٔ دانشجویی. */
    public function roster(Tournament $tournament, Team $team): PublicTeamResource
    {
        abort_if($team->tournament_id !== $tournament->id, 404);
        abort_unless($team->status === Team::STATUS_APPROVED, 404);

        $team->load('tournament');
        $team->setRelation(
            'members',
            $team->members()
                ->where('status', TeamMember::STATUS_ACTIVE)
                ->where('is_active', true)
                ->with('user')
                ->get()
                ->sortBy([
                    ['role', 'asc'],
                    ['id', 'asc'],
                ])
                ->values(),
        );

        return new PublicTeamResource($team);
    }

    /** فهرست تیم‌های کاربر جاری (سرگروهی یا عضویت). */
    public function myTeams(Request $request): AnonymousResourceCollection
    {
        return TeamSummaryResource::collection(
            Team::query()
                ->visibleTo($request->user())
                ->with('tournament')
                ->latest('id')
                ->paginate(15),
        );
    }

    /** دعوت‌های در انتظار پاسخ کاربر جاری. */
    public function invitations(Request $request): AnonymousResourceCollection
    {
        return TeamInvitationResource::collection(
            TeamMember::query()
                ->where('user_id', $request->user()->id)
                ->where('status', TeamMember::STATUS_INVITED)
                ->where('is_active', true)
                ->with('team.tournament')
                ->latest()
                ->paginate(15),
        );
    }

    /** تغییر نام تیم توسط سرگروه در بازهٔ ثبت‌نام؛ تیم تأییدشده به صف بررسی بازمی‌گردد. */
    public function update(TeamUpdateRequest $request, Team $team, TeamService $service): TeamResource
    {
        $this->ensureCaptain($team, $request);

        $team = $service->rename($team, $request->user(), $request->validated('name'));

        return new TeamResource($this->loadTeam($team));
    }

    /** ارسال تیم به صف بررسی. */
    public function submit(Request $request, Team $team, TeamService $service): TeamResource
    {
        $this->ensureCaptain($team, $request);

        return new TeamResource($this->loadTeam($service->submit($team, $request->user())));
    }

    /** انصراف کل تیم از مسابقه. */
    public function withdraw(Request $request, Team $team, TeamService $service): TeamResource
    {
        $this->ensureCaptain($team, $request);

        return new TeamResource($this->loadTeam($service->withdraw($team, $request->user())));
    }

    /** افزودن عضو با شمارهٔ دانشجویی؛ برای عضو دعوت‌نامه ارسال می‌شود. */
    public function addMember(TeamMemberStoreRequest $request, Team $team, TeamService $service): TeamResource
    {
        $this->ensureCaptain($team, $request);

        $service->addMember($team, $request->user(), $request->validated('student_number'));

        return new TeamResource($this->loadTeam($team->refresh()));
    }

    /** حذف عضو تیم با دلیل؛ سرگروه قابل حذف نیست. */
    public function removeMember(Request $request, Team $team, TeamMember $member, TeamService $service): TeamResource
    {
        $this->ensureCaptain($team, $request);
        abort_if($member->team_id !== $team->id, 404);

        $service->removeMember($team, $member, $request->user(), (string) $request->input('reason', ''));

        return new TeamResource($this->loadTeam($team->refresh()));
    }

    private function ensureCaptain(Team $team, Request $request): void
    {
        abort_unless($team->isVisibleTo($request->user()), 404);
        abort_unless($team->captain_id === $request->user()->id, 403, 'فقط سرگروه تیم به این عملیات دسترسی دارد.');
    }

    private function loadTeam(Team $team): Team
    {
        return $team->load(['tournament', 'members.user', 'events.actor']);
    }
}
