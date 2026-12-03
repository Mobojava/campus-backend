<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\Api\TournamentResource;
use App\Models\Team;
use App\Models\Tournament;
use App\Models\User;
use Dedoc\Scramble\Attributes\Group;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Pagination\LengthAwarePaginator;

#[Group('مسابقات', weight: 6)]
class TournamentController extends Controller
{
    /** فهرست مسابقات منتشرشده همراه با وضعیت ثبت‌نام، زمان سرور و تیم کاربر جاری. */
    public function index(Request $request): AnonymousResourceCollection
    {
        $tournaments = Tournament::query()
            ->where('status', '!=', Tournament::STATUS_DRAFT)
            ->with('sport')
            ->withCount('teams')
            ->orderByRaw('CASE WHEN registration_closes_at >= ? THEN 0 ELSE 1 END', [now(Tournament::TIMEZONE)->toDateTimeString()])
            ->orderBy('registration_closes_at')
            ->paginate(15);

        $this->attachMyTeams($tournaments, $request->user());

        return TournamentResource::collection($tournaments);
    }

    /** جزئیات یک مسابقه همراه با وضعیت ثبت‌نام، زمان سرور و تیم کاربر جاری. */
    public function show(Request $request, Tournament $tournament): TournamentResource
    {
        abort_if($tournament->status === Tournament::STATUS_DRAFT, 404);

        $tournament->load('sport')->loadCount('teams');
        $tournament->setAttribute('my_team', $this->myTeamFor($tournament, $request->user()));

        return new TournamentResource($tournament);
    }

    private function attachMyTeams(LengthAwarePaginator $tournaments, User $user): void
    {
        $teams = Team::query()
            ->visibleTo($user)
            ->whereIn('tournament_id', $tournaments->getCollection()->pluck('id'))
            ->latest('id')
            ->get()
            ->unique('tournament_id')
            ->keyBy('tournament_id');

        $tournaments->getCollection()->each(
            fn (Tournament $tournament) => $tournament->setAttribute('my_team', $teams->get($tournament->id)),
        );
    }

    private function myTeamFor(Tournament $tournament, User $user): ?Team
    {
        return Team::query()
            ->visibleTo($user)
            ->where('tournament_id', $tournament->id)
            ->latest('id')
            ->first();
    }
}
