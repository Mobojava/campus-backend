<?php

namespace App\Services;

use App\Models\Reservation;
use App\Models\Team;
use App\Models\Tournament;
use App\Models\TournamentMatch;
use App\Models\User;
use App\Support\GameSlots;
use Carbon\Carbon;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Random\Engine\Mt19937;
use Random\Randomizer;

class TournamentMatchService
{
    public function __construct(
        private readonly ActivityLogger $activityLogger,
        private readonly NotificationService $notifications,
    ) {}

    /**
     * @return EloquentCollection<int, Team>
     */
    public function approvedTeams(Tournament $tournament): EloquentCollection
    {
        return $tournament->teams()
            ->where('status', Team::STATUS_APPROVED)
            ->orderBy('id')
            ->get();
    }

    /**
     * @return array{format: string, teams_count: int, has_existing: bool, rounds: array<int, array{round: int, round_label: string, matches: array<int, array<string, mixed>>}>}
     */
    public function preview(Tournament $tournament, string $format, bool $doubleRound = false, string $drawMode = 'random', ?int $seed = null): array
    {
        $teams = $this->approvedTeams($tournament);

        if ($teams->count() < 2) {
            $this->fail('برای ساخت برنامه دست‌کم ۲ تیم تأییدشده لازم است.');
        }

        $this->assertFormat($format);
        $seed ??= random_int(1, PHP_INT_MAX);

        if ($format === Tournament::FORMAT_LEAGUE) {
            $rounds = $this->previewLeague($teams, $doubleRound);
        } else {
            $rounds = $this->previewKnockout($teams, $drawMode, $seed);
        }

        return [
            'format' => $format,
            'teams_count' => $teams->count(),
            'has_existing' => $tournament->matches()->exists(),
            'seed' => $seed,
            'rounds' => $rounds,
        ];
    }

    public function buildSchedule(
        Tournament $tournament,
        string $format,
        bool $doubleRound,
        string $drawMode,
        User $admin,
        bool $replaceExisting = false,
        ?int $seed = null,
    ): void {
        $teams = $this->approvedTeams($tournament);

        if ($teams->count() < 2) {
            $this->fail('برای ساخت برنامه دست‌کم ۲ تیم تأییدشده لازم است.');
        }

        $this->assertFormat($format);

        if ($tournament->matches()->exists() && ! $replaceExisting) {
            $this->fail('برنامهٔ بازی‌های این مسابقه قبلاً ساخته شده است؛ برای ساخت دوباره، تأیید جایگزینی را فعال کنید.');
        }

        DB::transaction(function () use ($tournament, $format, $doubleRound, $drawMode, $admin, $teams, $seed): void {
            if ($tournament->matches()->exists()) {
                $this->clearSchedule($tournament);
            }

            $tournament->update(['format' => $format]);

            $format === Tournament::FORMAT_LEAGUE
                ? $this->persistLeague($tournament, $teams, $doubleRound, $admin)
                : $this->persistKnockout($tournament, $teams, $drawMode, $admin, $seed ?? random_int(1, PHP_INT_MAX));

            $this->activityLogger->log('tournament.schedule_built', $tournament, [
                'format' => $format,
                'teams_count' => $teams->count(),
                'double_round' => $format === Tournament::FORMAT_LEAGUE && $doubleRound,
                'draw_mode' => $format === Tournament::FORMAT_KNOCKOUT ? $drawMode : null,
            ], $admin->id);
        });

        $this->notifications->notifyMatchSchedulePublished($tournament);
    }

    /**
     * @param  array<int, mixed>  $data
     * @return array<int, array<string, mixed>>
     */
    public function updateMatch(TournamentMatch $match, array $data, User $admin): array
    {
        $match->loadMissing(['tournament', 'teamA', 'teamB']);

        if ($match->isFinished()) {
            $this->fail('بازی پایان‌یافته قابل ویرایش نیست؛ ابتدا نتیجه را اصلاح کنید.');
        }

        $scheduledAt = array_key_exists('scheduled_at', $data) ? $data['scheduled_at'] : $match->scheduled_at;
        $scheduledAt = $scheduledAt instanceof CarbonInterface ? Carbon::instance($scheduledAt) : null;
        $hallId = array_key_exists('hall_id', $data)
            ? (isset($data['hall_id']) ? (int) $data['hall_id'] : null)
            : $match->hall_id;
        $teamAId = array_key_exists('team_a_id', $data)
            ? (isset($data['team_a_id']) ? (int) $data['team_a_id'] : null)
            : $match->team_a_id;
        $teamBId = array_key_exists('team_b_id', $data)
            ? (isset($data['team_b_id']) ? (int) $data['team_b_id'] : null)
            : $match->team_b_id;
        $venue = array_key_exists('venue', $data) ? ($data['venue'] ?? null) : $match->venue;
        $notes = array_key_exists('notes', $data) ? ($data['notes'] ?? null) : $match->notes;

        if ($teamAId !== null && $teamAId === $teamBId) {
            $this->fail('تیم‌های الف و ب نباید یکسان باشند.', 'team_b_id');
        }

        $this->assertApprovedTeam($match->tournament, $teamAId);
        $this->assertApprovedTeam($match->tournament, $teamBId);

        $oldScheduledAt = $match->scheduled_at?->copy();
        $timeChanged = ($oldScheduledAt === null) !== ($scheduledAt === null)
            || ($oldScheduledAt !== null && $scheduledAt !== null && ! $oldScheduledAt->equalTo($scheduledAt));
        $warnings = $this->conflictWarnings($scheduledAt, $hallId);

        DB::transaction(function () use ($match, $scheduledAt, $hallId, $teamAId, $teamBId, $venue, $notes, $admin): void {
            $match->update([
                'scheduled_at' => $scheduledAt,
                'hall_id' => $hallId,
                'venue' => $venue,
                'notes' => $notes,
                'team_a_id' => $teamAId,
                'team_b_id' => $teamBId,
            ]);

            $this->activityLogger->log('match.schedule_updated', $match, [
                'tournament_id' => $match->tournament_id,
                'scheduled_at' => $scheduledAt?->toIso8601String(),
                'hall_id' => $hallId,
                'warnings' => count($this->conflictWarnings($scheduledAt, $hallId)),
            ], $admin->id);
        });

        if ($timeChanged && $scheduledAt !== null) {
            $this->notifications->notifyMatchTimeChanged($match->refresh());
        }

        return $warnings;
    }

    public function recordResult(
        TournamentMatch $match,
        int $scoreA,
        int $scoreB,
        ?string $notes,
        User $admin,
        ?int $winnerTeamId = null,
    ): TournamentMatch {
        $match->loadMissing(['tournament.sport', 'nextMatch']);
        $match->load(['teamA', 'teamB']);
        $tournament = $match->tournament;

        if ($match->status === TournamentMatch::STATUS_CANCELLED) {
            $this->fail('برای بازی لغوشده نمی‌توان نتیجه ثبت کرد.');
        }

        if ($match->team_a_id === null || $match->team_b_id === null) {
            $this->fail('تا مشخص‌شدن هر دو تیم، ثبت نتیجه ممکن نیست.');
        }

        if ($match->teamA?->status !== Team::STATUS_APPROVED || $match->teamB?->status !== Team::STATUS_APPROVED) {
            $this->fail('ثبت نتیجه فقط برای تیم‌های تأییدشده مجاز است.');
        }

        if ($scoreA < 0 || $scoreB < 0) {
            $this->fail('امتیازها نمی‌توانند منفی باشند.');
        }

        $isDraw = $scoreA === $scoreB;

        if ($isDraw && ($tournament->sport?->isVolleyball() ?? false)) {
            $this->fail('در رشتهٔ والیبال نتیجهٔ مساوی ثبت نمی‌شود.');
        }

        if ($isDraw && $tournament->format === Tournament::FORMAT_KNOCKOUT) {
            if ($winnerTeamId === null) {
                $this->fail('در بازی حذفی با نتیجهٔ مساوی، انتخاب برنده الزامی است.');
            }

            if (! in_array($winnerTeamId, [(int) $match->team_a_id, (int) $match->team_b_id], true)) {
                $this->fail('برندهٔ انتخاب‌شده باید یکی از دو تیم این بازی باشد.', 'winner_team_id');
            }

            if (trim((string) $notes) === '') {
                $this->fail('برای ثبت نتیجهٔ مساوی در بازی حذفی، دلیل (مثلاً ضربات پنالتی) را در یادداشت بنویسید.', 'notes');
            }

            $winnerId = $winnerTeamId;
        } else {
            $winnerId = $isDraw ? null : ($scoreA > $scoreB ? $match->team_a_id : $match->team_b_id);
        }
        $wasFinished = $match->isFinished();
        $oldWinnerId = $match->winner_team_id;

        DB::transaction(function () use ($match, $scoreA, $scoreB, $notes, $winnerId, $wasFinished, $oldWinnerId, $admin): void {
            $match->update([
                'status' => TournamentMatch::STATUS_FINISHED,
                'score_a' => $scoreA,
                'score_b' => $scoreB,
                'winner_team_id' => $winnerId,
                'notes' => $notes ?? $match->notes,
            ]);

            $this->advanceWinner($match, $oldWinnerId, $winnerId);

            $this->activityLogger->log('match.result_recorded', $match, [
                'tournament_id' => $match->tournament_id,
                'score_a' => $scoreA,
                'score_b' => $scoreB,
                'winner_team_id' => $winnerId,
                'edited' => $wasFinished,
            ], $admin->id);
        });

        $this->notifications->notifyMatchResultRecorded($match->refresh());

        return $match;
    }

    /**
     * @return array<int, array{rank: int, team_id: int, team_name: string, played: int, won: int, drawn: int, lost: int, scored: int, conceded: int, difference: int, points: int}>
     */
    public function standings(Tournament $tournament): array
    {
        if ($tournament->format !== Tournament::FORMAT_LEAGUE) {
            $this->fail('رده‌بندی فقط برای مسابقات لیگ قابل محاسبه است.');
        }

        $teams = $this->approvedTeams($tournament);
        $rows = [];

        foreach ($teams as $team) {
            $rows[$team->id] = [
                'team_id' => $team->id,
                'team_name' => $team->name,
                'played' => 0,
                'won' => 0,
                'drawn' => 0,
                'lost' => 0,
                'scored' => 0,
                'conceded' => 0,
                'difference' => 0,
                'points' => 0,
            ];
        }

        $matches = $tournament->matches()
            ->where('status', TournamentMatch::STATUS_FINISHED)
            ->whereNotNull('team_a_id')
            ->whereNotNull('team_b_id')
            ->whereNotNull('score_a')
            ->whereNotNull('score_b')
            ->get();

        foreach ($matches as $match) {
            if (! isset($rows[$match->team_a_id], $rows[$match->team_b_id])) {
                continue;
            }

            $scoreA = (int) $match->score_a;
            $scoreB = (int) $match->score_b;

            $this->applyStandingResult(
                $rows[$match->team_a_id],
                $scoreA,
                $scoreB,
                $tournament,
            );
            $this->applyStandingResult(
                $rows[$match->team_b_id],
                $scoreB,
                $scoreA,
                $tournament,
            );
        }

        $rows = array_values($rows);

        usort($rows, function (array $a, array $b): int {
            return [$b['points'], $b['difference'], $b['scored'], $a['team_name']]
                <=>
                [$a['points'], $a['difference'], $a['scored'], $b['team_name']];
        });

        foreach ($rows as $index => &$row) {
            $row['rank'] = $index + 1;
        }
        unset($row);

        return $rows;
    }

    /**
     * @return array<int, array{round: int, round_label: string, matches: Collection<int, TournamentMatch>}>
     */
    public function bracket(Tournament $tournament): array
    {
        if ($tournament->format !== Tournament::FORMAT_KNOCKOUT) {
            $this->fail('جدول حذفی فقط برای مسابقات حذفی قابل نمایش است.');
        }

        $matches = $tournament->matches()
            ->with(['teamA', 'teamB', 'winner'])
            ->orderBy('round')
            ->orderBy('id')
            ->get()
            ->groupBy('round');

        $rounds = [];

        foreach ($matches as $round => $roundMatches) {
            $rounds[] = [
                'round' => (int) $round,
                'round_label' => (string) $roundMatches->first()->round_label,
                'matches' => $roundMatches->values(),
            ];
        }

        return $rounds;
    }

    /**
     * @return array<int, array{reservation_id: int, start_time: string, end_time: string, user_name: string, hall_name: string}>
     */
    public function conflictWarnings(?CarbonInterface $scheduledAt, ?int $hallId): array
    {
        if ($scheduledAt === null || $hallId === null) {
            return [];
        }

        $start = Carbon::instance($scheduledAt)->setTimezone(Tournament::TIMEZONE);
        $end = $start->copy()->addMinutes(GameSlots::durationMinutes());

        return Reservation::query()
            ->where('is_active', true)
            ->whereDate('reserve_date', $start->toDateString())
            ->whereHas('slot', fn ($query) => $query->where('hall_id', $hallId))
            ->where('start_time', '<', $end->format('H:i:s'))
            ->where('end_time', '>', $start->format('H:i:s'))
            ->with(['user', 'slot.hall'])
            ->orderBy('start_time')
            ->get()
            ->map(fn (Reservation $reservation): array => [
                'reservation_id' => $reservation->id,
                'start_time' => substr((string) $reservation->start_time, 0, 5),
                'end_time' => substr((string) $reservation->end_time, 0, 5),
                'user_name' => trim(($reservation->user?->first_name ?? '').' '.($reservation->user?->last_name ?? '')) ?: 'دانشجو',
                'hall_name' => $reservation->slot?->hall?->name ?? 'سالن',
            ])
            ->all();
    }

    private function persistLeague(Tournament $tournament, EloquentCollection $teams, bool $doubleRound, User $admin): void
    {
        $pairings = $this->leaguePairings($teams->pluck('id')->all(), $doubleRound);

        foreach ($pairings as $index => $round) {
            $roundNumber = $index + 1;
            $roundLabel = $doubleRound && $index >= count($pairings) / 2
                ? 'دور برگشت '.($index - intdiv(count($pairings), 2) + 1)
                : 'دور '.$roundNumber;

            foreach ($round as [$teamAId, $teamBId]) {
                TournamentMatch::create([
                    'tournament_id' => $tournament->id,
                    'round' => $roundNumber,
                    'round_label' => $roundLabel,
                    'team_a_id' => $teamAId,
                    'team_b_id' => $teamBId,
                    'status' => TournamentMatch::STATUS_SCHEDULED,
                    'created_by' => $admin->id,
                ]);
            }
        }
    }

    private function persistKnockout(Tournament $tournament, EloquentCollection $teams, string $drawMode, User $admin, int $seed): void
    {
        $ids = $teams->pluck('id')->all();

        if ($drawMode !== 'manual') {
            $ids = $this->seededShuffle($ids, $seed);
        }

        $size = $this->bracketSize(count($ids));
        $totalRounds = (int) log($size, 2);
        $byes = $size - count($ids);
        $cursor = 0;
        $roundMatches = [];

        for ($round = 1; $round <= $totalRounds; $round++) {
            $matchesInRound = intdiv($size, 2 ** $round);
            $roundMatches[$round] = [];

            for ($index = 0; $index < $matchesInRound; $index++) {
                $teamAId = null;
                $teamBId = null;
                $winnerId = null;
                $status = TournamentMatch::STATUS_SCHEDULED;

                if ($round === 1) {
                    if ($index < $byes) {
                        $teamAId = $ids[$cursor++] ?? null;
                        $winnerId = $teamAId;
                        $status = TournamentMatch::STATUS_FINISHED;
                    } else {
                        $teamAId = $ids[$cursor++] ?? null;
                        $teamBId = $ids[$cursor++] ?? null;
                    }
                }

                $match = TournamentMatch::create([
                    'tournament_id' => $tournament->id,
                    'round' => $round,
                    'round_label' => $this->knockoutRoundLabel($round, $totalRounds),
                    'team_a_id' => $teamAId,
                    'team_b_id' => $teamBId,
                    'status' => $status,
                    'winner_team_id' => $winnerId,
                    'created_by' => $admin->id,
                ]);

                $roundMatches[$round][$index] = $match;
            }
        }

        foreach ($roundMatches as $round => $matches) {
            if ($round === $totalRounds) {
                continue;
            }

            foreach ($matches as $index => $match) {
                $match->update([
                    'next_match_id' => $roundMatches[$round + 1][intdiv($index, 2)]->id,
                    'next_slot' => $index % 2,
                ]);
            }
        }

        foreach ($roundMatches[1] as $match) {
            if ($match->winner_team_id !== null && $match->next_match_id !== null) {
                $this->placeInNextMatch($match, $match->winner_team_id);
            }
        }
    }

    /**
     * @param  array<int, int>  $teamIds
     * @return array<int, array<int, array{0: int, 1: int}>>
     */
    private function leaguePairings(array $teamIds, bool $doubleRound): array
    {
        if (count($teamIds) % 2 === 1) {
            $teamIds[] = null;
        }

        $count = count($teamIds);
        $rotation = $teamIds;
        $rounds = [];

        for ($round = 0; $round < $count - 1; $round++) {
            $pairs = [];

            for ($index = 0; $index < intdiv($count, 2); $index++) {
                $first = $rotation[$index];
                $second = $rotation[$count - 1 - $index];

                if ($first !== null && $second !== null) {
                    $pairs[] = [$first, $second];
                }
            }

            $rounds[] = $pairs;

            $last = array_pop($rotation);
            array_splice($rotation, 1, 0, [$last]);
        }

        if ($doubleRound) {
            $firstLeg = $rounds;

            foreach ($firstLeg as $pairs) {
                $rounds[] = array_map(fn (array $pair): array => [$pair[1], $pair[0]], $pairs);
            }
        }

        return $rounds;
    }

    /**
     * @return array<int, array{round: int, round_label: string, matches: array<int, array<string, mixed>>}>
     */
    private function previewLeague(EloquentCollection $teams, bool $doubleRound): array
    {
        $names = $teams->pluck('name', 'id');
        $pairings = $this->leaguePairings($teams->pluck('id')->all(), $doubleRound);
        $rounds = [];

        foreach ($pairings as $index => $pairs) {
            $label = $doubleRound && $index >= count($pairings) / 2
                ? 'دور برگشت '.($index - intdiv(count($pairings), 2) + 1)
                : 'دور '.($index + 1);

            $rounds[] = [
                'round' => $index + 1,
                'round_label' => $label,
                'matches' => array_map(fn (array $pair): array => [
                    'team_a_name' => $names[$pair[0]] ?? null,
                    'team_b_name' => $names[$pair[1]] ?? null,
                    'bye' => false,
                ], $pairs),
            ];
        }

        return $rounds;
    }

    /**
     * @return array<int, array{round: int, round_label: string, matches: array<int, array<string, mixed>>}>
     */
    private function previewKnockout(EloquentCollection $teams, string $drawMode, int $seed): array
    {
        $names = $teams->pluck('name', 'id');
        $ids = $teams->pluck('id')->all();

        if ($drawMode !== 'manual') {
            $ids = $this->seededShuffle($ids, $seed);
        }

        $size = $this->bracketSize(count($ids));
        $totalRounds = (int) log($size, 2);
        $byes = $size - count($ids);
        $cursor = 0;
        $rounds = [];

        for ($round = 1; $round <= $totalRounds; $round++) {
            $matchesInRound = intdiv($size, 2 ** $round);
            $matches = [];

            for ($index = 0; $index < $matchesInRound; $index++) {
                $teamAId = null;
                $teamBId = null;

                if ($round === 1) {
                    if ($index < $byes) {
                        $teamAId = $ids[$cursor++] ?? null;
                    } else {
                        $teamAId = $ids[$cursor++] ?? null;
                        $teamBId = $ids[$cursor++] ?? null;
                    }
                }

                $matches[] = [
                    'team_a_name' => $teamAId !== null ? ($names[$teamAId] ?? null) : null,
                    'team_b_name' => $teamBId !== null ? ($names[$teamBId] ?? null) : null,
                    'bye' => $round === 1 && $teamAId !== null && $teamBId === null,
                ];
            }

            $rounds[] = [
                'round' => $round,
                'round_label' => $this->knockoutRoundLabel($round, $totalRounds),
                'matches' => $matches,
            ];
        }

        return $rounds;
    }

    private function clearSchedule(Tournament $tournament): void
    {
        $tournament->matches()->update(['next_match_id' => null]);
        $tournament->matches()->delete();
    }

    private function advanceWinner(TournamentMatch $match, ?int $oldWinnerId, ?int $winnerId): void
    {
        if ($match->next_match_id === null) {
            return;
        }

        $next = $match->nextMatch;

        if ($next === null) {
            return;
        }

        if ($oldWinnerId !== null && $oldWinnerId !== $winnerId && $next->isFinished()) {
            $this->fail('نتیجهٔ بازی بعدی قبلاً ثبت شده است؛ ابتدا آن را اصلاح یا پاک کنید.');
        }

        $this->placeInNextMatch($match, $winnerId);
    }

    private function placeInNextMatch(TournamentMatch $match, ?int $teamId): void
    {
        if ($match->next_match_id === null) {
            return;
        }

        $column = $match->next_slot === 0 ? 'team_a_id' : 'team_b_id';

        TournamentMatch::query()
            ->whereKey($match->next_match_id)
            ->update([$column => $teamId]);
    }

    private function applyStandingResult(array &$row, int $scored, int $conceded, Tournament $tournament): void
    {
        $row['played']++;
        $row['scored'] += $scored;
        $row['conceded'] += $conceded;
        $row['difference'] = $row['scored'] - $row['conceded'];

        if ($scored > $conceded) {
            $row['won']++;
            $row['points'] += $tournament->points_win;
        } elseif ($scored === $conceded) {
            $row['drawn']++;
            $row['points'] += $tournament->points_draw;
        } else {
            $row['lost']++;
            $row['points'] += $tournament->points_loss;
        }
    }

    private function bracketSize(int $teamsCount): int
    {
        $size = 1;

        while ($size < $teamsCount) {
            $size *= 2;
        }

        return $size;
    }

    /**
     * @param  array<int, int>  $ids
     * @return array<int, int>
     */
    private function seededShuffle(array $ids, int $seed): array
    {
        return (new Randomizer(new Mt19937($seed)))->shuffleArray($ids);
    }

    private function knockoutRoundLabel(int $round, int $totalRounds): string
    {
        return match ($totalRounds - $round) {
            0 => 'فینال',
            1 => 'نیمه‌نهایی',
            2 => 'یک‌چهارم نهایی',
            3 => 'یک‌هشتم نهایی',
            4 => 'یک‌شانزدهم نهایی',
            default => 'دور '.$round,
        };
    }

    private function assertFormat(string $format): void
    {
        if (! in_array($format, [Tournament::FORMAT_LEAGUE, Tournament::FORMAT_KNOCKOUT], true)) {
            $this->fail('قالب مسابقه باید لیگ یا حذفی باشد.');
        }
    }

    private function assertApprovedTeam(Tournament $tournament, ?int $teamId): void
    {
        if ($teamId === null) {
            return;
        }

        $exists = $tournament->teams()
            ->whereKey($teamId)
            ->where('status', Team::STATUS_APPROVED)
            ->exists();

        if (! $exists) {
            $this->fail('فقط تیم‌های تأییدشدهٔ همین مسابقه قابل انتخاب هستند.');
        }
    }

    private function fail(string $message, string $field = 'match'): never
    {
        throw ValidationException::withMessages([$field => $message]);
    }
}
