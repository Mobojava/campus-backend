<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\Api\TournamentMatchResource;
use App\Models\Team;
use App\Models\Tournament;
use App\Models\TournamentMatch;
use App\Services\TournamentMatchService;
use Dedoc\Scramble\Attributes\Group;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

#[Group('مسابقات', weight: 6)]
class TournamentMatchController extends Controller
{
    public function __construct(private readonly TournamentMatchService $matches) {}

    /** فهرست بازی‌های یک مسابقه؛ فیلترهای اختیاری round (شمارهٔ دور) و team (شناسهٔ تیم). */
    public function index(Request $request, Tournament $tournament): AnonymousResourceCollection
    {
        abort_if($tournament->status === Tournament::STATUS_DRAFT, 404);

        $matches = $tournament->matches()
            ->with(['tournament', 'teamA', 'teamB', 'hall'])
            ->when($request->filled('round'), fn ($query) => $query->where('round', (int) $request->query('round')))
            ->when($request->filled('team'), fn ($query) => $query->where(
                fn ($inner) => $inner
                    ->where('team_a_id', (int) $request->query('team'))
                    ->orWhere('team_b_id', (int) $request->query('team')),
            ))
            ->orderBy('round')
            ->orderByRaw('scheduled_at IS NULL')
            ->orderBy('scheduled_at')
            ->orderBy('id')
            ->paginate(50);

        return TournamentMatchResource::collection($matches);
    }

    /** جدول رده‌بندی مسابقات لیگ؛ فقط بازی‌های پایان‌یافته محاسبه می‌شوند. */
    public function standings(Tournament $tournament): array
    {
        abort_if($tournament->status === Tournament::STATUS_DRAFT, 404);

        return [
            'data' => $this->matches->standings($tournament),
            'tournament_id' => $tournament->id,
            'format' => $tournament->format,
        ];
    }

    /** جدول حذفی مسابقات knockout به‌صورت دورهای مرتب. */
    public function bracket(Tournament $tournament): array
    {
        abort_if($tournament->status === Tournament::STATUS_DRAFT, 404);

        $rounds = collect($this->matches->bracket($tournament))
            ->map(fn (array $round): array => [
                'round' => $round['round'],
                'round_label' => $round['round_label'],
                'matches' => TournamentMatchResource::collection($round['matches'])->resolve(),
            ])
            ->all();

        return [
            'data' => $rounds,
            'tournament_id' => $tournament->id,
            'format' => $tournament->format,
        ];
    }

    /** بازی‌های تیم‌های کاربر جاری، به ترتیب نزدیک‌ترین زمان برگزاری. */
    public function myMatches(Request $request): AnonymousResourceCollection
    {
        $teamIds = Team::query()
            ->visibleTo($request->user())
            ->pluck('id');

        $now = now();
        $matches = TournamentMatch::query()
            ->whereHas('tournament', fn ($query) => $query->where('status', '!=', Tournament::STATUS_DRAFT))
            ->where(function ($query) use ($teamIds): void {
                $query->whereIn('team_a_id', $teamIds)->orWhereIn('team_b_id', $teamIds);
            })
            ->with(['tournament', 'teamA', 'teamB', 'hall'])
            ->get()
            ->sortBy(fn (TournamentMatch $match): int => $match->scheduled_at === null
                ? PHP_INT_MAX
                : (int) abs($match->scheduled_at->diffInSeconds($now)))
            ->values();

        return TournamentMatchResource::collection($matches);
    }
}
