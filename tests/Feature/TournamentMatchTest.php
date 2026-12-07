<?php

namespace Tests\Feature;

use App\Enums\NotificationType;
use App\Filament\Resources\Tournaments\Pages\TournamentMatches;
use App\Models\Hall;
use App\Models\HallSlot;
use App\Models\Notification;
use App\Models\Reservation;
use App\Models\Team;
use App\Models\TeamMember;
use App\Models\Tournament;
use App\Models\TournamentMatch;
use App\Models\User;
use App\Services\TournamentMatchService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Tests\TestCase;

class TournamentMatchTest extends TestCase
{
    use RefreshDatabase;

    public function test_league_schedule_is_built_only_from_approved_teams(): void
    {
        $tournament = Tournament::factory()->create();
        $teams = $this->approvedTeams($tournament, 4);
        Team::factory()->create(['tournament_id' => $tournament->id]);

        app(TournamentMatchService::class)->buildSchedule(
            $tournament,
            Tournament::FORMAT_LEAGUE,
            false,
            'random',
            $this->admin(),
        );

        $matches = $tournament->matches()->get();

        $this->assertCount(6, $matches);
        $this->assertCount(3, $matches->pluck('round')->unique());
        $this->assertTrue($matches->every(fn (TournamentMatch $match): bool => $match->status === TournamentMatch::STATUS_SCHEDULED));
        $this->assertTrue($matches->every(
            fn (TournamentMatch $match): bool => $teams->pluck('id')->contains($match->team_a_id)
                && $teams->pluck('id')->contains($match->team_b_id),
        ));
        $this->assertCount(4, $matches->pluck('team_a_id')->merge($matches->pluck('team_b_id'))->unique());

        foreach ($teams as $team) {
            $this->assertSame(3, $matches->filter(
                fn (TournamentMatch $match): bool => $match->team_a_id === $team->id || $match->team_b_id === $team->id,
            )->count());
        }

        $this->assertDatabaseHas('activity_logs', ['action' => 'tournament.schedule_built', 'subject_id' => $tournament->id]);
        $this->assertSame(Tournament::FORMAT_LEAGUE, $tournament->fresh()->format);
    }

    public function test_league_double_round_doubles_the_schedule(): void
    {
        $tournament = Tournament::factory()->create();
        $this->approvedTeams($tournament, 3);

        app(TournamentMatchService::class)->buildSchedule(
            $tournament,
            Tournament::FORMAT_LEAGUE,
            true,
            'random',
            $this->admin(),
        );

        $matches = $tournament->matches()->get();

        $this->assertCount(6, $matches);
        $this->assertCount(6, $matches->pluck('round')->unique());
        $this->assertTrue($matches->contains(fn (TournamentMatch $match): bool => str_starts_with($match->round_label, 'دور برگشت')));
    }

    public function test_schedule_requires_two_approved_teams_and_confirmation_to_replace(): void
    {
        $service = app(TournamentMatchService::class);
        $admin = $this->admin();

        $empty = Tournament::factory()->create();
        $this->approvedTeams($empty, 1);

        try {
            $service->buildSchedule($empty, Tournament::FORMAT_LEAGUE, false, 'random', $admin);
            $this->fail('Expected validation failure for a single team.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('match', $exception->errors());
        }

        $tournament = Tournament::factory()->create();
        $this->approvedTeams($tournament, 3);
        $service->buildSchedule($tournament, Tournament::FORMAT_LEAGUE, false, 'random', $admin);
        $firstMatchId = $tournament->matches()->value('id');

        try {
            $service->buildSchedule($tournament, Tournament::FORMAT_LEAGUE, false, 'random', $admin);
            $this->fail('Expected validation failure for an existing schedule.');
        } catch (ValidationException $exception) {
            $this->assertStringContainsString('تأیید جایگزینی', $exception->errors()['match'][0]);
        }

        $service->buildSchedule($tournament, Tournament::FORMAT_LEAGUE, false, 'random', $admin, replaceExisting: true);

        $this->assertSame(3, $tournament->matches()->count());
        $this->assertDatabaseMissing('matches', ['id' => $firstMatchId]);
    }

    public function test_knockout_schedule_handles_odd_team_count_with_byes(): void
    {
        $tournament = Tournament::factory()->knockout()->create();
        $this->approvedTeams($tournament, 5);
        $service = app(TournamentMatchService::class);

        $preview = $service->preview($tournament, Tournament::FORMAT_KNOCKOUT, false, 'random');
        $this->assertCount(4, $preview['rounds'][0]['matches']);
        $this->assertSame(3, collect($preview['rounds'][0]['matches'])->where('bye', true)->count());

        $service->buildSchedule($tournament, Tournament::FORMAT_KNOCKOUT, false, 'random', $this->admin(), seed: $preview['seed']);

        $matches = $tournament->matches()->orderBy('round')->orderBy('id')->get();
        $rounds = $matches->groupBy('round');

        $this->assertCount(7, $matches);
        $this->assertCount(3, $rounds);
        $this->assertSame('یک‌چهارم نهایی', $rounds[1]->first()->round_label);
        $this->assertSame('نیمه‌نهایی', $rounds[2]->first()->round_label);
        $this->assertSame('فینال', $rounds[3]->first()->round_label);

        $byes = $rounds[1]->filter(fn (TournamentMatch $match): bool => $match->team_b_id === null);
        $this->assertCount(3, $byes);
        $this->assertTrue($byes->every(fn (TournamentMatch $match): bool => $match->status === TournamentMatch::STATUS_FINISHED && $match->winner_team_id !== null));

        $semiOne = $rounds[2]->sortBy('id')->values()[0];
        $semiTwo = $rounds[2]->sortBy('id')->values()[1];
        $this->assertNotNull($semiOne->team_a_id);
        $this->assertNotNull($semiOne->team_b_id);
        $this->assertNotNull($semiTwo->team_a_id);
        $this->assertNull($semiTwo->team_b_id);
        $this->assertSame($rounds[3]->first()->id, $semiOne->next_match_id);
    }

    public function test_knockout_winner_advances_and_editing_a_result_cannot_change_a_finished_next_match(): void
    {
        $tournament = Tournament::factory()->knockout()->create();
        $this->approvedTeams($tournament, 4);
        $admin = $this->admin();
        $service = app(TournamentMatchService::class);

        $service->buildSchedule($tournament, Tournament::FORMAT_KNOCKOUT, false, 'random', $admin, seed: 42);

        $firstRound = $tournament->matches()->where('round', 1)->orderBy('id')->get();
        $final = $tournament->matches()->where('round', 2)->orderBy('id')->sole();

        $first = $firstRound[0];
        $winner = $service->recordResult($first, 3, 1, null, $admin)->winner_team_id;
        $this->assertSame($winner, $final->fresh()->team_a_id);

        $service->recordResult($firstRound[1], 0, 2, null, $admin);
        $this->assertNotNull($final->fresh()->team_b_id);

        $service->recordResult($final->fresh(), 2, 1, null, $admin);
        $this->assertSame(TournamentMatch::STATUS_FINISHED, $final->fresh()->status);

        $this->assertDatabaseHas('activity_logs', ['action' => 'match.result_recorded', 'subject_id' => $first->id]);
        $this->assertDatabaseHas('activity_logs', ['action' => 'match.result_recorded', 'subject_id' => $final->id]);

        $loser = $first->team_a_id === $winner ? $first->team_b_id : $first->team_a_id;

        try {
            $service->recordResult($first->fresh(), 0, 5, null, $admin);
            $this->fail('Expected validation failure when changing a winner after the next match finished.');
        } catch (ValidationException $exception) {
            $this->assertStringContainsString('بازی بعدی', $exception->errors()['match'][0]);
        }

        $this->assertNotSame($loser, $first->fresh()->winner_team_id);
    }

    public function test_league_standings_apply_points_and_tiebreakers(): void
    {
        $tournament = Tournament::factory()->create();
        [$a, $b, $c, $d] = $this->approvedTeams($tournament, 4)->all();
        Team::factory()->create(['tournament_id' => $tournament->id]);

        $this->finishedMatch($tournament, $a, $b, 2, 1);
        $this->finishedMatch($tournament, $a, $c, 0, 0);
        $this->finishedMatch($tournament, $a, $d, 3, 0);
        $this->finishedMatch($tournament, $b, $c, 2, 0);
        $this->finishedMatch($tournament, $b, $d, 1, 1);
        $this->finishedMatch($tournament, $c, $d, 2, 2);

        $rows = app(TournamentMatchService::class)->standings($tournament);

        $this->assertCount(4, $rows);
        $this->assertSame([$a->id, $b->id, $c->id, $d->id], array_column($rows, 'team_id'));
        $this->assertSame([7, 4, 2, 2], array_column($rows, 'points'));
        $this->assertSame(1, $rows[0]['rank']);
        $this->assertSame(3, $rows[0]['played']);
        $this->assertSame(2, $rows[0]['won']);
        $this->assertSame(1, $rows[0]['drawn']);
        $this->assertSame(4, $rows[0]['difference']);
        $this->assertSame(2, $rows[2]['scored']);
        $this->assertSame(-2, $rows[2]['difference']);
        $this->assertSame(3, $rows[3]['scored']);
    }

    public function test_standings_break_full_ties_by_team_name(): void
    {
        $tournament = Tournament::factory()->create();
        $first = Team::factory()->approved()->create(['tournament_id' => $tournament->id, 'name' => 'الف']);
        $second = Team::factory()->approved()->create(['tournament_id' => $tournament->id, 'name' => 'ب']);

        $this->finishedMatch($tournament, $first, $second, 1, 1);

        $rows = app(TournamentMatchService::class)->standings($tournament);

        $this->assertSame(['الف', 'ب'], array_column($rows, 'team_name'));
        $this->assertSame([1, 1], array_column($rows, 'points'));
    }

    public function test_match_api_is_read_only_and_respects_visibility(): void
    {
        $tournament = Tournament::factory()->create();
        [$a, $b, $c] = $this->approvedTeams($tournament, 3)->all();
        $captain = $a->captain;
        $admin = $this->admin();

        app(TournamentMatchService::class)->buildSchedule(
            $tournament,
            Tournament::FORMAT_LEAGUE,
            false,
            'random',
            $admin,
        );

        $nearest = $tournament->matches()->where('team_a_id', $a->id)->first();
        $nearest->update(['scheduled_at' => now()->addDay()]);
        $farther = $tournament->matches()->where('team_a_id', $a->id)->whereKeyNot($nearest->id)->first();
        $farther->update(['scheduled_at' => now()->addDays(3)]);

        $this->getJson("/api/tournaments/{$tournament->id}/matches")->assertUnauthorized();

        $this->actingAs($captain)
            ->getJson("/api/tournaments/{$tournament->id}/matches")
            ->assertOk()
            ->assertJsonCount(3, 'data')
            ->assertJsonStructure(['data' => [[
                'id', 'tournament_id', 'round', 'round_label', 'status', 'status_label',
                'scheduled_at', 'timezone', 'team_a', 'team_b', 'score_a', 'score_b',
            ]]]);

        $this->actingAs($captain)
            ->getJson("/api/tournaments/{$tournament->id}/matches?round=2")
            ->assertOk()
            ->assertJsonCount(1, 'data');

        $this->actingAs($captain)
            ->getJson("/api/tournaments/{$tournament->id}/matches?team={$a->id}")
            ->assertOk()
            ->assertJsonCount(2, 'data');

        $this->actingAs($captain)
            ->getJson("/api/tournaments/{$tournament->id}/standings")
            ->assertOk()
            ->assertJsonCount(3, 'data')
            ->assertJsonPath('data.0.team_id', $a->id);

        $this->actingAs($captain)
            ->getJson("/api/tournaments/{$tournament->id}/bracket")
            ->assertUnprocessable();

        $this->actingAs($captain)
            ->getJson('/api/my/matches')
            ->assertOk()
            ->assertJsonPath('data.0.id', $nearest->id);

        $draft = Tournament::factory()->draft()->create();
        $this->actingAs($captain)->getJson("/api/tournaments/{$draft->id}/matches")->assertNotFound();
    }

    public function test_bracket_api_returns_knockout_rounds(): void
    {
        $tournament = Tournament::factory()->knockout()->create();
        $this->approvedTeams($tournament, 4);
        $captain = $tournament->teams()->first()->captain;

        app(TournamentMatchService::class)->buildSchedule(
            $tournament,
            Tournament::FORMAT_KNOCKOUT,
            false,
            'random',
            $this->admin(),
            seed: 7,
        );

        $this->actingAs($captain)
            ->getJson("/api/tournaments/{$tournament->id}/bracket")
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.1.round_label', 'فینال')
            ->assertJsonStructure(['data' => [[
                'round', 'round_label', 'matches' => [['id', 'team_a', 'team_b', 'status']],
            ]]]);
    }

    public function test_match_notifications_reach_active_members_once(): void
    {
        $tournament = Tournament::factory()->create();
        [$a, $b] = $this->approvedTeams($tournament, 2)->all();

        foreach ([$a, $b] as $team) {
            TeamMember::factory()->create([
                'team_id' => $team->id,
                'tournament_id' => $tournament->id,
                'user_id' => $team->captain_id,
                'role' => TeamMember::ROLE_CAPTAIN,
            ]);
            TeamMember::factory()->create([
                'team_id' => $team->id,
                'tournament_id' => $tournament->id,
            ]);
        }

        $this->enableNotificationsFor(
            ...User::query()
                ->whereIn('id', TeamMember::query()->whereIn('team_id', [$a->id, $b->id])->pluck('user_id'))
                ->get()
                ->all(),
        );

        $admin = $this->admin();
        $service = app(TournamentMatchService::class);
        $service->buildSchedule($tournament, Tournament::FORMAT_LEAGUE, false, 'random', $admin);

        $this->assertSame(4, Notification::query()->where('type', NotificationType::MatchSchedulePublished->value)->count());

        $match = $tournament->matches()->sole();
        $service->updateMatch($match, ['scheduled_at' => now()->addDay(), 'hall_id' => null], $admin);

        $this->assertSame(4, Notification::query()->where('type', NotificationType::MatchTimeChanged->value)->count());

        $service->recordResult($match->fresh(), 2, 0, null, $admin);

        $this->assertSame(4, Notification::query()->where('type', NotificationType::MatchResultRecorded->value)->count());
    }

    public function test_hall_reservation_conflicts_are_reported_with_a_blocking_suggestion(): void
    {
        $tournament = Tournament::factory()->create();
        $this->approvedTeams($tournament, 2);
        $match = TournamentMatch::factory()->create(['tournament_id' => $tournament->id]);

        $hall = Hall::create(['name' => 'سالن مرکزی', 'type' => 'gym', 'is_active' => true]);
        $slot = HallSlot::create([
            'hall_id' => $hall->id,
            'weekday' => 3,
            'start_time' => '10:00',
            'end_time' => '11:00',
            'is_active' => true,
        ]);
        Reservation::create([
            'hall_slot_id' => $slot->id,
            'user_id' => $this->student()->id,
            'reserve_date' => '2026-12-10',
            'start_time' => '10:00',
            'end_time' => '11:00',
            'is_active' => true,
        ]);

        $warnings = app(TournamentMatchService::class)->updateMatch($match, [
            'scheduled_at' => Carbon::parse('2026-12-10 10:30:00', Tournament::TIMEZONE),
            'hall_id' => $hall->id,
        ], $this->admin());

        $this->assertCount(1, $warnings);
        $this->assertSame($hall->name, $warnings[0]['hall_name']);
        $this->assertSame('10:00', $warnings[0]['start_time']);
        $this->assertDatabaseHas('activity_logs', ['action' => 'match.schedule_updated', 'subject_id' => $match->id]);
    }

    public function test_panel_matches_page_previews_before_building_the_schedule(): void
    {
        $tournament = Tournament::factory()->create();
        $this->approvedTeams($tournament, 4);

        $this->actingAs($this->admin());

        Livewire::test(TournamentMatches::class, ['record' => $tournament->getKey()])
            ->callAction('buildSchedule', data: [
                'format' => Tournament::FORMAT_LEAGUE,
                'double_round' => false,
                'draw_mode' => 'random',
            ])
            ->assertSet('schedulePreview.has_existing', false)
            ->assertSet('schedulePreview.teams_count', 4)
            ->call('confirmSchedule')
            ->assertSet('schedulePreview', null);

        $this->assertSame(6, $tournament->matches()->count());
    }

    public function test_panel_edit_action_combines_typed_date_with_the_picked_time(): void
    {
        $tournament = Tournament::factory()->create();
        $match = TournamentMatch::factory()->create([
            'tournament_id' => $tournament->id,
            'scheduled_at' => null,
        ]);

        $this->actingAs($this->admin());

        Livewire::test(TournamentMatches::class, ['record' => $tournament->getKey()])
            ->callTableAction('editMatch', $match, data: [
                'scheduled_at' => '1405/10/10',
                'scheduled_at_time' => '18:00',
            ]);

        $this->assertSame('2026-12-31 18:00:00', $match->fresh()->scheduled_at->toDateTimeString());
    }

    /**
     * @return Collection<int, Team>
     */
    private function approvedTeams(Tournament $tournament, int $count): Collection
    {
        return collect(range(1, $count))->map(fn (int $index): Team => Team::factory()->approved()->create([
            'tournament_id' => $tournament->id,
            'name' => 'تیم '.$index,
        ]));
    }

    private function finishedMatch(Tournament $tournament, Team $teamA, Team $teamB, int $scoreA, int $scoreB): TournamentMatch
    {
        return TournamentMatch::create([
            'tournament_id' => $tournament->id,
            'round' => 1,
            'round_label' => 'دور 1',
            'team_a_id' => $teamA->id,
            'team_b_id' => $teamB->id,
            'status' => TournamentMatch::STATUS_FINISHED,
            'score_a' => $scoreA,
            'score_b' => $scoreB,
            'winner_team_id' => $scoreA === $scoreB ? null : ($scoreA > $scoreB ? $teamA->id : $teamB->id),
        ]);
    }

    private function admin(): User
    {
        return User::factory()->admin()->create();
    }

    private function student(): User
    {
        return User::factory()->create(['gender' => Tournament::GENDER_MALE]);
    }
}
